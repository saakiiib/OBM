<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Retire the old Joomla/K2 user-profile listing URLs.
 *
 * These URLs used the homepage path with query parameters, so they used to
 * render a 200 homepage and be indexed as duplicates. The parameters are
 * parsed by Laravel, which makes the match independent of their order.
 */
class RetireJoomlaProfiles
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = parse_url($request->getRequestUri(), PHP_URL_PATH) ?: '/';
        $path = '/' . trim($path, '/');

        // Only the homepage and the old front controller carried these queries.
        if (! in_array($path, ['/', '/index.php'], true)) {
            return $next($request);
        }

        $query = fn (string $key): string => is_string($request->query($key))
            ? strtolower(trim($request->query($key)))
            : '';

        if ($query('option') !== 'com_k2' || $query('view') !== 'itemlist' || $query('task') !== 'user') {
            return $next($request);
        }

        // A verified old-profile mapping may be added here as id => /new/path.
        $id = $request->query('id');
        $map = config('seo.legacy_profile_redirects', []);
        $target = is_string($id) && is_array($map) ? ($map[$id] ?? null) : null;

        if (is_string($target) && str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
            return redirect($target, 301);
        }

        abort(410);
    }
}
