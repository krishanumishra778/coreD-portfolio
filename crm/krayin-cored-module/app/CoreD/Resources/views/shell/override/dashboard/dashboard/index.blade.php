{{--
    CoreD override of admin::dashboard.index (Krayin 2.2.8, md5-guarded in AdminShell::OVERRIDES['dashboard']).

    Same data, filters and export as upstream: every panel reads Krayin's own admin.dashboard.stats endpoint with the
    same `type` values, the range picker and pipeline selector feed the same filters, and Export PDF builds the same
    admin.dashboard.export_pdf URL. Upstream's render events are kept at the same points so plugins still attach.

    What changes for staff:
    - one KPI panel (money first, then volume) instead of eight separate cards;
    - deltas say "no earlier data" when the previous period is empty, instead of Krayin's "+100%";
    - single-colour bars with values (stages, sources, types) instead of colour-coded doughnuts;
    - every panel has its own loading, empty (with a next step) and error (with retry) state.
--}}
@php
    $cdCan = [
        'leads' => bouncer()->hasPermission('leads'),
        'persons' => bouncer()->hasPermission('contacts.persons'),
        'products' => bouncer()->hasPermission('products'),
    ];
    $cdCurrency = config('app.currency', 'USD');
@endphp

<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('dashboard', 'admin::app.dashboard.index.title') }}
    </x-slot>

    {!! view_render_event('admin.dashboard.index.header.before') !!}

    <div class="cd-ph cd-dash-head">
        {!! view_render_event('admin.dashboard.index.header.left.before') !!}

        <div>
            <p class="cd-ph-eyebrow">Overview</p>
            <h1 class="cd-ph-title">{{ menu()->getLabel('dashboard', 'admin::app.dashboard.index.title') }}</h1>
            <p class="cd-ph-sub" id="cd-dash-range">
                {{ $startDate->format('d M Y') }} – {{ $endDate->format('d M Y') }} · compared with the period before
            </p>
        </div>

        {!! view_render_event('admin.dashboard.index.header.left.after') !!}

        {!! view_render_event('admin.dashboard.index.header.right.before') !!}

        <v-dashboard-filters>
            <div class="cd-ph-actions" aria-hidden="true">
                <span class="cd-skel" style="width: 240px; height: 38px"></span>
                <span class="cd-skel" style="width: 120px; height: 38px"></span>
            </div>
        </v-dashboard-filters>

        {!! view_render_event('admin.dashboard.index.header.right.after') !!}
    </div>

    {!! view_render_event('admin.dashboard.index.header.after') !!}

    {!! view_render_event('admin.dashboard.index.content.before') !!}

    <div class="cd-dash">
        {!! view_render_event('admin.dashboard.index.content.left.before') !!}

        {!! view_render_event('admin.dashboard.index.revenue.before') !!}
        {!! view_render_event('admin.dashboard.index.over_all.before') !!}

        <!-- KPI panel: revenue + over-all stats -->
        <v-cd-dash-kpis>
            <section class="cd-panel cd-kpis" aria-busy="true">
                @for ($i = 0; $i < 8; $i++)
                    <div class="cd-kpi"><span class="cd-skel" style="width: 60%; height: 12px"></span><span class="cd-skel" style="width: 45%; height: 26px; margin-top: 10px"></span></div>
                @endfor
            </section>
        </v-cd-dash-kpis>

        {!! view_render_event('admin.dashboard.index.revenue.after') !!}
        {!! view_render_event('admin.dashboard.index.over_all.after') !!}

        <div class="cd-dash-row cd-dash-row--main">
            <!-- Leads over time -->
            <v-cd-dash-leads>
                <section class="cd-panel"><div class="cd-panel-b"><span class="cd-skel" style="height: 260px"></span></div></section>
            </v-cd-dash-leads>

            <!-- Open leads by stage -->
            <v-cd-dash-bars
                type="open-leads-by-states"
                title="Open leads by stage"
                value-kind="count"
                empty="No open leads in this pipeline for the selected dates."
                @if ($cdCan['leads']) link="{{ route('admin.leads.index') }}" link-label="Open pipeline" @endif
            >
                <section class="cd-panel"><div class="cd-panel-b"><span class="cd-skel" style="height: 260px"></span></div></section>
            </v-cd-dash-bars>
        </div>

        {!! view_render_event('admin.dashboard.index.content.left.after') !!}

        {!! view_render_event('admin.dashboard.index.content.right.before') !!}

        <div class="cd-dash-row cd-dash-row--halves">
            <v-cd-dash-bars
                type="revenue-by-sources"
                title="Won revenue by source"
                value-kind="money"
                empty="No won leads in this range, so there is no revenue to split by source."
            >
                <section class="cd-panel"><div class="cd-panel-b"><span class="cd-skel" style="height: 160px"></span></div></section>
            </v-cd-dash-bars>

            <v-cd-dash-bars
                type="revenue-by-types"
                title="Won revenue by type"
                value-kind="money"
                empty="No won leads in this range, so there is no revenue to split by type."
            >
                <section class="cd-panel"><div class="cd-panel-b"><span class="cd-skel" style="height: 160px"></span></div></section>
            </v-cd-dash-bars>
        </div>

        <div class="cd-dash-row cd-dash-row--halves">
            <v-cd-dash-list type="top-selling-products">
                <section class="cd-panel"><div class="cd-panel-b"><span class="cd-skel" style="height: 160px"></span></div></section>
            </v-cd-dash-list>

            <v-cd-dash-list type="top-persons">
                <section class="cd-panel"><div class="cd-panel-b"><span class="cd-skel" style="height: 160px"></span></div></section>
            </v-cd-dash-list>
        </div>

        {!! view_render_event('admin.dashboard.index.content.right.after') !!}
    </div>

    {!! view_render_event('admin.dashboard.index.content.after') !!}

    @pushOnce('scripts')
        <!-- Filters: pipeline, date range, export (same contract as upstream) -->
        <script type="text/x-template" id="v-dashboard-filters-template">
            {!! view_render_event('admin.dashboard.index.date_filters.before') !!}

            <div class="cd-ph-actions">
                @if ($pipelines->count() > 1)
                    <label class="sr-only" for="cd-dash-pipeline">Pipeline</label>
                    <select
                        id="cd-dash-pipeline"
                        class="custom-select min-h-[39px] w-[180px] rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-600"
                        v-model="filters.pipeline_id"
                    >
                        @foreach ($pipelines as $pipeline)
                            <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                        @endforeach
                    </select>
                @endif

                <x-admin::flat-picker.date-range
                    ::start-date="filters.start"
                    ::end-date="filters.end"
                    @change="applyDateRange"
                />

                <a
                    :href="exportUrl"
                    target="_blank"
                    rel="noopener"
                    class="secondary-button"
                    title="Download this view as a PDF report"
                >
                    <span class="icon-download text-xl" aria-hidden="true"></span>
                    @lang('admin::app.dashboard.index.export-pdf')
                </a>
            </div>

            {!! view_render_event('admin.dashboard.index.date_filters.after') !!}
        </script>

        <script type="module">
            app.component('v-dashboard-filters', {
                template: '#v-dashboard-filters-template',

                data() {
                    return {
                        filters: {
                            channel: '',
                            pipeline_id: "{{ $defaultPipeline?->id }}",
                            start: "{{ $startDate->format('Y-m-d') }}",
                            end: "{{ $endDate->format('Y-m-d') }}",
                        },
                    };
                },

                computed: {
                    exportUrl() {
                        const params = new URLSearchParams({ start: this.filters.start, end: this.filters.end });

                        if (this.filters.pipeline_id) {
                            params.set('pipeline_id', this.filters.pipeline_id);
                        }

                        return "{{ route('admin.dashboard.export_pdf') }}?" + params.toString();
                    },
                },

                methods: {
                    applyDateRange({ start, end }) {
                        this.filters.start = start;
                        this.filters.end = end;
                    },
                },

                watch: {
                    filters: {
                        handler() {
                            window.cdDash.filters = Object.assign({}, this.filters);
                            window.cdDash.updateRangeLabel(this.filters);
                            this.$emitter.emit('reporting-filter-updated', this.filters);
                        },
                        deep: true,
                    },
                },
            });
        </script>

        <!-- Shared helpers for the dashboard panels -->
        <script type="module">
            const money = new Intl.NumberFormat(document.documentElement.lang || undefined, {
                style: 'currency', currency: @json($cdCurrency), maximumFractionDigits: 0,
            });
            const num = new Intl.NumberFormat(document.documentElement.lang || undefined, { maximumFractionDigits: 2 });
            const fmtDate = (s) => new Date(s + 'T00:00:00').toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });

            window.cdDash = {
                filters: {
                    pipeline_id: "{{ $defaultPipeline?->id }}",
                    start: "{{ $startDate->format('Y-m-d') }}",
                    end: "{{ $endDate->format('Y-m-d') }}",
                },
                statsUrl: "{{ route('admin.dashboard.stats') }}",
                money: (v) => money.format(Number(v) || 0),
                num: (v) => num.format(Number(v) || 0),
                updateRangeLabel(f) {
                    const el = document.getElementById('cd-dash-range');
                    if (el && f.start && f.end) {
                        el.textContent = fmtDate(f.start) + ' – ' + fmtDate(f.end) + ' · compared with the period before';
                    }
                },
                /**
                 * Krayin reports progress as +100% whenever the previous period is empty. That is not a real change, so
                 * the delta says so instead. `upIsGood` decides the colour (lost revenue going up is bad).
                 */
                delta(stat, upIsGood = true) {
                    if (! stat || stat.previous === undefined) {
                        return null;
                    }
                    if (Number(stat.previous) === 0) {
                        return { text: 'No earlier data', tone: 'plain', dir: 0 };
                    }
                    const p = Number(stat.progress) || 0;
                    if (Math.abs(p) < 0.005) {
                        return { text: 'No change', tone: 'plain', dir: 0 };
                    }
                    const good = (p > 0) === upIsGood;
                    return { text: (p > 0 ? '+' : '−') + Math.abs(p).toFixed(1) + '%', tone: good ? 'ok' : 'err', dir: p > 0 ? 1 : -1 };
                },
                /** Shared fetch with loading / error state, re-run on every filter change. */
                mixin(type) {
                    return {
                        data() {
                            return { report: null, isLoading: true, failed: false };
                        },
                        mounted() {
                            this.load(window.cdDash.filters);
                            this.$emitter.on('reporting-filter-updated', this.load);
                        },
                        beforeUnmount() {
                            this.$emitter.off('reporting-filter-updated', this.load);
                        },
                        methods: {
                            load(filters) {
                                this.isLoading = true;
                                this.failed = false;
                                const params = Object.assign({}, filters || window.cdDash.filters, { type: this.statsType || type });
                                this.$axios.get(window.cdDash.statsUrl, { params })
                                    .then((response) => { this.report = response.data; })
                                    .catch(() => { this.failed = true; })
                                    .finally(() => { this.isLoading = false; });
                            },
                            retry() {
                                this.load(window.cdDash.filters);
                            },
                        },
                    };
                },
            };
        </script>

        <!-- KPI panel -->
        <script type="text/x-template" id="v-cd-dash-kpis-template">
            <section class="cd-panel cd-kpis" :aria-busy="isLoading ? 'true' : 'false'" aria-label="Key figures for the selected dates">
                <template v-if="failed">
                    <div class="cd-kpis-error">
                        <div class="cd-error" role="alert">
                            <span>Key figures could not be loaded. Your filters are kept.</span>
                            <button type="button" class="secondary-button" @click="retryAll">Try again</button>
                        </div>
                    </div>
                </template>

                <template v-else>
                    <div class="cd-kpi" :class="{ 'is-primary': tile.primary }" v-for="tile in tiles" :key="tile.key">
                        <p class="cd-kpi-label">@{{ tile.label }}</p>
                        <template v-if="isLoading">
                            <span class="cd-skel" style="width: 55%; height: 26px; margin-top: 8px"></span>
                        </template>
                        <template v-else>
                            <p class="cd-kpi-value cd-num">@{{ tile.value }}</p>
                            <p class="cd-kpi-delta" :class="'is-' + tile.delta.tone" v-if="tile.delta">
                                <span aria-hidden="true" v-if="tile.delta.dir > 0">↑</span>
                                <span aria-hidden="true" v-else-if="tile.delta.dir < 0">↓</span>
                                @{{ tile.delta.text }}
                            </p>
                        </template>
                    </div>
                </template>
            </section>
        </script>

        <script type="module">
            app.component('v-cd-dash-kpis', {
                template: '#v-cd-dash-kpis-template',

                data() {
                    return { revenue: null, overall: null, isLoading: true, failed: false };
                },

                mounted() {
                    this.load(window.cdDash.filters);
                    this.$emitter.on('reporting-filter-updated', this.load);
                },

                beforeUnmount() {
                    this.$emitter.off('reporting-filter-updated', this.load);
                },

                computed: {
                    tiles() {
                        const d = window.cdDash;
                        const r = this.revenue?.statistics || {};
                        const o = this.overall?.statistics || {};
                        const won = r.total_won_revenue, lost = r.total_lost_revenue;

                        return [
                            { key: 'won', primary: true, label: 'Won revenue', value: won?.formatted_total ?? '—', delta: d.delta(won, true) },
                            { key: 'lost', primary: true, label: 'Lost revenue', value: lost?.formatted_total ?? '—', delta: d.delta(lost, false) },
                            { key: 'avg', primary: true, label: 'Average lead value', value: o.average_lead_value?.formatted_total ?? '—', delta: d.delta(o.average_lead_value) },
                            { key: 'leads', primary: true, label: 'Leads created', value: o.total_leads ? d.num(o.total_leads.current) : '—', delta: d.delta(o.total_leads) },
                            { key: 'perday', label: 'Leads per day (average)', value: o.average_leads_per_day ? d.num(o.average_leads_per_day.current) : '—', delta: d.delta(o.average_leads_per_day) },
                            { key: 'quotes', label: 'Quotes created', value: o.total_quotations ? d.num(o.total_quotations.current) : '—', delta: d.delta(o.total_quotations) },
                            { key: 'persons', label: 'New persons', value: o.total_persons ? d.num(o.total_persons.current) : '—', delta: d.delta(o.total_persons) },
                            { key: 'orgs', label: 'New organisations', value: o.total_organizations ? d.num(o.total_organizations.current) : '—', delta: d.delta(o.total_organizations) },
                        ];
                    },
                },

                methods: {
                    load(filters) {
                        this.isLoading = true;
                        this.failed = false;
                        const base = Object.assign({}, filters || window.cdDash.filters);

                        Promise.all([
                            this.$axios.get(window.cdDash.statsUrl, { params: Object.assign({}, base, { type: 'revenue-stats' }) }),
                            this.$axios.get(window.cdDash.statsUrl, { params: Object.assign({}, base, { type: 'over-all' }) }),
                        ])
                            .then(([revenue, overall]) => { this.revenue = revenue.data; this.overall = overall.data; })
                            .catch(() => { this.failed = true; })
                            .finally(() => { this.isLoading = false; });
                    },

                    retryAll() {
                        this.load(window.cdDash.filters);
                    },
                },
            });
        </script>

        <!-- Leads over time: one series at a time, single colour, hover/focus values, table for screen readers -->
        <script type="text/x-template" id="v-cd-dash-leads-template">
            <section class="cd-panel cd-dash-leads" aria-labelledby="cd-dash-leads-t">
                <header class="cd-panel-h">
                    <div>
                        <h2 class="cd-panel-t" id="cd-dash-leads-t">@{{ seriesLabel }} per day</h2>
                        <p class="cd-panel-sub" v-if="! isLoading && ! failed">@{{ total }} in the selected dates</p>
                    </div>
                    <div class="cd-seg" role="group" aria-label="Which leads to show">
                        <button type="button" v-for="s in series" :key="s.key" :aria-pressed="active === s.key ? 'true' : 'false'" @click="active = s.key">@{{ s.label }}</button>
                    </div>
                </header>

                <div class="cd-panel-b">
                    <span class="cd-skel" style="height: 220px" v-if="isLoading"></span>

                    <div class="cd-error" role="alert" v-else-if="failed">
                        <span>The leads chart could not be loaded.</span>
                        <button type="button" class="secondary-button" @click="retry">Try again</button>
                    </div>

                    <div class="cd-blank" v-else-if="! total">
                        <strong>No @{{ seriesLabel.toLowerCase() }} in these dates</strong>
                        <span>Try a longer range from the date picker above.</span>
                    </div>

                    <div class="cd-cols" v-else :style="{ '--n': points.length }">
                        <div class="cd-cols-grid" aria-hidden="true">
                            <span v-for="t in ticks" :key="t" :style="{ bottom: (t / max * 100) + '%' }"><em>@{{ t }}</em></span>
                        </div>
                        <div class="cd-cols-plot">
                            <div
                                class="cd-col"
                                v-for="(p, i) in points"
                                :key="i"
                                tabindex="0"
                                :aria-label="p.label + ': ' + p.count"
                            >
                                <span class="cd-col-bar" :style="{ height: (p.count / max * 100) + '%' }" :class="{ 'is-zero': ! p.count }"></span>
                                <span class="cd-col-tip" role="tooltip"><b>@{{ p.count }}</b> @{{ p.label }}</span>
                            </div>
                        </div>
                        <div class="cd-cols-x" aria-hidden="true">
                            <span v-for="(p, i) in points" :key="i">@{{ (i % labelEvery === 0 || i === points.length - 1) ? p.label : '' }}</span>
                        </div>
                        <table class="sr-only">
                            <caption>@{{ seriesLabel }} per day</caption>
                            <tr><th scope="col">Date</th><th scope="col">Leads</th></tr>
                            <tr v-for="(p, i) in points" :key="'r' + i"><td>@{{ p.label }}</td><td>@{{ p.count }}</td></tr>
                        </table>
                    </div>
                </div>
            </section>
        </script>

        <script type="module">
            app.component('v-cd-dash-leads', {
                template: '#v-cd-dash-leads-template',

                mixins: [window.cdDash.mixin('total-leads')],

                data() {
                    return {
                        active: 'all',
                        series: [
                            { key: 'all', label: 'All' },
                            { key: 'won', label: 'Won' },
                            { key: 'lost', label: 'Lost' },
                        ],
                    };
                },

                computed: {
                    seriesLabel() {
                        return { all: 'Leads created', won: 'Leads won', lost: 'Leads lost' }[this.active];
                    },
                    points() {
                        return (this.report?.statistics?.[this.active]?.over_time || []).map(({ label, count }) => ({ label, count: Number(count) || 0 }));
                    },
                    total() {
                        return this.points.reduce((a, p) => a + p.count, 0);
                    },
                    max() {
                        const m = Math.max(1, ...this.points.map((p) => p.count));
                        const step = m <= 5 ? 1 : Math.ceil(m / 4);
                        return Math.ceil(m / step) * step;
                    },
                    ticks() {
                        const step = this.max <= 5 ? 1 : this.max / 4;
                        const out = [];
                        for (let t = step; t <= this.max; t += step) {
                            out.push(Math.round(t));
                        }
                        return out;
                    },
                    labelEvery() {
                        return Math.max(1, Math.ceil(this.points.length / 7));
                    },
                },
            });
        </script>

        <!-- Horizontal bar breakdown (stages, sources, types) -->
        <script type="text/x-template" id="v-cd-dash-bars-template">
            <section class="cd-panel cd-dash-bars" :aria-label="title">
                <header class="cd-panel-h">
                    <div>
                        <h2 class="cd-panel-t">@{{ title }}</h2>
                        <p class="cd-panel-sub" v-if="! isLoading && ! failed && rows.length">@{{ totalLabel }}</p>
                    </div>
                    <a v-if="link" :href="link" class="cd-link">@{{ linkLabel }}</a>
                </header>

                <div class="cd-panel-b">
                    <span class="cd-skel" style="height: 140px" v-if="isLoading"></span>

                    <div class="cd-error" role="alert" v-else-if="failed">
                        <span>@{{ title }} could not be loaded.</span>
                        <button type="button" class="secondary-button" @click="retry">Try again</button>
                    </div>

                    <div class="cd-blank" v-else-if="! rows.length">
                        <strong>Nothing to show yet</strong>
                        <span>@{{ empty }}</span>
                    </div>

                    <ul class="cd-hbars" v-else>
                        <li v-for="row in rows" :key="row.name">
                            <span class="cd-hbars-name">@{{ row.name }}</span>
                            <span class="cd-hbars-track" aria-hidden="true"><span :style="{ width: Math.max(2, row.share) + '%' }"></span></span>
                            <span class="cd-hbars-val cd-num">@{{ row.display }}</span>
                        </li>
                    </ul>
                </div>
            </section>
        </script>

        <script type="module">
            app.component('v-cd-dash-bars', {
                template: '#v-cd-dash-bars-template',

                props: ['type', 'title', 'valueKind', 'empty', 'link', 'linkLabel'],

                mixins: [window.cdDash.mixin()],

                computed: {
                    statsType() {
                        return this.type;
                    },
                    rows() {
                        const list = (this.report?.statistics || []).map((s) => ({ name: s.name || '—', value: Number(s.total) || 0 }));
                        const max = Math.max(1, ...list.map((r) => r.value));
                        return list.map((r) => ({
                            ...r,
                            share: r.value / max * 100,
                            display: this.valueKind === 'money' ? window.cdDash.money(r.value) : window.cdDash.num(r.value),
                        }));
                    },
                    totalLabel() {
                        const sum = this.rows.reduce((a, r) => a + r.value, 0);
                        return this.valueKind === 'money' ? window.cdDash.money(sum) + ' in total' : window.cdDash.num(sum) + ' open in total';
                    },
                },
            });
        </script>

        <!-- Ranked lists (top products, top persons) -->
        <script type="text/x-template" id="v-cd-dash-list-template">
            <section class="cd-panel cd-dash-list" :aria-label="meta.title">
                <header class="cd-panel-h">
                    <div>
                        <h2 class="cd-panel-t">@{{ meta.title }}</h2>
                        <p class="cd-panel-sub">By won revenue in the selected dates</p>
                    </div>
                </header>

                <div class="cd-panel-b" v-if="isLoading"><span class="cd-skel" style="height: 140px"></span></div>

                <div class="cd-panel-b" v-else-if="failed">
                    <div class="cd-error" role="alert">
                        <span>@{{ meta.title }} could not be loaded.</span>
                        <button type="button" class="secondary-button" @click="retry">Try again</button>
                    </div>
                </div>

                <div class="cd-panel-b" v-else-if="! items.length">
                    <div class="cd-blank">
                        <strong>@{{ meta.emptyTitle }}</strong>
                        <span>@{{ meta.emptyInfo }}</span>
                    </div>
                </div>

                <ol class="cd-rank" v-else>
                    <li v-for="(item, i) in items" :key="item.id">
                        <component :is="meta.href ? 'a' : 'div'" :href="meta.href ? meta.href.replace(':id', item.id) : null" class="cd-rank-row">
                            <span class="cd-rank-n cd-num">@{{ i + 1 }}</span>
                            <span class="cd-rank-main">
                                <span class="cd-rank-name">@{{ item.name }}</span>
                                <span class="cd-rank-meta">@{{ meta.sub(item) }}</span>
                            </span>
                            <span class="cd-rank-val cd-num">@{{ item.formatted_revenue }}</span>
                        </component>
                    </li>
                </ol>
            </section>
        </script>

        <script type="module">
            app.component('v-cd-dash-list', {
                template: '#v-cd-dash-list-template',

                props: ['type'],

                mixins: [window.cdDash.mixin()],

                computed: {
                    statsType() {
                        return this.type;
                    },
                    items() {
                        return this.report?.statistics || [];
                    },
                    meta() {
                        if (this.type === 'top-persons') {
                            return {
                                title: 'Top persons',
                                emptyTitle: 'No won revenue from persons yet',
                                emptyInfo: 'People appear here once a lead linked to them is won in these dates.',
                                href: @json($cdCan['persons'] ? route('admin.contacts.persons.view', ':id') : null),
                                sub: (p) => (p.emails || []).map((e) => e.value).join(', ') || 'No email on file',
                            };
                        }

                        return {
                            title: 'Top products',
                            emptyTitle: 'No products sold yet',
                            emptyInfo: 'Products appear here once they are on a won lead in these dates.',
                            href: @json($cdCan['products'] ? route('admin.products.view', ':id') : null),
                            sub: (p) => 'List price ' + p.formatted_price,
                        };
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
