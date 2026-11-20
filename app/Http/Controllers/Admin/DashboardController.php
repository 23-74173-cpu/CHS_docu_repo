<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommitteeRequestActivity;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\SiteContent;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Services\UimContent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'activity_page' => ['nullable', 'integer', 'min:1'],
        ]);
        $from = Carbon::parse($filters['from'] ?? now()->subDays(29)->toDateString(), config('app.timezone'))->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now()->toDateString(), config('app.timezone'))->endOfDay();

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => 'The start date must be before the end date.']);
        }
        if ($from->diffInDays($to) > 365) {
            throw ValidationException::withMessages(['to' => 'Dashboard ranges cannot exceed 365 days.']);
        }

        $rows = [];
        try {
            $contents = SiteContent::with(['updatedBy', 'publishedBy'])
                ->whereIn('key', array_keys(UimContent::keys()))
                ->get()
                ->keyBy('key');
        } catch (\Throwable) {
            $contents = collect();
        }
        foreach (UimContent::keys() as $key => $label) {
            $row = $contents->get($key);
            $rows[] = [
                'key' => $key,
                'label' => $label,
                'status' => $row?->status() ?? 'unpublished',
                'updated_by' => $row?->updatedBy?->name,
                'updated_at' => $row?->updated_at,
                'published_by' => $row?->publishedBy?->name,
                'published_at' => $row?->published_at,
            ];
        }

        $changed = count(array_filter($rows, fn ($r) => $r['status'] === 'changed'));
        $metrics = auth()->user()->isExecutiveAdmin()
            ? DashboardMetrics::executive(auth()->user())
            : DashboardMetrics::admin();
        $workloadMetrics = DashboardMetrics::analytics($from, $to, includeRecentActivity: false);
        $metrics['committeeWorkload'] = $workloadMetrics['requestWorkloadByCommittee'];
        $activityPagination = DashboardMetrics::paginatedActivity(auth()->user());

        return view('admin.dashboard', [
            'rows' => $rows,
            'changed' => $changed,
            'documentCount' => Document::count(),
            'memberCount' => User::where('role', User::ROLE_MEMBER)->count(),
            'committeeCount' => count(UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? []),
            ...$metrics,
            'activityPagination' => $activityPagination,
            'recentRequestActivity' => $activityPagination->getCollection()->filter(fn ($activity) => $activity instanceof CommitteeRequestActivity),
            'recentDocumentActivity' => $activityPagination->getCollection()->filter(fn ($activity) => $activity instanceof DocumentActivity),
            'unpublishedCmsSections' => count(array_filter($rows, fn (array $row): bool => $row['status'] !== 'published')),
            'analyticsFrom' => Carbon::now()->subDays(30),
            'analyticsTo' => Carbon::now(),
            'dashboardFrom' => $from,
            'dashboardTo' => $to,
        ]);
    }
}
