<?php

use App\Http\Controllers\GoogleFormImportController;
use App\Http\Middleware\AuthenticateGoogleFormImport;
use Illuminate\Support\Facades\Route;

Route::post('/integrations/google-forms/import', GoogleFormImportController::class)
    ->middleware(['throttle:30,1', AuthenticateGoogleFormImport::class])->name('guest-forms.import');
