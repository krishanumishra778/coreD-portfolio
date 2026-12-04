<?php

namespace App\CoreD\Services;

use App\CoreD\Models\FollowUp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Lead\Models\Lead;

/**
 * Automatic follow-up for website leads.
 *  - create():  exactly one follow-up call per lead (unique lead_id), owned by the configured owner, due in a configurable time.
 *  - whenDone(): marking that call done moves the lead New -> Follow Up (the only automatic stage move).
 */
class FollowUpService
{
    public function __construct(protected ActivityRepository $activities) {}

    public function create($lead, $person, string $kind, string $sourceName, array $d): ?FollowUp
    {
        if (! config('cored.follow_up.enabled')) {
            return null;
        }
        if ($existing = FollowUp::where('lead_id', $lead->id)->first()) {
            return $existing;                                   // retry: never a second task
        }
        $hours = max(0, (int) config("cored.follow_up.due_hours.$kind", 24));
        $due = now()->addHours($hours);                         // app-timezone wall clock, like every other Krayin timestamp
        $name = (string) ($d['name'] ?? $person->name);
        $activity = $this->activities->create([
            'title' => mb_substr('Follow up: '.preg_replace('/^Website - /', '', $sourceName).' - '.$name, 0, 120),
            'type' => config('cored.follow_up.activity_type', 'call'),
            'is_done' => 0,
            'schedule_from' => $due,
            'schedule_to' => $due->copy()->addMinutes((int) config('cored.follow_up.minutes', 15)),
            'user_id' => Owner::id(),
            'comment' => "Contact the enquirer within {$hours} hour(s).\nSource: {$sourceName}\nMark this activity done after the first contact: the lead then moves from \"".config('cored.stages.new').'" to "'.config('cored.stages.follow_up').'".',
            'additional' => json_encode(['cored_follow_up' => true]),
        ]);
        $activity->persons()->attach($person->id);
        $activity->leads()->attach($lead->id);

        return FollowUp::create(['lead_id' => $lead->id, 'person_id' => $person->id, 'activity_id' => $activity->id,
            'kind' => $kind, 'source_name' => $sourceName, 'due_at' => $due]);
    }

    /** Called on activity.update.after (and by the Follow-ups page). Never throws. */
    public function whenDone($activity): void
    {
        try {
            if (! is_object($activity) || ! $activity->is_done) {
                return;
            }
            $fu = FollowUp::where('activity_id', $activity->id)->whereNull('completed_at')->first();
            if (! $fu) {
                return;
            }
            $lead = Lead::query()->find($fu->lead_id);
            $fu->update(['completed_at' => now()]);
            if (! $lead) {
                return;
            }
            $stages = DB::table('lead_pipeline_stages')->where('lead_pipeline_id', $lead->lead_pipeline_id);
            $new = (clone $stages)->where('name', config('cored.stages.new'))->value('id');
            $follow = (clone $stages)->where('name', config('cored.stages.follow_up'))->value('id');
            if ($new && $follow && (int) $lead->lead_pipeline_stage_id === (int) $new) {
                $lead->update(['lead_pipeline_stage_id' => $follow]);
                app(IntakeService::class)->addNote($lead->id, (int) $fu->person_id, 'Moved to '.config('cored.stages.follow_up'),
                    'First contact done (follow-up activity completed), so the lead moved from '.config('cored.stages.new').' to '.config('cored.stages.follow_up').'.');
            }
        } catch (\Throwable $e) {
            Log::warning('cored.follow_up.stage_move_failed', ['activity_id' => $activity->id ?? null, 'error' => class_basename($e), 'detail' => mb_substr($e->getMessage(), 0, 120)]);
        }
    }
}
