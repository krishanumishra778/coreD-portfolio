{{--
    CoreD override of admin::contacts.persons.view (Krayin 2.2.8, md5-guarded in AdminShell::OVERRIDES['records']).

    Same includes, components and render events as upstream. The person's name, organisation, owner, primary email
    and phone, open leads and last touch sit in one record header with the activity actions beside the name; the
    activity timeline is the main column and the editable details + organisation sit in a side column.
--}}
@php
    $cdOwner = $person->user;
    $cdEmail = collect($person->emails ?? [])->pluck('value')->filter()->first();
    $cdPhone = collect($person->contact_numbers ?? [])->pluck('value')->filter()->first();
    $cdOpen = $person->leads()->whereHas('stage', fn ($q) => $q->whereNotIn('code', ['won', 'lost']))->count();
    $cdAllLeads = $person->leads()->count();
    $cdLast = $person->activities()->where('activities.created_at', '<=', now())->latest('activities.created_at')->first();
@endphp

<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.contacts.persons.view.title', ['name' => strip_tags($person->name)])
    </x-slot>

    {!! view_render_event('admin.contact.persons.view.left.before', ['person' => $person]) !!}

    <header class="cd-rec-head" aria-labelledby="cd-person-title">
        <div class="cd-rec-top">
            <div class="cd-rec-id">
                <x-admin::breadcrumbs name="contacts.persons.view" :entity="$person" />

                {!! view_render_event('admin.contact.persons.view.title.before', ['person' => $person]) !!}

                <h1 class="cd-rec-title" id="cd-person-title">{{ $person->name }}</h1>

                @if (filled($person->job_title))
                    <p class="cd-rec-sub">{{ $person->job_title }}@if ($person->organization) · {{ $person->organization->name }}@endif</p>
                @endif

                {!! view_render_event('admin.contact.persons.view.title.after', ['person' => $person]) !!}
            </div>

            <div class="cd-rec-actions">
                {!! view_render_event('admin.contact.persons.view.actions.before', ['person' => $person]) !!}

                <x-admin::activities.actions.mail :entity="$person" entity-control-name="person_id" />

                <x-admin::activities.actions.file :entity="$person" entity-control-name="person_id" />

                <x-admin::activities.actions.note :entity="$person" entity-control-name="person_id" />

                <x-admin::activities.actions.activity :entity="$person" entity-control-name="person_id" />

                {!! view_render_event('admin.contact.persons.view.actions.after', ['person' => $person]) !!}

                @if (bouncer()->hasPermission('contacts.persons.edit'))
                    <a href="{{ route('admin.contacts.persons.edit', $person->id) }}" class="secondary-button cd-rec-edit">
                        <span class="icon-edit text-xl" aria-hidden="true"></span>
                        Edit person
                    </a>
                @endif
            </div>
        </div>

        <dl class="cd-facts cd-facts--flow" aria-label="Person summary">
            <div>
                <dt>Organization</dt>
                <dd>{{ $person->organization?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt>Owner</dt>
                <dd>
                    @if ($cdOwner)
                        <span class="cd-owner"><span class="cd-owner-i" aria-hidden="true">{{ mb_strtoupper(mb_substr($cdOwner->name, 0, 1)) }}</span>{{ $cdOwner->name }}</span>
                    @else
                        <span class="cd-badge is-err is-plain">Unassigned</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt>Email</dt>
                <dd class="cd-trunc">@if ($cdEmail)<a class="cd-link" href="mailto:{{ $cdEmail }}">{{ $cdEmail }}</a>@else<span class="cd-muted-i">None</span>@endif</dd>
            </div>
            <div>
                <dt>Phone</dt>
                <dd>@if ($cdPhone)<a class="cd-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $cdPhone) }}">{{ $cdPhone }}</a>@else<span class="cd-muted-i">None</span>@endif</dd>
            </div>
            <div>
                <dt>Leads</dt>
                <dd>
                    <span class="cd-badge {{ $cdOpen ? 'is-new' : 'is-plain' }}">{{ $cdOpen }} open</span>
                    <span class="cd-muted-i">of {{ $cdAllLeads }}</span>
                </dd>
            </div>
            <div>
                <dt>Last touch</dt>
                <dd>{{ $cdLast ? \Illuminate\Support\Carbon::parse($cdLast->created_at)->diffForHumans() : 'No activity yet' }}</dd>
            </div>
        </dl>

        <div class="cd-rec-tags">
            {!! view_render_event('admin.contact.persons.view.tags.before', ['person' => $person]) !!}

            <x-admin::tags
                :attach-endpoint="route('admin.contacts.persons.tags.attach', $person->id)"
                :detach-endpoint="route('admin.contacts.persons.tags.detach', $person->id)"
                :added-tags="$person->tags"
            />

            {!! view_render_event('admin.contact.persons.view.tags.after', ['person' => $person]) !!}
        </div>
    </header>

    <div class="cd-rec-body">
        <div class="cd-rec-main">
            {!! view_render_event('admin.contact.persons.view.right.before', ['person' => $person]) !!}

            <x-admin::activities :endpoint="route('admin.contacts.persons.activities.index', $person->id)" />

            {!! view_render_event('admin.contact.persons.view.right.after', ['person' => $person]) !!}
        </div>

        <aside class="cd-rec-side" aria-label="Person details">
            @include ('admin::contacts.persons.view.attributes')

            @include ('admin::contacts.persons.view.organization')
        </aside>
    </div>

    {!! view_render_event('admin.contact.persons.view.left.after', ['person' => $person]) !!}
</x-admin::layouts>
