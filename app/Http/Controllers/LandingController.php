<?php

namespace App\Http\Controllers;

class LandingController extends Controller
{
    public function index()
    {
        return view('uim-alternative', ['uim' => $this->payload(), 'showMemberEmails' => false]);
    }

    /**
     * Never break the public page: without a database (or before the
     * first publish) the Blade FALLBACK_DATA takes over.
     */
    private function payload(): ?array
    {
        try {
            return \App\Services\UimContent::publishedPayload();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
