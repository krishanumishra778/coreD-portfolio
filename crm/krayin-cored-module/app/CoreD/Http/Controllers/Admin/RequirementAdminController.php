<?php

namespace App\CoreD\Http\Controllers\Admin;

use App\CoreD\Models\Requirement;
use App\CoreD\Models\RequirementAttachment;
use App\CoreD\Models\RequirementEvent;
use App\CoreD\Requirements\RequirementSchema;
use App\CoreD\Requirements\RequirementUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\User\Models\User;

/**
 * CRM > Requirements. Route-level permissions come from Config/acl.php (Krayin's Bouncer middleware fails closed for
 * unmapped routes); record-level scope comes from the user's view permission (global / group / individual) through
 * Requirement::visibleTo(), applied to every action including direct URLs and downloads.
 */
class RequirementAdminController
{
    public const PER_PAGE = 25;

    public function index(Request $r): View
    {
        $statuses = collect(RequirementSchema::get()['statuses'])->pluck('l', 'v')->all();
        $f = [
            'q' => mb_substr(trim((string) $r->query('q', '')), 0, 120),
            'service' => in_array($r->query('service'), array_merge(RequirementSchema::serviceIds(), ['help']), true) ? $r->query('service') : '',
            'status' => array_key_exists((string) $r->query('status'), $statuses) ? $r->query('status') : '',
            'owner' => preg_match('/^(\d{1,9}|none)$/', (string) $r->query('owner')) ? (string) $r->query('owner') : '',
            'from' => $this->date($r->query('from')), 'to' => $this->date($r->query('to')),
            'files' => $r->query('files') === '1' ? '1' : '',
        ];

        $q = Requirement::query()->visibleTo();
        if ($f['q'] !== '') {
            $like = '%'.addcslashes($f['q'], '%_\\').'%';
            $q->where(fn ($w) => $w->where('public_ref', 'like', $like)->orWhere('contact_name', 'like', $like)
                ->orWhere('contact_email', 'like', $like)->orWhere('company', 'like', $like));
        }
        if ($f['service'] !== '') {
            $q->whereExists(fn ($w) => $w->from('cored_requirement_services')->whereColumn('requirement_id', 'cored_requirements.id')->where('service', $f['service']));
        }
        if ($f['status'] !== '') {
            $q->where('status', $f['status']);
        }
        if ($f['owner'] === 'none') {
            $q->whereNull('user_id');
        } elseif ($f['owner'] !== '') {
            $q->where('user_id', (int) $f['owner']);
        }
        if ($f['from']) {
            $q->where('submitted_at', '>=', $f['from'].' 00:00:00');
        }
        if ($f['to']) {
            $q->where('submitted_at', '<=', $f['to'].' 23:59:59');
        }
        if ($f['files'] === '1') {
            $q->where('attachment_count', '>', 0);
        }

        $counts = Requirement::query()->visibleTo()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status')->all();

        return view('cored::admin.requirements.index', [
            'items' => $q->orderByDesc('submitted_at')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString(),
            'filters' => $f, 'statuses' => $statuses, 'counts' => $counts, 'users' => $this->users(),
            'serviceLabels' => $this->serviceLabels(), 'anyFilter' => array_filter($f) !== [],
        ]);
    }

    public function show(int $id): View
    {
        $req = $this->find($id);
        $attachments = RequirementAttachment::where('requirement_id', $req->id)->orderBy('id')->get();
        $lead = $req->lead_id ? DB::table('leads')->where('id', $req->lead_id)->first(['id', 'title']) : null;

        return view('cored::admin.requirements.show', [
            'req' => $req, 'attachments' => $attachments, 'lead' => $lead,
            'events' => $req->events()->with('user:id,name')->limit(200)->get(),
            'statuses' => collect(RequirementSchema::get()['statuses'])->pluck('l', 'v')->all(),
            'users' => $this->users(), 'owner' => $req->user_id ? User::find($req->user_id, ['id', 'name']) : null,
            'serviceLabels' => $this->serviceLabels(),
            'can' => ['edit' => bouncer()->hasPermission('requirements.edit'), 'files' => bouncer()->hasPermission('requirements.files'),
                'lead' => bouncer()->hasPermission('leads.view'), 'person' => bouncer()->hasPermission('contacts.persons.view')],
        ]);
    }

    public function updateStatus(Request $r, int $id): RedirectResponse
    {
        $req = $this->find($id);
        $statuses = collect(RequirementSchema::get()['statuses'])->pluck('v')->all();
        if (($v = $this->input($r, ['status' => 'required|in:'.implode(',', $statuses)])) === null) {
            return $this->back($req, null, ['status' => 'Choose a valid status.']);
        }
        if ($v['status'] !== $req->status) {
            $from = $req->status;
            $req->update(['status' => $v['status']]);
            $this->log($req, 'status', ['from' => $from, 'to' => $v['status']]);
        }

        return $this->back($req, 'Status updated.');
    }

