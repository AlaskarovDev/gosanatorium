<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Referral\ReferralService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rule 2.2: ?ref=CODE on any page → first-party cookie gs_ref (cookie lifetime from settings),
 * then 302 to the same URL without ?ref (so ?ref URLs are never indexed). The last valid code wins.
 */
class CaptureReferral
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || ! $request->query->has('ref') || $request->is('admin', 'admin/*', 'agency/*', 'api/*')) {
            return $next($request);
        }

        $query = $request->query->all();
        $raw = is_string($query['ref'] ?? null) ? $query['ref'] : '';
        unset($query['ref']);
        $qs = http_build_query($query);
        $target = url()->current() . ($qs !== '' ? '?' . $qs : '');

        $response = redirect()->to($target, 302);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        try {
            $service = app(ReferralService::class);
            $code = $service->enabled() ? $service->findActiveCode($raw) : null;
            if ($code) {
                $minutes = max(1, (int) $service->settings()->cookie_days) * 24 * 60;
                // Not HttpOnly: the booking form script shows the chip / removes the code on «×»
                $response->withCookie(cookie(ReferralService::COOKIE, $code->code, $minutes, '/', null, $request->isSecure(), false, false, 'Lax'));
                // One-shot marker for the analytics event ref_link_visit (read and deleted by JS)
                $response->withCookie(cookie('gs_ref_visit', $code->code, 10, '/', null, $request->isSecure(), false, false, 'Lax'));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('CaptureReferral: ' . $e->getMessage());
        }

        return $response;
    }
}
