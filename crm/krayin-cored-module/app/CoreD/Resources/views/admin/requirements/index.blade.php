<x-admin::layouts>
    <x-slot:title>Requirements</x-slot>

    @php
        $total = array_sum($counts);
        $tab = fn ($status) => route('admin.cored.requirements.index', array_filter(array_merge($filters, ['status' => $status])));
        $ownerNames = $users->pluck('name', 'id');
    @endphp

    <div class="cd-page">
        <header class="cd-page-head">
            <div>
                <p class="cd-eyebrow">Client briefs</p>
                <h1 class="cd-h1">Requirements</h1>
                <p class="cd-sub">Submitted through the requirements portal. Each brief is linked to a CRM contact and lead.</p>
            </div>
            <p class="cd-total" aria-live="polite"><strong>{{ number_format($items->total()) }}</strong> {{ $anyFilter ? 'matching' : 'total' }}</p>
        </header>

        @if (session('success'))<div class="cd-alert cd-alert-ok" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="cd-alert cd-alert-err" role="alert">{{ $errors->first() }}</div>@endif

        <nav class="cd-tabs" aria-label="Filter by status">
            <a href="{{ $tab('') }}" @if ($filters['status'] === '') aria-current="page" @endif>All <span class="cd-count">{{ $total }}</span></a>
            @foreach ($statuses as $v => $l)
                <a href="{{ $tab($v) }}" @if ($filters['status'] === $v) aria-current="page" @endif>{{ $l }} <span class="cd-count">{{ $counts[$v] ?? 0 }}</span></a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.cored.requirements.index') }}" class="cd-filters" role="search" aria-label="Search and filter requirements">
            @if ($filters['status'] !== '')<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            <div class="cd-field cd-field-grow">
                <label for="rq-q">Search</label>
                <input id="rq-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Receipt, name, email or company" maxlength="120">
            </div>
            <div class="cd-field">
                <label for="rq-service">Service</label>
                <select id="rq-service" name="service">
                    <option value="">All services</option>
                    @foreach ($serviceLabels as $v => $l)
                        <option value="{{ $v }}" @selected($filters['service'] === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cd-field">
                <label for="rq-owner">Owner</label>
                <select id="rq-owner" name="owner">
                    <option value="">Anyone</option>
                    <option value="none" @selected($filters['owner'] === 'none')>Unassigned</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected($filters['owner'] === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="cd-field">
                <label for="rq-from">From</label>
                <input id="rq-from" type="date" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="cd-field">
                <label for="rq-to">To</label>
                <input id="rq-to" type="date" name="to" value="{{ $filters['to'] }}">
            </div>
            <div class="cd-field cd-field-check">
                <input id="rq-files" type="checkbox" name="files" value="1" @checked($filters['files'] === '1')>
                <label for="rq-files">With files</label>
            </div>
            <div class="cd-filter-actions">
                <button type="submit" class="cd-btn cd-btn-primary">Apply</button>
                @if ($anyFilter)<a class="cd-btn cd-btn-ghost" href="{{ route('admin.cored.requirements.index') }}">Clear</a>@endif
            </div>
        </form>

        @if ($items->isEmpty())
            <div class="cd-empty" role="status">
                @if ($anyFilter)
                    <h2>No briefs match these filters</h2>
                    <p>Try a different search, or <a href="{{ route('admin.cored.requirements.index') }}">clear all filters</a>.</p>
                @else
                    <h2>No briefs yet</h2>
                    <p>When a client submits the requirements form, the brief appears here with its contact, lead and files.</p>
                @endif
            </div>
        @else
            <div class="cd-table-wrap" role="region" aria-label="Requirements list" tabindex="0">
                <table class="cd-table cd-table-stack">
                    <caption class="cd-sr">Requirements, newest first. {{ $items->total() }} results.</caption>
                    <thead>
                        <tr>
                            <th scope="col">Receipt</th>
                            <th scope="col">Client</th>
                            <th scope="col">Services</th>
                            <th scope="col">Submitted</th>
                            <th scope="col">Status</th>
                            <th scope="col">Owner</th>
                            <th scope="col">Files</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $r)
                            <tr>
                                <td data-label="Receipt"><a class="cd-ref" href="{{ route('admin.cored.requirements.view', $r->id) }}">{{ $r->public_ref }}</a></td>
                                <td data-label="Client">
                                    <span class="cd-strong">{{ $r->contact_name }}</span>
                                    <span class="cd-muted">{{ $r->company ?: 'Individual' }} · {{ $r->contact_email }}</span>
                                </td>
                                <td data-label="Services">
                                    <ul class="cd-chips" aria-label="Services">
                                        @foreach ($r->services as $s)
                                            <li class="cd-chip @if ($r->primary_service === $s) cd-chip-primary @endif">{{ $serviceLabels[$s] ?? $s }}@if ($r->primary_service === $s)<span class="cd-sr"> (primary)</span>@endif</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td data-label="Submitted"><time datetime="{{ $r->submitted_at->toIso8601String() }}">{{ $r->submitted_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</time></td>
                                <td data-label="Status"><span class="cd-status cd-status-{{ $r->status }}">{{ $statuses[$r->status] ?? $r->status }}</span></td>
                                <td data-label="Owner">{{ $r->user_id ? ($ownerNames[$r->user_id] ?? 'User #'.$r->user_id) : 'Unassigned' }}</td>
                                <td data-label="Files">{{ $r->attachment_count ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($items->lastPage() > 1)
                <nav class="cd-pager" aria-label="Pages">
                    @if ($items->onFirstPage())
                        <span class="cd-btn cd-btn-ghost" aria-disabled="true">Previous</span>
                    @else
                        <a class="cd-btn cd-btn-ghost" href="{{ $items->previousPageUrl() }}" rel="prev">Previous</a>
                    @endif
                    <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
                    @if ($items->hasMorePages())
                        <a class="cd-btn cd-btn-ghost" href="{{ $items->nextPageUrl() }}" rel="next">Next</a>
                    @else
                        <span class="cd-btn cd-btn-ghost" aria-disabled="true">Next</span>
                    @endif
                </nav>
            @endif
        @endif
    </div>
</x-admin::layouts>
