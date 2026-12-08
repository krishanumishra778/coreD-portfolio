{{--
    CoreD override of admin::leads.view (Krayin 2.2.8, md5-guarded in AdminShell::OVERRIDES['leads']).

    Same includes, components, permissions and render events as upstream; only the arrangement changes so the
    things staff look for first sit at the top of the page:
    - a record header with the title, tags, and the four facts that drive the next step: stage, owner, value and
      expected close, plus the next planned activity (or a clear "nothing planned" prompt) and how stale the lead is;
    - the activity actions (mail, file, note, activity) and Edit next to the title, not inside a side column;
    - the stage stepper directly under the header, then the activity timeline as the main column and the editable
      lead details + contact person in a narrower side column.
--}}
@php
    $cdStage = $lead->stage;
    $cdOwner = $lead->user;
    $cdNext = $lead->activities()
        ->where('activities.is_done', 0)
        ->whereNotNull('activities.schedule_from')
        ->orderBy('activities.schedule_from')
        ->first();
    $cdLast = $lead->activities()->where('activities.created_at', '<=', now())->latest('activities.created_at')->first();
    $cdRotten = (int) $lead->rotten_days;
    $cdStageTone = match ($cdStage?->code) {
        'won' => 'is-ok',
        'lost' => 'is-err',
        default => 'is-ink',
    };
    $cdTypeLabel = [
        'call' => 'Call', 'meeting' => 'Meeting', 'lunch' => 'Lunch', 'note' => 'Note',
        'file' => 'File', 'email' => 'Email', 'task' => 'Task',
    ];
@endphp

