<?php

namespace App\Http\Controllers;

use App\Http\Requests\Guest\ImportGuestRequest;
use App\Services\GuestImports;
use Illuminate\Http\JsonResponse;

class GoogleFormImportController extends Controller
{
    public function __invoke(ImportGuestRequest $request, GuestImports $imports): JsonResponse
    {
        $guest = $imports->import($request->validated(), $request->attributes->get('guest_form'));

        return response()->json(['reference' => $guest->reference, 'status' => $guest->status]);
    }
}