    public function assign(Request $r, int $id): RedirectResponse
    {
        $req = $this->find($id);
        if (($v = $this->input($r, ['user_id' => 'nullable|integer'])) === null) {
            return $this->back($req, null, ['user_id' => 'Choose an active CRM user.']);
        }
        $to = $v['user_id'] ?? null;
        if ($to !== null && ! $this->users()->pluck('id')->contains((int) $to)) {
            return $this->back($req, null, ['user_id' => 'Choose an active CRM user you can assign to.']);
        }
        if ((int) $to !== (int) $req->user_id) {
            $from = $req->user_id;
            $req->update(['user_id' => $to]);
            $this->log($req, 'assigned', ['from' => $from, 'to' => $to]);
        }

        return $this->back($req, 'Owner updated.');
    }

    public function note(Request $r, int $id): RedirectResponse
    {
        $req = $this->find($id);
        if (($v = $this->input($r, ['note' => 'required|string|min:2|max:5000'])) === null) {
            return $this->back($req, null, ['note' => 'Write a note between 2 and 5,000 characters.']);
        }
        $this->log($req, 'note', ['text' => RequirementSchema::clean($v['note'], true)]);

        return $this->back($req, 'Note added.');
    }

    public function download(int $id, string $att): BinaryFileResponse|RedirectResponse
    {
        $req = $this->find($id);
        $a = $this->attachment($req, $att);
        if ($a->state !== 'available' || ! ($path = RequirementUploads::path($a->storage_key))) {
            return $this->back($req, null, ['download' => 'This file is not available for download ('.str_replace('_', ' ', $a->state).').']);
        }
        $this->log($req, 'download', ['file' => $a->public_id, 'name' => $a->display_name]);

        return response()->download($path, $a->display_name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /** Re-encoded image derivative only (never the original), shown to staff while the original awaits review. */
    public function preview(int $id, string $att): BinaryFileResponse
    {
        $req = $this->find($id);
        $a = $this->attachment($req, $att);
        abort_unless(in_array($a->state, ['pending_review', 'available'], true) && ($path = RequirementUploads::path($a->preview_key)), 404);

        return response()->file($path, ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "default-src 'none'; sandbox", 'Content-Disposition' => 'inline']);
    }

    public function review(Request $r, int $id, string $att): RedirectResponse
    {
        $req = $this->find($id);
        $a = $this->attachment($req, $att);
        if (($v = $this->input($r, ['decision' => 'required|in:release,reject'])) === null) {
            return $this->back($req, null, ['review' => 'Choose release or reject.']);
        }
        if ($a->state !== 'pending_review') {
            return $this->back($req, null, ['review' => 'Only files awaiting review can be released or rejected.']);
        }
        if ($v['decision'] === 'release') {
            $a->forceFill(['state' => 'available', 'state_reason' => 'released_by_staff', 'reviewed_by' => auth()->guard('user')->id(), 'reviewed_at' => now()])->save();
        } else {
            foreach ([$a->storage_key, $a->preview_key] as $k) {
                if ($p = RequirementUploads::path($k)) {
                    @unlink($p);
                }
            }
            $a->forceFill(['state' => 'rejected', 'state_reason' => 'rejected_by_staff', 'storage_key' => null, 'preview_key' => null,
                'reviewed_by' => auth()->guard('user')->id(), 'reviewed_at' => now()])->save();
        }
        $this->log($req, 'attachment_review', ['file' => $a->public_id, 'name' => $a->display_name, 'decision' => $v['decision']]);

        return $this->back($req, $v['decision'] === 'release' ? 'File released for download.' : 'File rejected and deleted.');
    }

    /** Requirements linked to a lead, for the lead page panel (same record-level scope). */
    public static function forLead(int $leadId)
    {
        return Requirement::query()->visibleTo()->where('lead_id', $leadId)->orderByDesc('id')->limit(10)->get(['id', 'public_ref', 'status', 'services', 'submitted_at']);
    }

    // ------------------------------------------------------------------ helpers

    /** Always return to the brief itself (never the HTTP referrer, which may be a download URL). */
    protected function back(Requirement $req, ?string $ok, array $errors = []): RedirectResponse
    {
        $to = redirect()->route('admin.cored.requirements.view', $req->id);

        return $errors ? $to->withErrors($errors) : $to->with('success', $ok);
    }

    protected function input(Request $r, array $rules): ?array
    {
        $v = Validator::make($r->all(), $rules);

        return $v->fails() ? null : $v->validated();
    }

    protected function find(int $id): Requirement
    {
        return Requirement::query()->visibleTo()->findOrFail($id);
    }

    protected function attachment(Requirement $req, string $att): RequirementAttachment
    {
        abort_unless(preg_match('/^[0-9a-z]{26}$/', $att), 404);

        return RequirementAttachment::where('requirement_id', $req->id)->where('public_id', $att)->firstOrFail();
    }

    protected function log(Requirement $req, string $type, array $data): void
    {
        RequirementEvent::create(['requirement_id' => $req->id, 'user_id' => auth()->guard('user')->id(), 'type' => $type, 'data' => $data]);
    }

    protected function users()
    {
        $q = User::query()->where('status', 1)->orderBy('name');
        $ids = bouncer()->getAuthorizedUserIds();

        return ($ids === null ? $q : $q->whereIn('id', $ids))->get(['id', 'name']);
    }

    protected function serviceLabels(): array
    {
        $s = RequirementSchema::get();

        return collect(array_merge($s['services'], [$s['help']]))->pluck('label', 'id')->all();
    }

    protected function date(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
