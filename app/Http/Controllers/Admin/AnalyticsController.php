<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommitteeRegistry;
use App\Services\DashboardMetrics;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'committee' => ['nullable', Rule::in(CommitteeRegistry::keys())],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $committeeKey = $validated['committee'] ?? null;
        $range = max(1, min(365, $request->integer('range', 30)));
        $fromInput = $request->string('from')->value();
        $toInput = $request->string('to')->value();
        $timezone = config('app.timezone');
        $from = Carbon::parse($fromInput ?: now()->subDays($range - 1)->toDateString(), $timezone)->startOfDay();
        $to = Carbon::parse($toInput ?: now()->toDateString(), $timezone)->endOfDay();

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => 'The start date must be before the end date.']);
        }

        if ($from->diffInDays($to) > 365) {
            throw ValidationException::withMessages(['to' => 'Analytics ranges cannot exceed 365 days.']);
        }

        $metrics = DashboardMetrics::admin($from, $to, $committeeKey);
        if ($request->user()->isExecutiveAdmin()) {
            $metrics['pendingCommitteeRequests'] = collect();
            $metrics['recentActivity'] = collect();
        }

        return view('admin.analytics', [
            ...$metrics,
            'from' => $from,
            'to' => $to,
            'committeeKey' => $committeeKey,
            'committeeOptions' => DashboardMetrics::operationalCommitteeOptions(),
        ]);
    }
}
