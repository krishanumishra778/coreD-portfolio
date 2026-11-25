<?php

namespace App\CoreD\Services;

use App\CoreD\Models\AlertLog;
use App\CoreD\Models\FollowUp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Alerts for new enquiries, appointment requests and due/overdue follow-ups, on two independent channels:
 *   bell  = Krayin's dashboard notification bell (written per user), email = the notification inbox.
 * Every (event, record, channel) is one row in cored_alert_log: a retry never alerts twice, a failed channel stays visible
 * with its error and is retried by `cored:alerts`, and nothing here can ever throw into (or undo) the saved lead.
 */
class AlertService
{
    /** @return array{bell:?string,email:?string} null = sent, otherwise a short reason */
    public function enquiry(int $eventId, int $leadId, string $sourceName, array $d, string $status, string $summary, ?int $ownerId = null): array
    {
        $url = $this->leadUrl($leadId);
        $repeat = $status === 'duplicate';

        return $this->dispatch('enquiry', $eventId, [
            'entity' => 'lead', 'entity_id' => $leadId, 'owner_id' => $ownerId ?? Owner::id(), 'route' => $url,
            'title' => ($repeat ? 'Repeat enquiry: ' : 'New enquiry: ').preg_replace('/^Website - /', '', $sourceName),
            'description' => mb_substr($d['name'].' · '.$d['email'], 0, 200),
            'subject' => '[CoreD CRM] '.$sourceName.': '.mb_substr($d['name'], 0, 60),
            'body' => ($repeat ? "Repeat submission from the same e-mail address (added to the existing lead).\n\n" : '').$summary."\n\nOpen in the CRM: ".$url."\n",
            'reply_to' => [$d['email'], $d['name']],
        ]);
    }

    /** @param array{when:string,service:string,channel:string} $a */
    public function appointment(int $appointmentId, int $leadId, array $d, array $a, ?int $ownerId = null): array
    {
        $url = $this->leadUrl($leadId);

        return $this->dispatch('appointment', $appointmentId, [
            'entity' => 'lead', 'entity_id' => $leadId, 'owner_id' => $ownerId ?? Owner::id(), 'route' => $url,
            'title' => 'New appointment request',
            'description' => mb_substr($d['name'].' · '.$a['when'], 0, 200),
            'subject' => '[CoreD CRM] Appointment request: '.mb_substr($d['name'], 0, 60).' ('.$a['when'].')',
            'body' => "Appointment request (to be confirmed by CoreD).\n\nName: {$d['name']}\nEmail: {$d['email']}\n".(! empty($d['phone']) ? "Phone: {$d['phone']}\n" : '')
                ."When: {$a['when']}\nService: {$a['service']}\nPreferred channel: {$a['channel']}\n".(! empty($d['message']) ? "Message: {$d['message']}\n" : '')."\nOpen in the CRM: ".$url."\n",
            'reply_to' => [$d['email'], $d['name']],
        ]);
    }

    public function followUp(FollowUp $f, bool $overdue): array
    {
        $lead = DB::table('leads')->where('id', $f->lead_id)->first(['title']);
        $name = $lead->title ?? ('lead #'.$f->lead_id);
        $page = $this->followUpsUrl();
        $due = $f->due_at ? $f->due_at->format('d M Y, H:i') : '-';

        return $this->dispatch($overdue ? 'follow_up_overdue' : 'follow_up_due', $f->id, [
            'entity' => 'activity', 'entity_id' => $f->activity_id, 'owner_id' => Owner::id(), 'route' => $page,
            'title' => ($overdue ? 'Follow-up overdue: ' : 'Follow-up due: ').mb_substr($name, 0, 80),
            'description' => 'Due '.$due.' · '.preg_replace('/^Website - /', '', $f->source_name),
            'subject' => '[CoreD CRM] Follow-up '.($overdue ? 'OVERDUE' : 'due').': '.mb_substr($name, 0, 70),
            'body' => ($overdue ? "This follow-up is overdue.\n\n" : "A follow-up is due now.\n\n")."Lead: {$name}\nDue: {$due}\nSource: {$f->source_name}\n\nOpen the lead: ".$this->leadUrl($f->lead_id)
                ."\nAll follow-ups: ".$page."\nMark the follow-up activity done after the first contact.\n",
            'reply_to' => null,
        ]);
    }

