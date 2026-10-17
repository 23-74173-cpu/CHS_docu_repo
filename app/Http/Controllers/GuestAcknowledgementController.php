<?php

namespace App\Http\Controllers;

use App\Models\GuestRequest;
use App\Services\GuestDeliveries;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GuestAcknowledgementController extends Controller
{
    public function show(Request $request, int $guestRequest, GuestDeliveries $deliveries): Response
    {
        abort_unless($request->hasValidSignature(), 403, 'This receipt link is invalid or expired.');
        $guest = GuestRequest::findOrFail($guestRequest);
        $deliveries->validateAcknowledgement($guest, (string) $request->query('token'));

        return response()->view('guest-forms.receipt')->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, int $guestRequest, GuestDeliveries $deliveries): Response
    {
        abort_unless($request->hasValidSignature(), 403, 'This receipt link is invalid or expired.');
        $deliveries->acknowledge($guestRequest, (string) $request->query('token'));

        return response()->view('guest-forms.receipt', ['confirmed' => true])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
