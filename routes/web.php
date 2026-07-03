<?php

use App\Http\Controllers\RedirectShortLinkController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/{shortCode}', RedirectShortLinkController::class)
    ->where('shortCode', '[A-Za-z0-9_-]{3,32}')
    ->middleware('throttle:short-links.redirect')
    ->name('short-links.redirect');
