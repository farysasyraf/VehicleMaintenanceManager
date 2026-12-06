<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forms carry `_back`: the address of the page they were on, as the server
 * rendered it (see garage.js). It replaces the Referer header, so back() and
 * validation redirects return to the right page.
 *
 * Why: in the phone app, after a form is saved the WebView keeps showing the
 * form's POST address (e.g. /vehicles/1/odometer) as the page URL. The next
 * form's Referer is then that POST-only address, and "back" ends in a
 * 405 Method Not Allowed.
 */
class UseFormReturnUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $back = $request->input('_back');

        // Only same-site paths like "/vehicles/3?tab=fuel"; never "//host" or "http://…".
        if (! $request->isMethodSafe() && is_string($back) && preg_match('#^/(?!/)[^\s\\\\]*$#', $back)) {
            $request->headers->set('referer', url($back));
        }

        return $next($request);
    }
}
