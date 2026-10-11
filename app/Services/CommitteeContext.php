<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class CommitteeContext
{
    public const SESSION_KEY = 'active_committee_key';

    public static function current(Request $request, User $user): ?string
    {
        $selected = $request->session()->get(self::SESSION_KEY);

        if ($user->belongsToCommittee($selected)) {
            return $selected;
        }

        $fallback = $user->committeeKeys()[0] ?? null;
        $request->session()->put(self::SESSION_KEY, $fallback);

        return $fallback;
    }

    public static function set(Request $request, User $user, string $committeeKey): void
    {
        abort_unless($user->belongsToCommittee($committeeKey), 403);
        $request->session()->put(self::SESSION_KEY, $committeeKey);
    }
}
