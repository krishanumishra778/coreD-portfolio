<?php

namespace App\CoreD\Requirements;

use App\CoreD\Models\Requirement;
use App\CoreD\Models\RequirementAttachment;
use App\CoreD\Models\RequirementEvent;
use App\CoreD\Models\RequirementSession;
use App\CoreD\Services\AlertService;
use App\CoreD\Services\FollowUpService;
use App\CoreD\Services\IntakeService;
use App\CoreD\Services\Owner;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns a validated portal submission into one Requirements record linked to a CRM person and a new lead, in one
 * database transaction. Idempotent by request_id and bound to the upload session that created it: a retry from the same
 * session gets the same receipt; the same request_id from any other session is refused without revealing anything.
 * A second project from the same e-mail uses a new request_id and gets its own requirement and lead.
 */
class RequirementIntake
{
    public function __construct(protected IntakeService $intake, protected FollowUpService $followUps, protected AlertService $alerts) {}

    /**
     * @return array{status: string, http: int, receipt?: string, errors?: array, attachments?: array}
     */
    public function submit(RequirementSession $session, array $p): array
    {
        $requestId = $p['request_id'] ?? null;
        if (! is_string($requestId) || ! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $requestId)) {
            return ['status' => 'invalid', 'http' => 422, 'errors' => ['request_id' => 'invalid']];
        }
        if ($prior = $this->replay($requestId, $session)) {
            return $prior;
        }
        $schema = RequirementSchema::get();
        if (($p['schema_version'] ?? null) !== $schema['version']) {
            return ['status' => 'schema_version', 'http' => 409];
        }

        [$services, $primary, $svcErr] = RequirementSchema::normaliseServices($p['services'] ?? null, $p['primary_service'] ?? null);
        if ($svcErr) {
            return ['status' => 'invalid', 'http' => 422, 'errors' => ['services' => 'invalid']];
        }
        $answers = is_array($p['answers'] ?? null) ? $p['answers'] : [];
        if (count($answers) > 400) {
            return ['status' => 'invalid', 'http' => 422, 'errors' => ['answers' => 'too_many']];
        }
        $v = RequirementSchema::validate($services, $answers);
        $errors = $v['errors'];

        $consent = is_array($p['consent'] ?? null) ? $p['consent'] : [];
        if (($consent['processing_notice'] ?? null) !== true) {
            $errors['consent.processing_notice'] = 'required';
        }
        if (($p['notice_version'] ?? null) !== $schema['noticeVersion']) {
            $errors['notice_version'] = 'invalid';
        }
        [$links, $linkErr] = $this->links($p['links'] ?? [], $services);
        if ($linkErr) {
            $errors['links'] = $linkErr;
        }
        [$attIds, $attMeta, $attErr] = $this->attachmentRefs($p['attachments'] ?? [], $services);
        if ($attErr) {
            $errors['attachments'] = $attErr;
        }
        if ($errors) {
            return ['status' => 'invalid', 'http' => 422, 'errors' => $errors];
        }

        $a = $v['answers'];
        $contact = ['name' => $a['contact.name'], 'email' => $a['contact.email'], 'phone' => $a['contact.phone'] ?? null,
            'company' => ($a['contact.org_type'] ?? '') === 'company' ? ($a['contact.company'] ?? null) : null];
        $owner = Owner::id();

