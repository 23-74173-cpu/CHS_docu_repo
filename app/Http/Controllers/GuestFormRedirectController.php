<?php

namespace App\Http\Controllers;

use App\Rules\GoogleFormUrl;
use App\Services\UimContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class GuestFormRedirectController extends Controller
{
    public function __invoke(string $committee): RedirectResponse|View
    {
        $mapping = collect(UimContent::publishedOf(UimContent::KEY_COMMITTEES))->firstWhere('id', $committee);
        $url = $mapping['google_form_url'] ?? config("guest_forms.forms.{$committee}.public_url");
        if (! is_string($url) || trim($url) === '') {
            $url = config("guest_forms.forms.{$committee}.public_url");
        }

        // Test forms must never override published destinations in production.
        $override = config("guest_forms.forms.{$committee}.url_override");
        if (is_string($override) && $override !== '' && app()->environment(['local', 'testing'])) {
            $url = $override;
        }

        if (Validator::make(['url' => $url], ['url' => ['required', new GoogleFormUrl]])->fails()) {
            return view('guest-forms.unavailable');
        }

        return redirect()->away($url);
    }
}