    /** Scheduled (`cored:alerts`) and opportunistic: due/overdue follow-up alerts, then retries of failed channels. */
    public function runDue(): array
    {
        $stats = ['due' => 0, 'overdue' => 0, 'retried' => 0, 'stage_moves' => 0];
        $now = now();
        $open = FollowUp::whereNull('completed_at')->where('due_at', '<=', $now)->orderBy('due_at')->limit(100)->get();
        if ($open->isNotEmpty()) {
            $done = DB::table('activities')->whereIn('id', $open->pluck('activity_id')->filter())->where('is_done', 1)->pluck('id')->all();
            $sent = AlertLog::where('status', 'sent')->whereIn('event', ['follow_up_due', 'follow_up_overdue'])->whereIn('ref_id', $open->pluck('id'))
                ->get(['event', 'ref_id', 'channel'])->map(fn ($r) => "$r->event:$r->ref_id:$r->channel")->flip();
            $complete = function (string $event, int $id) use ($sent): bool {
                foreach (['bell', 'email'] as $ch) {
                    if (config("cored.alerts.$ch") && ! isset($sent["$event:$id:$ch"])) {
                        return false;
                    }
                }

                return true;
            };
            foreach ($open as $f) {
                if (in_array($f->activity_id, $done, true)) {              // completed outside the normal path (e.g. direct edit)
                    app(FollowUpService::class)->whenDone(\Webkul\Activity\Models\Activity::find($f->activity_id));
                    $stats['stage_moves']++;

                    continue;
                }
                if (! $complete('follow_up_due', $f->id)) {
                    $this->followUp($f, false);
                    $stats['due']++;
                }
                if ($f->due_at->copy()->addMinutes((int) config('cored.follow_up.overdue_after_minutes', 60))->lte($now) && ! $complete('follow_up_overdue', $f->id)) {
                    $this->followUp($f, true);
                    $stats['overdue']++;
                }
            }
        }
        $max = (int) config('cored.alerts.max_attempts', 5);
        AlertLog::whereIn('status', ['pending', 'failed'])->where('attempts', '<', $max)
            ->where(fn ($q) => $q->whereNull('last_attempt_at')->orWhere('last_attempt_at', '<=', $now->copy()->subMinutes(10)))
            ->orderBy('id')->limit(25)->get()->each(function ($row) use (&$stats) {
                $this->attempt($row);
                $stats['retried']++;
            });

        return $stats;
    }

    /** @return array{bell:?string,email:?string} */
    protected function dispatch(string $event, int $ref, array $spec): array
    {
        $out = ['bell' => 'disabled', 'email' => 'disabled'];
        foreach (['bell', 'email'] as $channel) {
            if (! config("cored.alerts.$channel")) {
                continue;
            }
            try {
                $row = AlertLog::firstOrCreate(['event' => $event, 'ref_id' => $ref, 'channel' => $channel], ['status' => 'pending', 'payload' => $spec]);
            } catch (UniqueConstraintViolationException $e) {
                $row = AlertLog::where(['event' => $event, 'ref_id' => $ref, 'channel' => $channel])->first();
            } catch (\Throwable $e) {
                Log::warning('cored.alert.log_failed', ['event' => $event, 'channel' => $channel, 'error' => class_basename($e)]);
                $out[$channel] = 'log_failed';

                continue;
            }
            $out[$channel] = $row->status === 'sent' ? null : $this->attempt($row);
        }

        return $out;
    }

    /** @return string|null null = sent, otherwise a short reason */
    protected function attempt(AlertLog $row): ?string
    {
        try {
            $row->increment('attempts');
            $row->last_attempt_at = now();
            $err = $row->channel === 'bell' ? $this->bell($row->payload ?? []) : $this->mail($row->payload ?? []);
        } catch (\Throwable $e) {
            $err = class_basename($e).': '.mb_substr($e->getMessage(), 0, 110);
        }
        try {
            $row->status = $err === null ? 'sent' : 'failed';
            $row->error = $err;
            $row->sent_at = $err === null ? now() : $row->sent_at;
            $row->save();
        } catch (\Throwable $e) {
            Log::warning('cored.alert.log_save_failed', ['id' => $row->id, 'error' => class_basename($e)]);
        }
        if ($err !== null) {
            Log::warning('cored.alert.failed', ['event' => $row->event, 'ref' => $row->ref_id, 'channel' => $row->channel, 'attempt' => $row->attempts, 'error' => $err]);
        }

        return $err;
    }

    protected function bell(array $p): ?string
    {
        $repoClass = \Webkul\Admin\Repositories\NotificationRepository::class;
        if (! class_exists($repoClass)) {
            return 'bell_unavailable';
        }
        $repo = app($repoClass);
        $recipients = $repo->resolveRecipients($p['entity'], isset($p['owner_id']) ? (int) $p['owner_id'] : null, null);
        if (! $recipients) {
            return 'no_recipient';
        }
        foreach ($recipients as $userId) {
            $repo->create(['entity_type' => $p['entity'], 'action' => 'created', 'entity_id' => $p['entity_id'] ?? null, 'user_id' => $userId, 'causer_id' => null,
                'title' => mb_substr($p['title'], 0, 250), 'description' => $p['description'] ?? null, 'route' => $p['route'] ?? null, 'is_read' => false]);
        }

        return null;
    }

    protected function mail(array $p): ?string
    {
        $to = config('cored.notify_to');
        if (! $to) {
            return 'disabled';
        }
        Mail::raw($p['body'], function ($m) use ($to, $p) {
            if (! config('mail.from.address')) {
                $m->from($to, 'CoreDhristi CRM');       // no MAIL_FROM_ADDRESS configured: fall back to the notification mailbox
            }
            $m->to($to)->subject($p['subject']);
            if (! empty($p['reply_to'][0])) {
                $m->replyTo($p['reply_to'][0], $p['reply_to'][1] ?? null);
            }
        });

        return null;
    }

    protected function leadUrl(int $id): string
    {
        return rtrim((string) config('app.url'), '/').'/'.trim((string) config('app.admin_path'), '/').'/leads/view/'.$id;
    }

    protected function followUpsUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/'.trim((string) config('app.admin_path'), '/').'/cored/follow-ups';
    }
}
