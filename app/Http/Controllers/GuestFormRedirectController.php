<?php

namespace App\Http\Controllers;

use App\Rules\GoogleFormUrl;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class GuestFormRedirectController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(string $committee): RedirectResponse|View
    {
        $mapping = collect(UimContent::publishedOf(UimContent::KEY_COMMITTEES))->firstWhere('id', $committee);
        $url = $mapping['google_form_url'] ?? null;

        if (Validator::make(['url' => $url], ['url' => ['required', new GoogleFormUrl]])->fails()) {
            return view('guest-forms.unavailable');
        }

        return redirect()->away($url);
    }
}
