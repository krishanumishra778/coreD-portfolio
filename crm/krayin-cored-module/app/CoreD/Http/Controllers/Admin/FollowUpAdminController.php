<?php

namespace App\CoreD\Http\Controllers\Admin;

use App\CoreD\Models\AlertLog;
use App\CoreD\Models\FollowUp;
use App\CoreD\Services\AlertService;
use App\CoreD\Services\FollowUpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Webkul\Activity\Models\Activity;

class FollowUpAdminController
{
    public function index(): View
    {
        // Opportunistic: a visit also runs the scheduler work, so alerts still flow where cron is not configured yet.
        try {
            app(AlertService::class)->runDue();
        } catch (\Throwable $e) {
        }
        $rows = FollowUp::query()
            ->leftJoin('leads', 'leads.id', '=', 'cored_follow_ups.lead_id')
            ->leftJoin('lead_pipeline_stages as s', 's.id', '=', 'leads.lead_pipeline_stage_id')
            ->leftJoin('persons', 'persons.id', '=', 'cored_follow_ups.person_id')
            ->leftJoin('users', 'users.id', '=', 'leads.user_id')
            ->orderByRaw('cored_follow_ups.completed_at is null desc')->orderBy('cored_follow_ups.due_at')
            ->limit(300)
            ->get(['cored_follow_ups.*', 'leads.title as lead_title', 's.name as stage', 'persons.name as person', 'users.name as owner']);
        $now = now();
        $failed = AlertLog::where('status', 'failed')->orderByDesc('id')->limit(20)->get();

        return view('cored::admin.follow-ups.index', [
            'rows' => $rows, 'now' => $now, 'failed' => $failed,
            'counts' => [
                'overdue' => $rows->filter(fn ($r) => ! $r->completed_at && $r->due_at && $r->due_at->lt($now))->count(),
                'open' => $rows->filter(fn ($r) => ! $r->completed_at)->count(),
                'done' => $rows->filter(fn ($r) => $r->completed_at)->count(),
            ],
        ]);
    }

    /** One-click "contacted": marks the follow-up activity done, which moves the lead New -> Follow Up. */
    public function done(int $id): RedirectResponse
    {
        $fu = FollowUp::findOrFail($id);
        $activity = $fu->activity_id ? Activity::find($fu->activity_id) : null;
        if ($activity && ! $activity->is_done) {
            DB::table('activities')->where('id', $activity->id)->update(['is_done' => 1, 'updated_at' => now()]);
            app(FollowUpService::class)->whenDone($activity->fresh());
        }

        return redirect()->route('admin.cored.follow_ups.index')->with('success', 'Follow-up marked done. The lead moved to the Follow Up stage.');
    }
}
