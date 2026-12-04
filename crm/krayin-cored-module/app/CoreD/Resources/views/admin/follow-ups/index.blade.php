<x-admin::layouts>
    <x-slot:title>Follow-ups</x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-4 py-3 shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="text-xl font-bold dark:text-white">Follow-ups</div>
            <div class="flex flex-wrap gap-2 text-sm">
                <span class="rounded bg-red-100 px-2 py-1 font-semibold text-red-800">Overdue: {{ $counts['overdue'] }}</span>
                <span class="rounded bg-amber-100 px-2 py-1 font-semibold text-amber-800">Open: {{ $counts['open'] }}</span>
                <span class="rounded bg-green-100 px-2 py-1 font-semibold text-green-800">Done: {{ $counts['done'] }}</span>
            </div>
        </div>

        <div class="rounded border border-blue-200 bg-blue-50 px-4 py-2 text-sm text-blue-900">
            Every website enquiry creates one follow-up call for the lead owner. Contact the person, then press <b>Mark contacted</b> (or mark the activity done in the lead):
            the lead then moves from <b>New</b> to <b>Follow Up</b>. Later stages (Prospect, Negotiation, Won, Lost) are moved by you.
        </div>

        @if (session('success'))<div class="rounded border border-green-300 bg-green-50 px-4 py-2 text-green-800">{{ session('success') }}</div>@endif

        <div class="overflow-x-auto rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 dark:border-gray-800"><tr>
                    <th class="px-4 py-2">Due</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Lead</th><th class="px-4 py-2">Contact</th>
                    <th class="px-4 py-2">Source</th><th class="px-4 py-2">Owner</th><th class="px-4 py-2">Stage</th><th class="px-4 py-2">Action</th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    @php($overdue = ! $r->completed_at && $r->due_at && $r->due_at->lt($now))
                    <tr class="border-b border-gray-100 dark:border-gray-800 {{ $overdue ? 'bg-red-50 dark:bg-red-950' : '' }}">
                        <td class="whitespace-nowrap px-4 py-2">{{ $r->due_at?->format('d M, H:i') }}</td>
                        <td class="px-4 py-2">
                            @if ($r->completed_at)<span class="font-semibold text-green-700">Done</span>
                            @elseif ($overdue)<span class="font-semibold text-red-700">OVERDUE</span>
                            @else<span class="font-semibold text-amber-700">Open</span>@endif
                        </td>
                        <td class="px-4 py-2"><a class="text-brandColor underline" href="{{ route('admin.leads.view', $r->lead_id) }}">{{ $r->lead_title ?? ('Lead #'.$r->lead_id) }}</a></td>
                        <td class="px-4 py-2">{{ $r->person }}</td>
                        <td class="px-4 py-2">{{ preg_replace('/^Website - /', '', $r->source_name) }}</td>
                        <td class="px-4 py-2">{{ $r->owner ?? 'Unassigned' }}</td>
                        <td class="px-4 py-2">{{ $r->stage }}</td>
                        <td class="px-4 py-2">
                            @unless ($r->completed_at)
                                <form method="POST" action="{{ route('admin.cored.follow_ups.done', $r->id) }}">@csrf<button class="secondary-button" type="submit">Mark contacted</button></form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-6 text-center" colspan="8">No follow-ups yet. They appear automatically when a website enquiry or appointment arrives.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($failed->isNotEmpty())
            <div class="rounded-lg border border-red-300 bg-white p-4 dark:bg-gray-900">
                <div class="mb-2 font-semibold text-red-800">Alerts that failed (retried automatically up to {{ config('cored.alerts.max_attempts') }} times)</div>
                <table class="w-full text-left text-xs"><thead><tr><th class="py-1">Event</th><th>Channel</th><th>Attempts</th><th>Error</th><th>Last try</th></tr></thead><tbody>
                @foreach ($failed as $a)
                    <tr class="border-t"><td class="py-1">{{ $a->event }} #{{ $a->ref_id }}</td><td>{{ $a->channel }}</td><td>{{ $a->attempts }}</td><td>{{ $a->error }}</td><td>{{ $a->last_attempt_at?->format('d M H:i') }}</td></tr>
                @endforeach
                </tbody></table>
            </div>
        @endif
    </div>
</x-admin::layouts>
