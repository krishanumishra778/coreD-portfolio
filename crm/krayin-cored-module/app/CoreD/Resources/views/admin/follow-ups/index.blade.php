<x-admin::layouts>
    <x-slot:title>Follow-ups</x-slot>

    <div class="cd-page">
        <header class="cd-page-head">
            <div>
                <p class="cd-eyebrow">Website enquiries</p>
                <h1 class="cd-h1">Follow-ups</h1>
                <p class="cd-sub">Every website enquiry creates one follow-up call for the lead owner. Contact the person, then press <strong>Mark contacted</strong> (or mark the activity done in the lead): the lead moves from New to Follow Up. Later stages are moved by you.</p>
            </div>
            <dl class="cd-fu-counts" aria-label="Follow-up totals">
                <div><dt>Overdue</dt><dd><span class="cd-badge {{ $counts['overdue'] ? 'is-err' : 'is-plain' }}">{{ $counts['overdue'] }}</span></dd></div>
                <div><dt>Open</dt><dd><span class="cd-badge is-new">{{ $counts['open'] }}</span></dd></div>
                <div><dt>Done</dt><dd><span class="cd-badge is-ok">{{ $counts['done'] }}</span></dd></div>
            </dl>
        </header>

        @if (session('success'))<div class="cd-alert cd-alert-ok" role="status">{{ session('success') }}</div>@endif

        <section aria-labelledby="fu-list">
            <h2 class="cd-sr" id="fu-list">Follow-up calls</h2>

            @if ($rows->isEmpty())
                <div class="cd-blank cd-table-wrap">
                    <strong>No follow-ups yet</strong>
                    <p>They appear automatically when a website enquiry or appointment arrives.</p>
                </div>
            @else
                <div class="cd-table-wrap" role="region" aria-label="Follow-up calls" tabindex="0">
                    <table class="cd-table cd-table-stack">
                        <thead>
                            <tr>
                                <th scope="col">Due</th>
                                <th scope="col">Status</th>
                                <th scope="col">Lead</th>
                                <th scope="col">Contact</th>
                                <th scope="col">Source</th>
                                <th scope="col">Owner</th>
                                <th scope="col">Stage</th>
                                <th scope="col"><span class="cd-sr">Action</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $r)
                                @php($overdue = ! $r->completed_at && $r->due_at && $r->due_at->lt($now))
                                <tr @class(['is-overdue' => $overdue])>
                                    <td data-label="Due" class="cd-nowrap">{{ $r->due_at?->format('d M, H:i') }}</td>
                                    <td data-label="Status">
                                        @if ($r->completed_at)<span class="cd-badge is-ok">Done</span>
                                        @elseif ($overdue)<span class="cd-badge is-err">Overdue</span>
                                        @else<span class="cd-badge is-new">Open</span>@endif
                                    </td>
                                    <td data-label="Lead"><a class="cd-link" href="{{ route('admin.leads.view', $r->lead_id) }}">{{ $r->lead_title ?? ('Lead #'.$r->lead_id) }}</a></td>
                                    <td data-label="Contact">{{ $r->person }}</td>
                                    <td data-label="Source">{{ preg_replace('/^Website - /', '', $r->source_name) }}</td>
                                    <td data-label="Owner">@if ($r->owner){{ $r->owner }}@else<span class="cd-badge is-err is-plain">Unassigned</span>@endif</td>
                                    <td data-label="Stage">{{ $r->stage }}</td>
                                    <td class="cd-td-action">
                                        @unless ($r->completed_at)
                                            <form method="POST" action="{{ route('admin.cored.follow_ups.done', $r->id) }}">@csrf<button class="secondary-button" type="submit">Mark contacted</button></form>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($failed->isNotEmpty())
            <section class="cd-fu-failed" aria-labelledby="fu-failed">
                <div class="cd-card-head">
                    <h2 class="cd-h3" id="fu-failed">Alerts that failed</h2>
                    <p class="cd-muted">Retried automatically up to {{ config('cored.alerts.max_attempts') }} times.</p>
                </div>
                <div class="cd-table-wrap" role="region" aria-label="Failed alerts" tabindex="0">
                    <table class="cd-table cd-table-stack cd-table-compact">
                        <thead><tr><th scope="col">Event</th><th scope="col">Channel</th><th scope="col">Attempts</th><th scope="col">Error</th><th scope="col">Last try</th></tr></thead>
                        <tbody>
                            @foreach ($failed as $a)
                                <tr>
                                    <td data-label="Event">{{ $a->event }} #{{ $a->ref_id }}</td>
                                    <td data-label="Channel">{{ $a->channel }}</td>
                                    <td data-label="Attempts" class="cd-num">{{ $a->attempts }}</td>
                                    <td data-label="Error" class="cd-break">{{ $a->error }}</td>
                                    <td data-label="Last try" class="cd-nowrap">{{ $a->last_attempt_at?->format('d M H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-admin::layouts>
