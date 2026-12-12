<?php

use App\Http\Controllers\QrRedirectController;
use Illuminate\Support\Facades\Route;

// QR codes printed on packs: permanent short link -> current product page.
Route::get('/q/{token}', QrRedirectController::class)->where('token', '[A-Za-z0-9]{4,16}')->name('qr');

// The Vue SPA handles every non-API route (vue-router history mode).
Route::view('/{any?}', 'app')->where('any', '^(?!api|storage|build|images).*$');
