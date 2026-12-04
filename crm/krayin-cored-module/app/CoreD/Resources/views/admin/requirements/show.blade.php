<x-admin::layouts>
    <x-slot:title>{{ $req->public_ref }} · Requirements</x-slot>

    @php
        $tz = config('app.timezone');
        $shown = collect($req->display ?? [])->flatMap(fn ($s) => $s['items'] ?? [])->pluck('value', 'key');
        $groups = collect($req->display ?? [])->groupBy(fn ($s) => $s['service'] ?? '_shared');
        $order = array_merge($req->services, ['_shared']);
        $stateLabel = ['uploading' => 'Incomplete upload', 'pending_review' => 'Awaiting review', 'available' => 'Available',
            'rejected' => 'Rejected', 'removed' => 'Removed', 'expired' => 'Expired'];
        $reasonLabel = ['awaiting_staff_review' => 'no virus scanner yet: review before opening', 'scanner_unavailable' => 'virus scan failed: will retry',
            'too_large_for_scanner' => 'too large for the virus scanner: review before opening', 'scanned_clean' => 'virus scan passed',
            'released_by_staff' => 'released by staff', 'rejected_by_staff' => 'rejected by staff', 'malware' => 'malware found and deleted'];
        $categoryLabel = ['logo' => 'Logo', 'image' => 'Image', 'video' => 'Video', 'document' => 'PDF'];
        $eventText = function ($e) use ($statuses) {
            $d = $e->data ?? [];
            return match ($e->type) {
                'submitted' => 'Brief submitted by the client ('.($d['attachments'] ?? 0).' file(s), '.($d['links'] ?? 0).' link(s)).',
                'status' => 'Status changed from '.($statuses[$d['from'] ?? ''] ?? '—').' to '.($statuses[$d['to'] ?? ''] ?? '—').'.',
                'assigned' => 'Owner changed.',
                'note' => null,
                'download' => 'Downloaded '.($d['name'] ?? 'a file').'.',
                'attachment_review' => (($d['decision'] ?? '') === 'release' ? 'Released ' : 'Rejected ').($d['name'] ?? 'a file').'.',
                'attachment_scan' => (($d['result'] ?? '') === 'infected' ? 'Malware scan blocked and deleted a file ('.($d['signature'] ?? 'unknown').', '.($d['engine'] ?? '').').' : 'Malware scan passed for a file ('.($d['engine'] ?? '').').'),
                'alert' => 'Team alert: bell '.str_replace('_', ' ', $d['bell'] ?? 'sent').', e-mail '.str_replace('_', ' ', $d['email'] ?? 'sent').'.',
                default => ucfirst(str_replace('_', ' ', $e->type)).'.',
            };
        };
    @endphp

    <div class="cd-page">
        <nav class="cd-crumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ route('admin.cored.requirements.index') }}">Requirements</a></li>
                <li aria-current="page">{{ $req->public_ref }}</li>
            </ol>
        </nav>

        <header class="cd-page-head cd-detail-head">
            <div>
                <p class="cd-eyebrow">Brief · received <time datetime="{{ $req->submitted_at->toIso8601String() }}">{{ $req->submitted_at->timezone($tz)->format('d M Y, H:i') }}</time></p>
                <h1 class="cd-h1">{{ $req->public_ref }}</h1>
                <ul class="cd-chips" aria-label="Services">
                    @foreach ($req->services as $s)
                        <li class="cd-chip @if ($req->primary_service === $s) cd-chip-primary @endif">{{ $serviceLabels[$s] ?? $s }}@if ($req->primary_service === $s) · primary @endif</li>
                    @endforeach
                </ul>
            </div>
        </header>

        {{-- The facts staff act on, before the submission itself (same values as the Workflow card). --}}
        <dl class="cd-facts cd-req-facts" aria-label="Brief summary">
            <div><dt>Status</dt><dd><span class="cd-status cd-status-{{ $req->status }}">{{ $statuses[$req->status] ?? $req->status }}</span></dd></div>
            <div><dt>Owner</dt><dd>
                @if ($owner)
                    <span class="cd-owner"><span class="cd-owner-i" aria-hidden="true">{{ mb_strtoupper(mb_substr($owner->name, 0, 1)) }}</span>{{ $owner->name }}</span>
                @else
                    <span class="cd-badge is-err is-plain">Unassigned</span>
                @endif
            </dd></div>
            <div><dt>Client</dt><dd>{{ $req->contact_name }}@if ($req->company) <span class="cd-muted-i">· {{ $req->company }}</span>@endif</dd></div>
            <div><dt>Lead</dt><dd>
                @if ($lead && $can['lead'])
                    <a href="{{ route('admin.leads.view', $lead->id) }}">{{ $lead->title }}</a>
                @elseif ($lead)
                    #{{ $lead->id }}
                @else
                    <span class="cd-muted-i">Not linked</span>
                @endif
            </dd></div>
            <div><dt>Files</dt><dd>
                {{ $attachments->count() }}
                @php $cdPending = $attachments->where('state', 'pending_review')->count(); @endphp
                @if ($cdPending)<span class="cd-badge is-new is-plain">{{ $cdPending }} to review</span>@endif
            </dd></div>
        </dl>

        @if (session('success'))<div class="cd-alert cd-alert-ok" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="cd-alert cd-alert-err" role="alert">{{ $errors->first() }}</div>@endif

        <div class="cd-detail">
            <div class="cd-detail-main">
                <section class="cd-card" aria-labelledby="sub-h">
                    <div class="cd-card-head">
                        <h2 id="sub-h" class="cd-h2">Client submission</h2>
                        <p class="cd-muted">As submitted (questionnaire {{ $req->schema_version }}). Internal notes are kept separately below.</p>
                    </div>
                    @foreach ($order as $svc)
                        @continue(! $groups->has($svc))
                        <div class="cd-answers-group">
                            <h3 class="cd-h3">{{ $svc === '_shared' ? 'Contact, budget and timing' : ($serviceLabels[$svc] ?? $svc) }}</h3>
                            @foreach ($groups[$svc] as $section)
                                <div class="cd-answers-section">
                                    <h4 class="cd-h4">{{ $section['title'] }}</h4>
                                    <dl class="cd-dl">
                                        @foreach ($section['items'] as $item)
                                            <div><dt>{{ $item['label'] }}</dt><dd>{{ $item['value'] }}</dd></div>
                                        @endforeach
                                    </dl>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </section>

                <section class="cd-card" aria-labelledby="files-h">
                    <div class="cd-card-head">
                        <h2 id="files-h" class="cd-h2">Files and links</h2>
                        <p class="cd-muted">Files are private. Originals stay blocked until they are scanned or reviewed; previews are re-encoded copies.</p>
                    </div>
                    @if ($attachments->isEmpty() && empty($req->links))
                        <p class="cd-empty-inline">The client didn't add files or links.</p>
                    @endif
                    @if ($attachments->isNotEmpty())
                        <ul class="cd-files">
                            @foreach ($attachments as $a)
                                <li class="cd-file">
                                    @if ($a->preview_key && in_array($a->state, ['pending_review', 'available'], true))
                                        <img class="cd-thumb" src="{{ route('admin.cored.requirements.preview', [$req->id, $a->public_id]) }}" alt="Preview of {{ $a->display_name }}" loading="lazy" width="96" height="72">
                                    @else
                                        <span class="cd-thumb cd-thumb-blank" aria-hidden="true">{{ strtoupper($a->kind) }}</span>
                                    @endif
                                    <div class="cd-file-body">
                                        <p class="cd-strong cd-break">{{ $a->display_name }}</p>
                                        <p class="cd-muted">{{ $categoryLabel[$a->category] ?? $a->category }} · {{ number_format($a->bytes / 1048576, 1) }} MB
                                            @if ($a->service) · {{ $serviceLabels[$a->service] ?? $a->service }} @endif</p>
                                        <p><span class="cd-state cd-state-{{ $a->state }}">{{ $stateLabel[$a->state] ?? $a->state }}</span>
                                            @if ($a->state_reason) <span class="cd-muted">({{ $reasonLabel[$a->state_reason] ?? str_replace('_', ' ', $a->state_reason) }})</span>@endif</p>
                                    </div>
                                    <div class="cd-file-actions">
                                        @if ($can['files'] && $a->state === 'available')
                                            <a class="cd-btn cd-btn-secondary" href="{{ route('admin.cored.requirements.download', [$req->id, $a->public_id]) }}">Download<span class="cd-sr"> {{ $a->display_name }}</span></a>
                                        @endif
                                        @if ($can['files'] && $a->state === 'pending_review')
                                            <form method="POST" action="{{ route('admin.cored.requirements.review', [$req->id, $a->public_id]) }}">@csrf
                                                <input type="hidden" name="decision" value="release">
                                                <button class="cd-btn cd-btn-secondary" type="submit">Release<span class="cd-sr"> {{ $a->display_name }}</span></button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.cored.requirements.review', [$req->id, $a->public_id]) }}" onsubmit="return confirm(@js('Reject and permanently delete '.$a->display_name.'?'));">@csrf
                                                <input type="hidden" name="decision" value="reject">
                                                <button class="cd-btn cd-btn-ghost cd-danger" type="submit">Reject<span class="cd-sr"> {{ $a->display_name }}</span></button>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! empty($req->links))
                        <h3 class="cd-h4">Reference links <span class="cd-muted">(not opened or fetched by the CRM)</span></h3>
                        <ul class="cd-links">
                            @foreach ($req->links as $l)
                                <li><a href="{{ $l['url'] }}" target="_blank" rel="noopener noreferrer nofollow" class="cd-break">{{ $l['label'] ?: $l['url'] }}</a>
                                    @if ($l['label'])<span class="cd-muted cd-break"> {{ $l['url'] }}</span>@endif
                                    @if ($l['service'] ?? null)<span class="cd-muted"> · {{ $serviceLabels[$l['service']] ?? $l['service'] }}</span>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="cd-card" aria-labelledby="notes-h">
                    <div class="cd-card-head">
                        <h2 id="notes-h" class="cd-h2">Internal notes and history</h2>
                        <p class="cd-muted">Visible to CRM users only. Never shown to the client.</p>
                    </div>
                    @if ($can['edit'])
                        <form method="POST" action="{{ route('admin.cored.requirements.note', $req->id) }}" class="cd-note-form">@csrf
                            <label for="note" class="cd-label">Add a note</label>
                            <textarea id="note" name="note" rows="3" maxlength="5000" required minlength="2">{{ old('note') }}</textarea>
                            <button type="submit" class="cd-btn cd-btn-primary">Add note</button>
                        </form>
                    @endif
                    <ol class="cd-timeline">
                        @foreach ($events as $e)
                            <li class="cd-event cd-event-{{ $e->type }}">
                                <p class="cd-muted"><time datetime="{{ $e->created_at?->toIso8601String() }}">{{ $e->created_at?->timezone($tz)->format('d M Y, H:i') }}</time> · {{ $e->user?->name ?? 'System' }}</p>
                                @if ($e->type === 'note')
                                    <p class="cd-note">{{ $e->data['text'] ?? '' }}</p>
                                @else
                                    <p>{{ $eventText($e) }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            <aside class="cd-detail-side" aria-label="Brief details">
                <section class="cd-card" aria-labelledby="wf-h">
                    <h2 id="wf-h" class="cd-h3">Workflow</h2>
                    @if ($can['edit'])
                        <form method="POST" action="{{ route('admin.cored.requirements.status', $req->id) }}" class="cd-inline-form">@csrf
                            <label for="wf-status" class="cd-label">Status</label>
                            <div class="cd-inline">
                                <select id="wf-status" name="status">
                                    @foreach ($statuses as $v => $l)<option value="{{ $v }}" @selected($req->status === $v)>{{ $l }}</option>@endforeach
                                </select>
                                <button type="submit" class="cd-btn cd-btn-primary">Save</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.cored.requirements.assign', $req->id) }}" class="cd-inline-form">@csrf
                            <label for="wf-owner" class="cd-label">Owner</label>
                            <div class="cd-inline">
                                <select id="wf-owner" name="user_id">
                                    <option value="">Unassigned</option>
                                    @foreach ($users as $u)<option value="{{ $u->id }}" @selected((int) $req->user_id === $u->id)>{{ $u->name }}</option>@endforeach
                                </select>
                                <button type="submit" class="cd-btn cd-btn-primary">Save</button>
                            </div>
                        </form>
                    @else
                        <dl class="cd-dl cd-dl-tight">
                            <div><dt>Status</dt><dd>{{ $statuses[$req->status] ?? $req->status }}</dd></div>
                            <div><dt>Owner</dt><dd>{{ $owner?->name ?? 'Unassigned' }}</dd></div>
                        </dl>
                    @endif
                </section>

                <section class="cd-card" aria-labelledby="client-h">
                    <h2 id="client-h" class="cd-h3">Client</h2>
                    <dl class="cd-dl cd-dl-tight">
                        <div><dt>Name</dt><dd>{{ $req->contact_name }}</dd></div>
                        <div><dt>Company</dt><dd>{{ $req->company ?: 'Individual / pre-launch' }}</dd></div>
                        <div><dt>Email</dt><dd><a class="cd-break" href="mailto:{{ $req->contact_email }}">{{ $req->contact_email }}</a></dd></div>
                        @if (! empty($req->answers['contact.phone']))<div><dt>Phone</dt><dd>{{ $req->answers['contact.phone'] }}</dd></div>@endif
                        @if (! empty($req->answers['contact.preference']))<div><dt>Prefers</dt><dd>{{ $shown['contact.preference'] ?? $req->answers['contact.preference'] }}</dd></div>@endif
                    </dl>
                    <div class="cd-links-row">
                        @if ($lead && $can['lead'])<a class="cd-btn cd-btn-secondary" href="{{ route('admin.leads.view', $lead->id) }}">Open lead</a>@endif
                        @if ($req->person_id && $can['person'])<a class="cd-btn cd-btn-ghost" href="{{ route('admin.contacts.persons.view', $req->person_id) }}">Open contact</a>@endif
                    </div>
                </section>

                <section class="cd-card" aria-labelledby="rec-h">
                    <h2 id="rec-h" class="cd-h3">Record</h2>
                    <dl class="cd-dl cd-dl-tight">
                        <div><dt>Delivery</dt><dd>Stored in the CRM</dd></div>
                        <div><dt>Notice</dt><dd>{{ $req->notice_version }}</dd></div>
                        <div><dt>Marketing</dt><dd>{{ ($req->consent['marketing'] ?? false) ? 'Opted in' : 'Not opted in' }}</dd></div>
                        <div><dt>WhatsApp</dt><dd>{{ ($req->consent['whatsapp_this_request'] ?? false) ? 'Allowed for this request' : 'Not given' }}</dd></div>
                        <div><dt>Questionnaire</dt><dd>{{ $req->schema_version }}</dd></div>
                    </dl>
                </section>
            </aside>
        </div>
    </div>
</x-admin::layouts>
