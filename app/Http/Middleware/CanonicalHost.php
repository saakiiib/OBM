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
        if (!in_array($host, [$canonical, 'www.'.$canonical], true) || (!$request->isMethod('GET') && !$request->isMethod('HEAD'))) return $next($request);
        $path = parse_url($request->getRequestUri(), PHP_URL_PATH) ?: '/';

        // Some Hostinger setups rewrite / to /public/. Never expose that
        // internal directory as a public URL or it reaches Laravel as /public/.
        if ($path === '/public' || str_starts_with($path, '/public/')) {
            $target = '/'.ltrim(substr($path, 7), '/');
            $query = $request->getQueryString();

            return redirect()->away(
                'https://'.$canonical.$target.($query ? '?'.$query : ''),
                301
            );
        }

        if ($host === 'www.' . $canonical) {
            return redirect()->away('https://' . $canonical . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