        try {
            $req = DB::transaction(function () use ($session, $requestId, $schema, $services, $primary, $a, $v, $links, $consent, $attIds, $attMeta, $contact, $owner) {
                $atts = $attIds ? RequirementAttachment::whereIn('public_id', $attIds)->lockForUpdate()->get()->keyBy('public_id') : collect();
                foreach ($attIds as $id) {
                    $att = $atts->get($id);
                    if (! $att || $att->session_id !== $session->id || $att->requirement_id !== null || ! in_array($att->state, ['pending_review', 'available'], true)) {
                        throw new RequirementRefused('attachment_not_ready');
                    }
                }

                $person = $this->intake->findOrCreatePerson($contact);        // existing contact is linked by e-mail; its details are not overwritten
                $ref = $this->publicRef();
                $req = Requirement::create([
                    'public_ref' => $ref, 'request_id' => $requestId, 'session_id' => $session->id,
                    'schema_version' => $schema['version'], 'notice_version' => $schema['noticeVersion'],
                    'services' => $services, 'primary_service' => $primary, 'help_me_choose' => $services === ['help'],
                    'status' => 'new', 'user_id' => $owner, 'person_id' => $person->id,
                    'contact_name' => $contact['name'], 'contact_email' => $contact['email'], 'email_hash' => hash('sha256', $contact['email']),
                    'company' => $contact['company'], 'answers' => $a, 'display' => $v['display'], 'links' => $links ?: null,
                    'consent' => ['processing_notice' => true, 'marketing' => ($consent['marketing'] ?? false) === true,
                        'whatsapp_this_request' => ($a['contact.whatsapp_ok'] ?? false) === true, 'notice_version' => $schema['noticeVersion'], 'at' => now()->toIso8601String()],
                    'attachment_count' => count($attIds), 'submitted_at' => now(),
                ]);
                foreach ($services as $svc) {
                    DB::table('cored_requirement_services')->insert(['requirement_id' => $req->id, 'service' => $svc, 'is_primary' => $svc === $primary]);
                }
                foreach ($attIds as $id) {
                    $att = $atts->get($id);
                    $att->forceFill(['requirement_id' => $req->id, 'expires_at' => null,
                        'service' => array_key_exists($id, $attMeta) ? $attMeta[$id] : $att->service])->save();
                }

                $lead = $this->intake->createLead($person, 'requirement', config('cored.sources.requirement'),
                    ['name' => $contact['name'], 'details' => []], $this->leadSummary($req));
                $req->forceFill(['lead_id' => $lead->id])->save();
                $this->followUps->create($lead, $person, 'requirement', config('cored.sources.requirement'), ['name' => $contact['name']]);
                RequirementEvent::create(['requirement_id' => $req->id, 'type' => 'submitted',
                    'data' => ['services' => $services, 'attachments' => count($attIds), 'links' => count($links), 'dropped_fields' => $v['dropped']]]);

                return $req;
            });
        } catch (RequirementRefused $e) {
            return ['status' => 'invalid', 'http' => 422, 'errors' => ['attachments' => $e->getMessage()]];
        } catch (UniqueConstraintViolationException $e) {        // concurrent retry of the same request_id
            return $this->replay($requestId, $session) ?? ['status' => 'conflict', 'http' => 409];
        }

        $this->alert($req);

