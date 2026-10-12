<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\SiteContent;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Services\UimContent;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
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
            : DashboardMetrics::admin(now()->subDays(30)->startOfDay(), now()->endOfDay());

        return view('admin.dashboard', [
            'rows' => $rows,
            'changed' => $changed,
            'documentCount' => Document::count(),
            'memberCount' => User::where('role', User::ROLE_MEMBER)->count(),
            'committeeCount' => count(UimContent::draftOf(UimContent::KEY_COMMITTEES) ?? []),
            ...$metrics,
            'unpublishedCmsSections' => count(array_filter($rows, fn (array $row): bool => $row['status'] !== 'published')),
            'analyticsFrom' => Carbon::now()->subDays(30),
            'analyticsTo' => Carbon::now(),
        ]);
    }
}
