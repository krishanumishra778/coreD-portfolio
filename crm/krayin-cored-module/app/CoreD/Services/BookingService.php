<?php

namespace App\CoreD\Services;

use App\CoreD\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Webkul\Activity\Repositories\ActivityRepository;

class BookingService
{
    public function __construct(
        protected AvailabilityService $availability,
        protected IntakeService $intake,
        protected ActivityRepository $activities,
        protected FollowUpService $followUps,
        protected AlertService $alerts,
    ) {}

    /** @return array{status:string, appointment_id?:int} status: created|replayed|slot_unavailable|slot_taken */
    public function book(array $d): array
    {
        if ($prior = Appointment::where('request_id', $d['request_id'])->first()) {
            return ['status' => 'replayed', 'appointment_id' => $prior->id];
        }
        $start = CarbonImmutable::parse($d['starts_at'])->utc();
        $local = $start->setTimezone(config('cored.booking.timezone'));
        if (! in_array($start->format('Y-m-d\TH:i:s\Z'), $this->availability->slotsForDate($local->format('Y-m-d')), true)) {
            return ['status' => 'slot_unavailable'];
        }
        $minutes = $this->availability->slotMinutes($start->format('Y-m-d\TH:i:s\Z')) ?? (int) config('cored.booking.slot_minutes');
        $end = $start->addMinutes($minutes);
        // Eloquent writes a Carbon's own wall-clock time, and Krayin reads it back in the app timezone, so store app-timezone time (not UTC).
        $appTz = config('app.timezone');
        [$startDb, $endDb] = [$start->setTimezone($appTz), $end->setTimezone($appTz)];

        try {
            // Every variable the closure reads must be listed here: a missing one (as $local once was) is an "Undefined variable"
            // error that rolls the whole save back and the visitor sees a failed request.
            $res = DB::transaction(function () use ($d, $start, $end, $local, $startDb, $endDb) {
                $person = $this->intake->findOrCreatePerson($d);
                $appt = Appointment::create([
                    'request_id' => $d['request_id'], 'person_id' => $person->id, 'starts_at' => $startDb, 'ends_at' => $endDb,
                    'timezone' => $d['timezone'], 'service' => $d['service'], 'channel' => $d['channel'],
                    'message' => $d['message'] ?? null, 'status' => 'requested',
                    'active_slot' => $start->format('YmdHi'), 'is_demo' => (bool) ($d['is_demo'] ?? false),
                    'consent_at' => ! empty($d['consent']['terms']) && ! empty($d['consent']['privacy']) ? now() : null,
                    'consent_version' => config('cored.consent_version'),
                    'consent_scope' => ! empty($d['consent']['terms']) && ! empty($d['consent']['privacy']) ? 'terms,privacy' : null,
                ]);
                $lead = $this->intake->createLead($person, 'booking', config('cored.sources.booking'), $d, $this->summary($d, $local));
                $activity = $this->activities->create([
                    'title' => 'Appointment request: '.$d['name'], 'type' => 'meeting', 'is_done' => 0,
                    'schedule_from' => $startDb, 'schedule_to' => $endDb,
                    'user_id' => Owner::id(),
                    'comment' => "Service: {$d['service']}\nPreferred channel: {$d['channel']}".(empty($d['phone']) ? ' (no phone given)' : '')."\nStatus: requested (to be confirmed by CoreD)",
                    'additional' => json_encode(['cored_appointment_id' => $appt->id]),
                ]);
                $activity->persons()->attach($person->id);
                $activity->leads()->attach($lead->id);
                $appt->update(['lead_id' => $lead->id, 'activity_id' => $activity->id]);
                $this->followUps->create($lead, $person, 'booking', config('cored.sources.booking'), $d);   // "confirm this appointment", due soon

                return ['status' => 'created', 'appointment_id' => $appt->id, 'lead_id' => $lead->id];
            });
        } catch (UniqueConstraintViolationException $e) {
            $dup = Appointment::where('request_id', $d['request_id'])->first();

            return $dup ? ['status' => 'replayed', 'appointment_id' => $dup->id] : ['status' => 'slot_taken'];
        }

        // After commit, fully guarded: alert trouble is logged per channel and never fails or undoes the saved appointment.
        try {
            $this->alerts->appointment((int) $res['appointment_id'], (int) $res['lead_id'], $d, [
                'when' => $local->format('D d M Y, H:i T'), 'service' => $d['service'], 'channel' => $d['channel']]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('cored.booking.alert_failed', ['error' => class_basename($e)]);
        }
        unset($res['lead_id']);

        return $res;
    }

    /** Lead description for an appointment request: what was asked for, how to reach the person, and the recorded acknowledgement. */
    protected function summary(array $d, CarbonImmutable $local): string
    {
        return trim(($d['company'] ?? '') !== '' ? 'Company: '.$d['company']."\n" : '')
            .'Source: '.config('cored.sources.booking')."\n"
            .'Requested time: '.$local->format('D d M Y, H:i T')."\n"
            ."Service: {$d['service']}\n"
            ."Preferred channel: {$d['channel']}".(empty($d['phone']) ? ' (no phone number given)' : '')."\n"
            .'Consent: '.(! empty($d['consent']['terms']) && ! empty($d['consent']['privacy']) ? 'Terms and Privacy Notice accepted' : 'not recorded')
            .' (privacy copy version '.config('cored.consent_version').", request {$d['request_id']})\n"
            .($d['message'] ?? '');
    }
}
