<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CanonicalHost
{
    /**
     * Collapse the www host onto the apex domain with a single 301.
     * HTTPS is already enforced by the Hostinger CDN; adding a second
     * proxy-dependent scheme redirect here risks a redirect loop.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = 'onlinebanglamedia.com';
        $host = strtolower($request->getHost());

        if ($host === 'www.' . $canonical) {
            return redirect()->away('https://' . $canonical . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
