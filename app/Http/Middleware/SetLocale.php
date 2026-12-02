<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        // 1. Explicit query parameter (?locale=id or ?lang=en)
        $locale = $request->query('locale') ?: $request->query('lang');

        // 2. User session preference (takes precedence over browser headers)
        if (!$locale && $request->hasSession()) {
            $locale = $request->session()->get('locale');
        }

        // 3. Persistent cookie fallback
        if (!$locale) {
            $locale = $request->cookie('locale');
        }

        // 4. Browser Accept-Language header fallback
        if (!$locale) {
            $header = $request->header('Accept-Language');
            if ($header) {
                $short = strtolower(substr($header, 0, 2));
                $locale = in_array($short, ['id', 'en'], true) ? $short : null;
            }
        }

        // Normalize / sanitize: only allow supported locales ('id', 'en')
        if ($locale && !in_array($locale, ['id', 'en'], true)) {
            $short = strtolower(substr((string) $locale, 0, 2));
            $locale = in_array($short, ['id', 'en'], true) ? $short : null;
        }

        // 5. Default fallback to application locale
        if (!$locale) {
            $locale = config('app.locale', 'id');
        }

        // Sync to session if available and different
        if ($request->hasSession() && $request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        app()->setLocale($locale);

        $response = $next($request);

        $durationMs = round((microtime(true) - $startTime) * 1000, 2);
        $response->headers->set('X-Server-Execution-Time', $durationMs . 'ms');

        return $response;
    }
}
