<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class GuestFormRedirectController extends Controller
{
    public function __invoke(string $committee): RedirectResponse
    {
        abort_unless(in_array($committee, ['cfim', 'chear', 'cads'], true), 404);

        return redirect()->route('member.committee-requests.create', ['committee' => $committee]);
    }
}
