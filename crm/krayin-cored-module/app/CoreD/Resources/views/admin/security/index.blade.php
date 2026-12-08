<x-admin::layouts>
    <x-slot:title>Security</x-slot>

    @php
        $tz = config('app.timezone');
        $engineName = ['none' => 'Not configured', 'clamd' => 'ClamAV (daemon)', 'clamdscan' => 'ClamAV (clamdscan)', 'clamscan' => 'ClamAV (clamscan)', 'cloudmersive' => 'Cloudmersive Virus Scan API', 'local' => 'Built-in check'];
        $resultLabel = ['clean' => 'Clean', 'infected' => 'Blocked', 'error' => 'Error', 'too_large' => 'Too large to scan', 'none' => 'Not scanned'];
        $resultClass = ['clean' => 'available', 'infected' => 'rejected', 'error' => 'pending_review', 'too_large' => 'pending_review', 'none' => 'pending_review'];
        $reasonLabel = ['awaiting_staff_review' => 'Waiting: no scanner when uploaded', 'scanner_unavailable' => 'Waiting: scan failed, will retry', 'too_large_for_scanner' => 'Waiting: too large for the scanner'];
        $eventLabel = ['enquiry' => 'Website enquiry', 'appointment' => 'Appointment', 'follow_up_due' => 'Follow-up due', 'follow_up_overdue' => 'Follow-up overdue',
            'requirement' => 'Requirements brief', 'malware' => 'Malware blocked', 'test' => 'Test alert'];
        $mb = fn ($b) => $b ? rtrim(rtrim(number_format($b / 1000000, 1), '0'), '.').' MB' : '—';
    @endphp

    <div class="cd-page">
        <header class="cd-page-head">
            <div>
                <p class="cd-eyebrow">Uploads and alerts</p>
                <h1 class="cd-h1">Security</h1>
                <p class="cd-sub">Virus scanning for files sent through the requirements portal, and who gets CRM alerts.</p>
            </div>
        </header>

        @if (session('success'))<div class="cd-alert cd-alert-ok" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="cd-alert cd-alert-err" role="alert">{{ $errors->first() }}</div>@endif

        <div class="cd-detail">
            <div class="cd-detail-main">
                <section class="cd-card" aria-labelledby="scan-h">
                    <div class="cd-card-head">
                        <h2 id="scan-h" class="cd-h2">Virus scanning</h2>
                        <p class="cd-muted">Every upload gets a built-in check for test viruses and programs, then goes to the scanning engine. Only files the engine passes can be opened without a review.</p>
                    </div>
                    <dl class="cd-dl">
                        <div><dt>Engine</dt><dd>{{ $engineName[$scanner['engine']] ?? $scanner['engine'] }}
                            @if ($scanner['ready'] && ! $scanner['problem']) <span class="cd-state cd-state-available">Ready</span>@else <span class="cd-state cd-state-rejected">Not ready</span>@endif</dd></div>
                        @if ($scanner['problem'])<div><dt>Needs attention</dt><dd>{{ $scanner['problem'] }}</dd></div>@endif
                        @if ($scanner['endpoint_host'])<div><dt>Service</dt><dd>{{ $scanner['endpoint_host'] }}</dd></div>@endif
                        @if ($scanner['max_bytes'])<div><dt>Largest file sent</dt><dd>{{ $mb($scanner['max_bytes']) }}. Larger files wait for a review.</dd></div>@endif
                        <div><dt>Last 30 days</dt><dd>{{ (int) ($totals['clean'] ?? 0) }} clean · {{ (int) ($totals['infected'] ?? 0) }} blocked · {{ (int) ($totals['error'] ?? 0) }} errors · {{ (int) ($totals['too_large'] ?? 0) }} too large</dd></div>
                        <div><dt>Files waiting</dt><dd>
                            @if (array_sum($blocked) === 0) None
                            @else
                                @foreach ($blocked as $reason => $n){{ $n }} · {{ $reasonLabel[$reason] ?? str_replace('_', ' ', (string) $reason) }}@if (! $loop->last)<br>@endif @endforeach
                                <br><span class="cd-muted">Open the brief to review a waiting file.</span>
                            @endif
                        </dd></div>
                        <div><dt>Brief retention</dt><dd>{{ $retentionDays > 0 ? 'Sent briefs and their files are deleted '.$retentionDays.' days after submission.' : 'Off: briefs are kept until staff delete them.' }}</dd></div>
                    </dl>
                    @if ($canManage)
                        <div class="cd-file-actions cd-actions-left">
                            <form method="POST" action="{{ route('admin.cored.security.test_scanner') }}">@csrf
                                <button type="submit" class="cd-btn cd-btn-secondary">Run scanner test</button>
                            </form>
                            <form method="POST" action="{{ route('admin.cored.security.rescan') }}">@csrf
                                <button type="submit" class="cd-btn cd-btn-ghost" @disabled($scanner['engine'] === 'none')>Re-scan waiting files</button>
                            </form>
                        </div>
                        <p class="cd-muted cd-small">The test sends the harmless EICAR test string to the engine; a working engine reports it as a virus.@if ($scanner['engine'] === 'cloudmersive') Each test uses one API call.@endif</p>
                    @endif
                </section>

                <section class="cd-card" aria-labelledby="hist-h">
                    <div class="cd-card-head">
                        <h2 id="hist-h" class="cd-h2">Recent scans</h2>
                        <p class="cd-muted">The latest 50. File names and contents are never shown here.</p>
                    </div>
                    @if ($events->isEmpty())
                        <p class="cd-empty-inline">No scans yet.</p>
                    @else
                        <div class="cd-table-wrap" role="region" aria-label="Recent scans" tabindex="0">
                            <table class="cd-table cd-table-stack">
                                <caption class="cd-sr">Recent malware scans, newest first.</caption>
                                <thead><tr><th scope="col">When</th><th scope="col">Result</th><th scope="col">Engine</th><th scope="col">Detail</th><th scope="col">Brief</th></tr></thead>
                                <tbody>
                                    @foreach ($events as $e)
                                        @php $at = \Illuminate\Support\Carbon::parse($e->created_at); @endphp
                                        <tr>
                                            <td data-label="When"><time datetime="{{ $at->toIso8601String() }}">{{ $at->timezone($tz)->format('d M Y, H:i') }}</time></td>
                                            <td data-label="Result"><span class="cd-state cd-state-{{ $resultClass[$e->result] ?? 'pending_review' }}">{{ $resultLabel[$e->result] ?? $e->result }}</span>@if ($e->is_test) <span class="cd-muted">(test)</span>@endif</td>
                                            <td data-label="Engine">{{ $engineName[$e->engine] ?? $e->engine }}<span class="cd-muted"> · {{ $e->ms }} ms</span></td>
                                            <td data-label="Detail" class="cd-break">{{ $e->signature ?: ($e->error ?: ($e->kind ? ucfirst($e->kind) : '—')) }}</td>
                                            <td data-label="Brief">
                                                @if ($e->public_ref && bouncer()->hasPermission('requirements.view'))<a class="cd-ref" href="{{ route('admin.cored.requirements.view', $e->requirement_id) }}">{{ $e->public_ref }}</a>
                                                @elseif ($e->is_test) —
                                                @else <span class="cd-muted">{{ $e->public_ref ?: 'Unsent draft' }}</span>@endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>

            <aside class="cd-detail-side" aria-label="Alerts">
                <section class="cd-card" aria-labelledby="al-h">
                    <div class="cd-card-head">
                        <h2 id="al-h" class="cd-h2">Alerts</h2>
                        <p class="cd-muted">New enquiries, briefs, appointments, follow-ups and blocked malware.</p>
                    </div>
                    @if ($canManage)
                        <form method="POST" action="{{ route('admin.cored.security.alerts') }}" class="cd-note-form">@csrf
                            <label class="cd-label" for="sec-rcpt">E-mail recipients</label>
                            <textarea id="sec-rcpt" name="recipients" rows="3" maxlength="600" aria-describedby="sec-rcpt-help" autocomplete="off">{{ old('recipients', implode(', ', $recipients)) }}</textarea>
                            <p id="sec-rcpt-help" class="cd-muted cd-small">Up to 5 addresses, separated by commas.@if ($recipientsFromEnv) Currently taken from the server setting CORED_NOTIFY_TO.@endif</p>
                            <div class="cd-field cd-field-check"><input id="sec-email" type="checkbox" name="email" value="1" @checked($email)><label for="sec-email">Send e-mail alerts</label></div>
                            <div class="cd-field cd-field-check"><input id="sec-bell" type="checkbox" name="bell" value="1" @checked($bell)><label for="sec-bell">Show alerts in the CRM bell</label></div>
                            <button type="submit" class="cd-btn cd-btn-primary">Save alert settings</button>
                        </form>
                        <form method="POST" action="{{ route('admin.cored.security.test_alert') }}">@csrf
                            <button type="submit" class="cd-btn cd-btn-ghost">Send test alert</button>
                        </form>
                    @else
                        <dl class="cd-dl cd-dl-tight">
                            <div><dt>E-mail</dt><dd>{{ $email ? (implode(', ', $recipients) ?: 'No recipients') : 'Off' }}</dd></div>
                            <div><dt>Bell</dt><dd>{{ $bell ? 'On' : 'Off' }}</dd></div>
                        </dl>
                    @endif
                    @unless ($mailReady)<p class="cd-muted cd-small">Mail is not set up on this server (MAIL_MAILER is “{{ config('mail.default') }}”), so e-mail alerts are written to the log instead of being sent.</p>@endunless
                </section>

                <section class="cd-card" aria-labelledby="alog-h">
                    <div class="cd-card-head"><h2 id="alog-h" class="cd-h3">Recent alerts</h2></div>
                    @if ($alerts->isEmpty())
                        <p class="cd-empty-inline">No alerts yet.</p>
                    @else
                        <ul class="cd-timeline">
                            @foreach ($alerts as $a)
                                <li class="cd-event">
                                    <p>{{ $eventLabel[$a->event] ?? $a->event }} · {{ $a->channel === 'bell' ? 'Bell' : 'E-mail' }}:
                                        <strong>{{ $a->status === 'sent' ? 'sent' : ($a->status === 'failed' ? 'failed' : 'pending') }}</strong>@if ($a->status === 'failed' && $a->error) <span class="cd-muted">({{ \Illuminate\Support\Str::limit(str_replace('_', ' ', $a->error), 60) }}, {{ $a->attempts }} tries)</span>@endif</p>
                                    <p class="cd-muted"><time datetime="{{ $a->created_at->toIso8601String() }}">{{ $a->created_at->timezone($tz)->format('d M, H:i') }}</time></p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </aside>
        </div>
    </div>
</x-admin::layouts>
