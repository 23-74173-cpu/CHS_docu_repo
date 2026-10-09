<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteContent;
use App\Services\UimContent;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $rows = [];
        foreach (UimContent::keys() as $key => $label) {
            try {
                $row = UimContent::get($key);
            } catch (\Throwable) {
                $row = null;
            }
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

        return view('admin.dashboard', ['rows' => $rows, 'changed' => $changed]);
    }
}
