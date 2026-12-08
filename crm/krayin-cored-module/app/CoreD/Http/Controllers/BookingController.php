<?php

namespace App\CoreD\Http\Controllers;

use App\CoreD\Services\AvailabilityService;
use App\CoreD\Services\BookingService;
use App\CoreD\Services\TurnstileVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BookingController
{
    public function availability(Request $r, AvailabilityService $svc): JsonResponse
    {
        $k = 'cored:read:ip:'.$r->ip();
        if (RateLimiter::tooManyAttempts($k, config('cored.rate_limits.read_per_minute_ip'))) {
            return response()->json(['ok' => false, 'error' => 'rate_limited'], 429);
        }
        RateLimiter::hit($k, 60);
        $v = Validator::make($r->query(), ['date' => ['required', 'date_format:Y-m-d']]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'error' => 'invalid'], 422);
        }

        return response()->json(['ok' => true, 'timezone' => config('cored.booking.timezone'),
            'slots' => $svc->slotsForDate($v->validated()['date'])]);
    }

    public function store(Request $r, TurnstileVerifier $turnstile): JsonResponse
    {
        $ipKey = 'cored:booking:ip:'.$r->ip();
        if (RateLimiter::tooManyAttempts($ipKey, config('cored.rate_limits.booking_per_minute_ip'))) {
            return response()->json(['ok' => false, 'error' => 'rate_limited'], 429);
        }
        RateLimiter::hit($ipKey, 60);

        $v = Validator::make($r->all(), [
            'request_id' => ['required', 'regex:/^[A-Za-z0-9_-]{16,64}$/'],
            'name' => 'required|string|min:2|max:120',
            'email' => 'required|email:rfc|max:254',
            // Required only when the visitor asks to be reached by phone or WhatsApp; optional for e-mail.
            'phone' => ['nullable', 'required_if:channel,phone,whatsapp', 'string', 'max:24', 'regex:/^[0-9+\-\s()]{6,24}$/'],
            'company' => 'nullable|string|max:120',
            'service' => ['required', 'string', Rule::in(config('cored.booking.services'))],
            'channel' => 'required|in:'.implode(',', config('cored.booking.channels')),
            'message' => 'nullable|string|max:3000',
            'starts_at' => 'required|date',
            'timezone' => 'required|timezone:all',
            'website' => 'nullable|string|max:200',
            'turnstile_token' => 'nullable|string|max:2048',
            // The visitor must have accepted the Terms and Privacy Notice; the CRM stores when, and which privacy-copy version.
            'consent' => 'required|array',
            'consent.terms' => 'accepted',
            'consent.privacy' => 'accepted',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'error' => 'invalid', 'fields' => array_keys($v->errors()->toArray())], 422);
        }
        $d = $v->validated();
        if (($d['website'] ?? '') !== '') {
            return response()->json(['ok' => true, 'status' => 'requested', 'message' => $this->msg()]);
        }
        // Turnstile's idempotency key is per token (not per request): a retry carries the same request_id with a fresh token and must be
        // verified on its own, while the same token sent twice still gets the same answer.
        $t = $turnstile->verify($d['turnstile_token'] ?? null, $r->ip(), $this->tokenKey($d['turnstile_token'] ?? null));
        if (! $t['ok']) {
            return response()->json(['ok' => false, 'error' => 'verification_failed'], $t['reason'] === 'not_configured' ? 503 : 422);
        }

        try {
            $res = app(BookingService::class)->book($d);
        } catch (\Throwable $e) {
            // Nothing was saved (the write is one transaction). Retrying with the same request_id is safe and never duplicates.
            report($e);

            return response()->json(['ok' => false, 'error' => 'unavailable', 'retry_safe' => true], 503);
        }

        return match ($res['status']) {
            'created', 'replayed' => response()->json(['ok' => true, 'status' => 'requested', 'message' => $this->msg()]),
            default => response()->json(['ok' => false, 'error' => 'slot_unavailable'], 409),
        };
    }

    /** A UUID-shaped key derived from the Turnstile token (the token itself is never logged or stored). */
    protected function tokenKey(?string $token): ?string
    {
        if (! is_string($token) || $token === '') {
            return null;
        }
        $h = hash('sha256', $token);

        return substr($h, 0, 8).'-'.substr($h, 8, 4).'-'.substr($h, 12, 4).'-'.substr($h, 16, 4).'-'.substr($h, 20, 12);
    }

    // No Meet link is promised or returned until Calendar integration is verified.
    protected function msg(): string
    {
        return 'We’ll reach out to confirm your appointment.';
    }
}