<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.leads.view.title', ['title' => strip_tags($lead->title)])
    </x-slot>

    <!-- Record header -->
    <header class="cd-rec-head" aria-labelledby="cd-lead-title">
        <div class="cd-rec-top">
            <div class="cd-rec-id">
                <x-admin::breadcrumbs name="leads.view" :entity="$lead" />

                {!! view_render_event('admin.leads.view.title.before', ['lead' => $lead]) !!}

                <h1 class="cd-rec-title" id="cd-lead-title">{{ $lead->title }}</h1>

                {!! view_render_event('admin.leads.view.title.after', ['lead' => $lead]) !!}
            </div>

            <div class="cd-rec-actions">
                {!! view_render_event('admin.leads.view.actions.before', ['lead' => $lead]) !!}

                @if (bouncer()->hasPermission('mail.compose'))
                    <x-admin::activities.actions.mail
                        :entity="$lead"
                        :emails="collect($lead->person?->emails ?? [])->pluck('value')->filter()->values()->toArray()"
                        entity-control-name="lead_id"
                    />
                @endif

                @if (bouncer()->hasPermission('activities.create'))
                    <x-admin::activities.actions.file :entity="$lead" entity-control-name="lead_id" />

                    <x-admin::activities.actions.note :entity="$lead" entity-control-name="lead_id" />

                    <x-admin::activities.actions.activity :entity="$lead" entity-control-name="lead_id" />
                @endif

                {!! view_render_event('admin.leads.view.actions.after', ['lead' => $lead]) !!}

                @if (bouncer()->hasPermission('leads.edit'))
                    <a href="{{ route('admin.leads.edit', $lead->id) }}" class="secondary-button cd-rec-edit">
                        <span class="icon-edit text-xl" aria-hidden="true"></span>
                        Edit lead
                    </a>
                @endif
            </div>
        </div>

        <!-- The facts that decide the next step -->
        <dl class="cd-facts" aria-label="Lead summary">
            <div>
                <dt>Stage</dt>
                <dd><span class="cd-badge {{ $cdStageTone }}">{{ $cdStage?->name ?? '—' }}</span></dd>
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
                <dt>Value</dt>
                <dd class="cd-num">{{ $lead->lead_value !== null ? core()->formatBasePrice($lead->lead_value) : '—' }}</dd>
            </div>
            <div>
                <dt>Expected close</dt>
                <dd>
                    @if ($lead->expected_close_date)
                        {{ \Illuminate\Support\Carbon::parse($lead->expected_close_date)->format('d M Y') }}
                        @if (! in_array($cdStage?->code, ['won', 'lost'], true) && \Illuminate\Support\Carbon::parse($lead->expected_close_date)->isPast())
                            <span class="cd-badge is-err is-plain">Overdue</span>
                        @endif
                    @else
                        <span class="cd-muted-i">Not set</span>
                    @endif
                </dd>
            </div>
            <div class="cd-facts-next">
                <dt>Next action</dt>
                <dd>
                    @if ($cdNext)
                        @php $cdWhen = \Illuminate\Support\Carbon::parse($cdNext->schedule_from); @endphp
                        <span class="cd-next">
                            <span class="cd-badge {{ $cdWhen->isPast() ? 'is-err' : 'is-new' }}">{{ $cdWhen->isPast() ? 'Overdue' : ($cdWhen->isToday() ? 'Today' : $cdWhen->format('d M')) }}</span>
                            <span>{{ $cdTypeLabel[$cdNext->type] ?? ucfirst((string) $cdNext->type) }}: {{ $cdNext->title }}</span>
                            <span class="cd-muted-i">{{ $cdWhen->format('d M Y, g:i A') }}</span>
                        </span>
                    @else
                        <span class="cd-next">
                            <span class="cd-badge is-plain">Nothing planned</span>
                            @if (bouncer()->hasPermission('activities.create') && ! in_array($cdStage?->code, ['won', 'lost'], true))
                                <span class="cd-muted-i">Use <strong>Activity</strong> above to schedule a call or meeting.</span>
                            @endif
                        </span>
                    @endif
                </dd>
            </div>
            <div>
                <dt>Last touch</dt>
                <dd>
                    {{ $cdLast ? \Illuminate\Support\Carbon::parse($cdLast->created_at)->diffForHumans() : 'No activity yet' }}
                    @if ($cdRotten > 0)
                        <span class="cd-badge is-err is-plain" title="@lang('admin::app.leads.view.rotten-days', ['days' => $cdRotten])">Stale {{ $cdRotten }}d</span>
                    @endif
                </dd>
            </div>
        </dl>

        <div class="cd-rec-tags">
            {!! view_render_event('admin.leads.view.tags.before', ['lead' => $lead]) !!}

            <x-admin::tags
                :attach-endpoint="route('admin.leads.tags.attach', $lead->id)"
                :detach-endpoint="route('admin.leads.tags.detach', $lead->id)"
                :added-tags="$lead->tags"
            />

            {!! view_render_event('admin.leads.view.tags.after', ['lead' => $lead]) !!}
        </div>
    </header>

    <!-- Stage stepper -->
    <div class="cd-rec-stages">
        @include ('admin::leads.view.stages')
    </div>

    <div class="cd-rec-body">
        {!! view_render_event('admin.leads.view.right.before', ['lead' => $lead]) !!}

        <!-- Main: activity timeline and lead tabs -->
        <div class="cd-rec-main">
            {!! view_render_event('admin.leads.view.activities.before', ['lead' => $lead]) !!}

            <x-admin::activities
                :endpoint="route('admin.leads.activities.index', $lead->id)"
                :email-detach-endpoint="route('admin.leads.emails.detach', $lead->id)"
                :activeType="request()->query('tab') ?? (request()->query('from') === 'quotes' ? 'quotes' : 'all')"
                :extra-types="[
                    ['name' => 'description', 'label' => trans('admin::app.leads.view.tabs.description')],
                    ['name' => 'products', 'label' => trans('admin::app.leads.view.tabs.products')],
                    ['name' => 'quotes', 'label' => trans('admin::app.leads.view.tabs.quotes')],
                ]"
            >
                <x-slot:products>
                    @include ('admin::leads.view.products')
                </x-slot>

                <x-slot:quotes>
                    @include ('admin::leads.view.quotes')
                </x-slot>

                <x-slot:description>
                    <div class="cd-rec-desc">
                        @if (filled($lead->description))
                            {{ $lead->description }}
                        @else
                            <p class="cd-muted-i">No description yet.</p>
                        @endif
                    </div>
                </x-slot>
            </x-admin::activities>

            {!! view_render_event('admin.leads.view.activities.after', ['lead' => $lead]) !!}
        </div>

        {!! view_render_event('admin.leads.view.right.after', ['lead' => $lead]) !!}

        {!! view_render_event('admin.leads.view.left.before', ['lead' => $lead]) !!}

        <!-- Side: editable details and contact person -->
        <aside class="cd-rec-side" aria-label="Lead details">
            @include ('admin::leads.view.attributes')

            @include ('admin::leads.view.person')
        </aside>

        {!! view_render_event('admin.leads.view.left.after', ['lead' => $lead]) !!}
    </div>
</x-admin::layouts>
