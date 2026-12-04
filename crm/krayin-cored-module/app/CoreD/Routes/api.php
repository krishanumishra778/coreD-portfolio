<?php

use App\CoreD\Http\Controllers\BookingController;
use App\CoreD\Http\Controllers\IntakeController;
use App\CoreD\Http\Controllers\PartnerApiController;
use App\CoreD\Http\Controllers\RequirementApiController;
use App\CoreD\Http\Middleware\CorsAllowlist;
use Illuminate\Support\Facades\Route;

// Stateless JSON endpoints: no session, no CSRF cookie. Abuse control = Turnstile + rate limits + validation.
Route::prefix('cored/api')->middleware(['throttle:60,1', CorsAllowlist::class])->group(function () {
    Route::options('{any}', fn () => response()->noContent())->where('any', '(?!requirements(/|$)).*'); // answered by CorsAllowlist
    Route::post('intake', [IntakeController::class, 'store']);
    Route::get('booking/availability', [BookingController::class, 'availability']);
    Route::post('booking', [BookingController::class, 'store']);
    Route::get('partners', [PartnerApiController::class, 'index']);
    Route::get('partners/{slug}/logo', [PartnerApiController::class, 'logo'])->where('slug', '[a-z0-9-]{1,80}')->name('cored.partners.logo');
    Route::get('partners/{slug}', [PartnerApiController::class, 'show'])->where('slug', '[a-z0-9-]{1,80}');
});

// Requirements portal: POST only (+ CORS preflight). A gate exemption, if any, must cover exactly ^/cored/api/requirements(/.*)?$
// for POST + OPTIONS. Fixed URLs (ids travel in headers/body) so the browser caches one preflight per endpoint, not one per chunk.
// Own throttle group: a 250 MB video is ~63 chunk calls; per-IP/per-session limits are enforced in the controller.
Route::prefix('cored/api/requirements')->middleware(['throttle:600,1', CorsAllowlist::class])->controller(RequirementApiController::class)->group(function () {
    Route::options('{any?}', fn () => response()->noContent())->where('any', '.*');
    Route::post('', 'submit');
    Route::post('session', 'session');
    Route::post('uploads', 'uploadInit');
    Route::post('uploads/chunk', 'uploadChunk');
    Route::post('uploads/complete', 'uploadComplete');
    Route::post('uploads/remove', 'uploadRemove');
});