        return ['status' => 'recorded', 'http' => 200, 'receipt' => $req->public_ref,
            'attachments' => $req->attachments()->get()->map->toClient()->values()->all()];
    }

    protected function replay(string $requestId, RequirementSession $session): ?array
    {
        $prior = Requirement::where('request_id', $requestId)->first(['id', 'public_ref', 'session_id']);
        if (! $prior) {
            return null;
        }
        if ((int) $prior->session_id !== (int) $session->id) {
            return ['status' => 'conflict', 'http' => 409];
        }

        return ['status' => 'replayed', 'http' => 200, 'receipt' => $prior->public_ref,
            'attachments' => RequirementAttachment::where('requirement_id', $prior->id)->get()->map->toClient()->values()->all()];
    }

    /** @return array{0: list<array>, 1: ?string} */
    protected function links(mixed $in, array $services): array
    {
        if (! is_array($in)) {
            return [[], 'invalid'];
        }
        if (count($in) > (int) config('cored.requirements.uploads.max_links', 10)) {
            return [[], 'too_many'];
        }
        $out = [];
        foreach ($in as $l) {
            $url = is_array($l) && is_string($l['url'] ?? null) ? trim($l['url']) : '';
            if ($url === '' || mb_strlen($url) > 500 || ! RequirementSchema::isUrl($url) || ! str_starts_with(strtolower($url), 'https://')) {
                return [[], 'invalid_url'];
            }
            $label = RequirementSchema::clean(is_string($l['label'] ?? null) ? $l['label'] : '', false);
            $svc = $l['service'] ?? null;
            $out[$url] = ['url' => $url, 'label' => mb_substr($label, 0, 120) ?: null,
                'service' => is_string($svc) && in_array($svc, $services, true) ? $svc : null];
        }

        return [array_values($out), null];
    }

    /** @return array{0: list<string>, 1: array<string,?string>, 2: ?string} */
    protected function attachmentRefs(mixed $in, array $services): array
    {
        if (! is_array($in)) {
            return [[], [], 'invalid'];
        }
        if (count($in) > (int) config('cored.requirements.uploads.max_files', 12)) {
            return [[], [], 'too_many'];
        }
        $ids = [];
        $meta = [];
        foreach ($in as $x) {
            $id = is_array($x) ? ($x['id'] ?? null) : $x;
            if (! is_string($id) || ! preg_match('/^[0-9a-z]{26}$/', $id)) {
                return [[], [], 'invalid'];
            }
            $ids[] = $id;
            if (is_array($x) && array_key_exists('service', $x)) {
                $meta[$id] = is_string($x['service']) && in_array($x['service'], $services, true) ? $x['service'] : null;
            }
        }

        return [array_values(array_unique($ids)), $meta, null];
    }

    protected function publicRef(): string
    {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTVWXYZ';
        do {
            $s = '';
            for ($i = 0; $i < 8; $i++) {
                $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $ref = 'CDR-'.substr($s, 0, 4).'-'.substr($s, 4);
        } while (Requirement::where('public_ref', $ref)->exists());

        return $ref;
    }

    public function leadSummary(Requirement $r): string
    {
        $a = $r->answers;
        $l = ['Source: '.config('cored.sources.requirement'), 'Receipt: '.$r->public_ref, 'Submitted (UTC): '.now()->utc()->format('Y-m-d H:i:s'),
            'Services: '.implode(', ', array_map([RequirementSchema::class, 'serviceLabel'], $r->services))
                .($r->primary_service ? ' (primary: '.RequirementSchema::serviceLabel($r->primary_service).')' : ''),
            'Name: '.$r->contact_name, 'Email: '.$r->contact_email];
        if ($r->company) {
            $l[] = 'Company: '.$r->company;
        }
        if (! empty($a['contact.phone'])) {
            $l[] = 'Phone: '.$a['contact.phone'];
        }
        $cur = $a['budget.currency'] ?? '';
        $l[] = 'Project budget: '.(($a['budget.impl_mode'] ?? '') === 'range' ? $cur.' '.$a['budget.impl_min'].'–'.$a['budget.impl_max'] : 'To be discussed');
        if (! empty($a['timeline.launch'])) {
            $l[] = 'Target date: '.$a['timeline.launch'];
        }
        $l[] = 'Attachments: '.$r->attachment_count.', links: '.count($r->links ?? []);
        $l[] = '';
        $l[] = 'Full brief: '.self::adminUrl($r->id);

        return implode("\n", $l);
    }

    public static function adminUrl(int $id): string
    {
        return rtrim((string) config('app.url'), '/').'/'.trim((string) config('app.admin_path'), '/').'/cored/requirements/'.$id;
    }

    protected function alert(Requirement $r): void
    {
        if (! config('cored.requirements.alert', true)) {
            return;
        }
        try {
            $res = $this->alerts->requirement($r);
            RequirementEvent::create(['requirement_id' => $r->id, 'type' => 'alert', 'data' => $res]);
        } catch (\Throwable $e) {
            Log::warning('cored.requirements.alert_failed', ['error' => class_basename($e)]);
        }
    }
}
