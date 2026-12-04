@php
    $cdReqs = (isset($lead) && bouncer()->hasPermission('requirements.view'))
        ? \App\CoreD\Http\Controllers\Admin\RequirementAdminController::forLead((int) $lead->id) : collect();
@endphp
@if ($cdReqs->isNotEmpty())
    <div class="cd-lead-panel" role="note" aria-label="Requirements briefs for this lead">
        <span class="cd-muted">Requirements brief:</span>
        @foreach ($cdReqs as $cdR)
            <a class="cd-ref" href="{{ route('admin.cored.requirements.view', $cdR->id) }}">{{ $cdR->public_ref }}</a>
        @endforeach
    </div>
@endif
