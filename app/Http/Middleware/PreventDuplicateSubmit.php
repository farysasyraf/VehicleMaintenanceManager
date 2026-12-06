<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forms carry a one-time `_once` token (added by garage.js). If the same
 * token arrives again (a double tap, or the phone resending a form), the
 * request is not processed a second time: the user is sent to where the
 * first submission went instead. This stops duplicate vehicles, services
 * and fuel entries.
 */
class PreventDuplicateSubmit
{
    private const TTL_MINUTES = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->input('_once');
        if ($request->isMethodSafe() || ! is_string($token) || ! preg_match('/^[A-Za-z0-9-]{8,64}$/', $token)) {
            return $next($request);
        }

        $key = 'once:'.($request->user()?->id ?? 'guest').':'.$token;

        if (($seen = Cache::get($key)) !== null) {
            return redirect()->to($seen === 'pending' ? url()->previous() : $seen);
        }

        // Mark before handling, so a second copy arriving mid-request is also caught.
        Cache::put($key, 'pending', now()->addMinutes(self::TTL_MINUTES));

        $response = $next($request);

        if ($response instanceof RedirectResponse && ! $request->session()->has('errors')) {
            Cache::put($key, $response->getTargetUrl(), now()->addMinutes(self::TTL_MINUTES));
        } else {
            // Validation failed or no redirect: let the user fix the form and send it again.
            Cache::forget($key);
        }

        return $response;
    }
}
