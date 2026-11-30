<?php
/**
 * SEO regression checks for the Laravel backend.
 * Run on staging/local: php tests/seo-regression.php
 * Exits non-zero when a check fails.
 */
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['app.url' => 'https://onlinebanglamedia.com']);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$failures = 0;
$checks = 0;

function check(bool $ok, string $label, string $detail = ''): void
{
    global $failures, $checks;
    $checks++;
    if (!$ok) {
        $failures++;
        fwrite(STDERR, "FAIL {$label}" . ($detail ? " :: {$detail}" : '') . PHP_EOL);
    }
}

function fetch(string $url): array
{
    global $kernel;
    $request = Illuminate\Http\Request::create($url, 'GET');
    $response = $kernel->handle($request);
    $body = (string) $response->getContent();
    $result = [
        'status' => $response->getStatusCode(),
        'location' => $response->headers->get('Location') ?: '',
        'body' => $body,
        'robots' => '',
        'canonical' => '',
        'x_robots' => (string) ($response->headers->get('X-Robots-Tag') ?: ''),
        'content_type' => (string) ($response->headers->get('Content-Type') ?: ''),
    ];
    if (preg_match('~<meta\b[^>]*name=["\']robots["\'][^>]*content=["\']([^"\']*)["\']~i', $body, $m)
        || preg_match('~<meta\b[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']robots["\']~i', $body, $m)) {
        $result['robots'] = $m[1];
    }
    if (preg_match('~<link\b[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']*)["\']~i', $body, $m)
        || preg_match('~<link\b[^>]*href=["\']([^"\']*)["\'][^>]*rel=["\']canonical["\']~i', $body, $m)) {
        $result['canonical'] = $m[1];
    }
    $kernel->terminate($request, $response);

    return $result;
}

function indexable(array $r, string $url): bool
{
    return $r['status'] === 200
        && !str_contains(strtolower($r['robots']), 'noindex')
        && !str_contains(strtolower($r['x_robots']), 'noindex')
        && $r['canonical'] === $url;
}

function jsonld(string $html): array
{
    preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);
    $out = [];
    foreach ($m[1] as $raw) {
        $data = json_decode($raw, true);
        $out[] = [
            'raw' => $raw,
            'data' => $data,
            'valid' => json_last_error() === JSON_ERROR_NONE,
        ];
    }

    return $out;
}

function parse_sitemap(string $xml): array
{
    $out = ['valid' => false, 'root' => '', 'urls' => [], 'lastmods' => []];
    $previous = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $loaded = $document->loadXML($xml, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded || !$document->documentElement) {
        return $out;
    }

    $out['valid'] = true;
    $out['root'] = $document->documentElement->localName;
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    if ($out['root'] === 'sitemapindex') {
        foreach ($xpath->query('//s:sitemap/s:loc') as $loc) {
            $out['urls'][] = trim($loc->textContent);
        }
    } elseif ($out['root'] === 'urlset') {
        foreach ($xpath->query('//s:url') as $urlNode) {
            $loc = $xpath->query('./s:loc', $urlNode)->item(0);
            if (!$loc) {
                continue;
            }
            $value = trim($loc->textContent);
            $out['urls'][] = $value;
            $lastmod = $xpath->query('./s:lastmod', $urlNode)->item(0);
            if ($lastmod) {
                $out['lastmods'][$value] = trim($lastmod->textContent);
            }
        }
    } else {
        $out['valid'] = false;
    }

    return $out;
}

function valid_lastmod(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $value)) {
        return false;
    }
    try {
        return (new DateTimeImmutable($value))->getTimestamp() <= time() + 86400;
    } catch (Throwable $e) {
        return false;
    }
}

function hreflang(string $html): array
{
    preg_match_all('~<link rel="alternate" hreflang="([^"]+)" href="([^"]+)"~i', $html, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $row) {
        $out[$row[1]] = $row[2];
    }

    return $out;
}

function check_hreflang(string $base, string $path): void
{
    $url = $base . $path;
    $r = fetch($url);
    check(indexable($r, $url), 'hreflang page indexable ' . $path, "status={$r['status']} robots={$r['robots']} canonical={$r['canonical']}");
    $map = hreflang($r['body']);
    check(count($map) === 3 && isset($map['en'], $map['bn'], $map['x-default']), 'hreflang set ' . $path, implode(',', array_keys($map)));
    foreach ($map as $lang => $href) {
        $alternate = fetch($href);
        check(indexable($alternate, $href), 'alternate ' . $lang . ' indexable ' . $path, "status={$alternate['status']} canonical={$alternate['canonical']}");
        $reciprocal = hreflang($alternate['body']);
        check(isset($reciprocal[$lang]) && $reciprocal[$lang] === $href, 'reciprocal hreflang ' . $lang . ' ' . $path, $href);
    }
    $expected = str_starts_with($path, '/bn/') ? 'bn' : 'en';
    preg_match('~<html[^>]*\blang=["\']([^"\']+)["\']~i', $r['body'], $m);
    check(($m[1] ?? '') === $expected, 'html lang ' . $path, $m[1] ?? 'missing');
}

$base = 'https://onlinebanglamedia.com';
$home = fetch($base . '/');
check($home['status'] === 200, 'home status');
check($home['canonical'] === $base . '/', 'home canonical', $home['canonical']);
check(!str_contains($home['robots'], 'noindex'), 'home indexable', $home['robots']);
check($home['x_robots'] === '', 'no X-Robots-Tag on home', $home['x_robots']);
$utm = fetch($base . '/?utm_source=newsletter&utm_medium=email');
check(!str_contains($utm['robots'], 'noindex') && $utm['canonical'] === $base . '/', 'tracking parameters stay indexable', $utm['robots']);
$filtered = fetch($base . '/?q=dhaka');
check(str_contains($filtered['robots'], 'noindex'), 'real query filter noindex', $filtered['robots']);

// SEO-11: old K2 user profiles must be a genuine 410, not a 200 homepage.
foreach ([
    '/?id=5891&option=com_k2&task=user&view=itemlist',
    '/?option=com_k2&view=itemlist&task=user&id=9999',
    '/index.php?option=com_k2&view=itemlist&task=user&id=5891',
] as $k2Path) {
    $k2 = fetch($base . $k2Path);
    check($k2['status'] === 410, 'retired K2 profile 410 ' . $k2Path, (string) $k2['status']);
    check(str_contains($k2['body'], 'permanently removed'), 'retired K2 profile template ' . $k2Path);
}
$k2Item = fetch($base . '/?option=com_k2&view=item&id=1');
check($k2Item['status'] !== 410, 'non-profile K2 query is not blanket-blocked', (string) $k2Item['status']);
config(['seo.legacy_profile_redirects' => ['5891' => '/entry/buet']]);
$mappedK2 = fetch($base . '/?id=5891&option=com_k2&task=user&view=itemlist');
check($mappedK2['status'] === 301 && str_ends_with($mappedK2['location'], '/entry/buet'), 'verified K2 profile mapping 301', $mappedK2['location']);
config(['seo.legacy_profile_redirects' => []]);

$schemas = jsonld($home['body']);
check(count($schemas) >= 2, 'home has WebSite + Organization JSON-LD', (string) count($schemas));
$schemaTypes = [];
foreach ($schemas as $schema) {
    check($schema['valid'] && is_array($schema['data']), 'home JSON-LD parses');
    check(($schema['data']['@context'] ?? null) === 'https://schema.org', 'home JSON-LD @context');
    $schemaTypes[] = $schema['data']['@type'] ?? '';
}
check(in_array('WebSite', $schemaTypes, true) && in_array('Organization', $schemaTypes, true), 'home schema types', implode(',', $schemaTypes));
check(count($schemaTypes) === 2 && count($schemaTypes) === count(array_unique($schemaTypes)), 'home has exactly two unique schema blocks', implode(',', $schemaTypes));
check(!str_contains($home['body'], '<?php'), 'home HTML has no compiled PHP');

foreach (['scholarship', 'job', 'event'] as $type) {
    $url = $base . '/opportunities/' . $type;
    $r = fetch($url);
    check(indexable($r, $url), 'hub indexable ' . $type, "status={$r['status']} robots={$r['robots']} canonical={$r['canonical']}");
    check(str_contains($r['body'], 'Official '), 'hub has fallback resources ' . $type);
}

$beyond = fetch($base . '/opportunities/directory?page=9999');
check($beyond['status'] === 404, 'out-of-range pagination returns 404', (string) $beyond['status']);

$entryUrl = $base . '/entry/north-south-university';
$entry = fetch($entryUrl);
check(indexable($entry, $entryUrl), 'directory entry indexable', "status={$entry['status']} robots={$entry['robots']} canonical={$entry['canonical']}");
$entrySchemas = jsonld($entry['body']);
check(count($entrySchemas) >= 1 && $entrySchemas[0]['valid'] && ($entrySchemas[0]['data']['@type'] ?? '') === 'BreadcrumbList', 'entry breadcrumb JSON-LD');
check(!str_contains($entry['body'], '<?php'), 'entry HTML has no compiled PHP');

foreach (['/guides', '/guides/bangla-newspapers', '/bn/guides/bangla-newspapers', '/about', '/bn/about'] as $path) {
    check_hreflang($base, $path);
}

$missing = fetch($base . '/entry/this-page-does-not-exist-obm');
check($missing['status'] === 404, 'missing entry 404', (string) $missing['status']);
check(str_contains($missing['body'], 'could not find'), 'custom 404 body');

$gone = fetch($base . '/profile-this-page-does-not-exist.html');
check($gone['status'] === 410, 'obsolete profile 410', (string) $gone['status']);
check(str_contains($gone['body'], 'permanently removed'), 'custom 410 body');

$profileSlugs = App\Models\Entry::where('status', 'published')->where('type', 'directory')->pluck('slug');
check($profileSlugs->count() > 0, 'profile slugs available');
foreach ($profileSlugs as $slug) {
    $legacy = fetch($base . '/profile-' . $slug . '.html');
    check($legacy['status'] === 301 && str_ends_with($legacy['location'], '/entry/' . $slug), 'profile 301 to entry ' . $slug, $legacy['location']);
}
// SEO-13: the four profiles named in the noindex report must now resolve to
// indexable entries with their own canonical, not to a noindex legacy screen.
foreach (['rajshahi-university', 'shahjalal-university', 'mygov-bd', 'buet'] as $slug) {
    $legacy = fetch($base . '/profile-' . $slug . '.html');
    $target = $base . '/entry/' . $slug;
    check($legacy['status'] === 301 && $legacy['location'] === $target, 'legacy profile 301 ' . $slug, $legacy['location']);
    $final = fetch($target);
    check(indexable($final, $target), 'legacy profile destination indexable ' . $slug, "status={$final['status']} robots={$final['robots']} canonical={$final['canonical']}");
}

$listing = fetch($base . '/listing.html?id=north-south-university');
check($listing['status'] === 301 && str_ends_with($listing['location'], '/entry/north-south-university'), 'legacy listing 301 to existing entry', $listing['location']);
$listingBad = fetch($base . '/listing.html?id=not-a-real-entry');
check($listingBad['status'] === 301 && str_ends_with($listingBad['location'], '/opportunities/directory'), 'legacy listing falls back to directory', $listingBad['location']);

$auditRedirect = fetch($base . '/english-news-paper/thedailystar.html');
check($auditRedirect['status'] === 301 && str_ends_with($auditRedirect['location'], '/entry/resource-the-daily-star'), 'audit redirect thedailystar', $auditRedirect['location']);
$legacyEntry = fetch($base . '/news-media/north-south-university.html');
check($legacyEntry['status'] === 301 && str_ends_with($legacyEntry['location'], '/entry/north-south-university'), 'multi-level legacy entry redirect', $legacyEntry['location']);
foreach (['/regional/dailykaratoa.html' => '/categories/news-media', '/jobs/totaljobs.html' => '/opportunities/job'] as $path => $target) {
    $old = fetch($base . $path);
    check($old['status'] === 301 && str_ends_with($old['location'], $target), 'old section 301 ' . $path, $old['location']);
    $final = fetch($base . $target);
    check(indexable($final, $base . $target), 'old section destination indexable ' . $target, "status={$final['status']} canonical={$final['canonical']}");
}
// SEO-12: verified historical newspaper/job URLs from the legacy inventory.
foreach ([
    '/bangla-news-paper/prothom-alo.html' => '/entry/resource-prothom-alo',
    '/bangla-news-paper/jugantor.html' => '/entry/resource-jugantor',
    '/english-news-paper/daily-sun.html' => '/entry/resource-daily-sun',
    '/jobs/bdjobs.html' => '/entry/resource-bdjobs',
] as $path => $target) {
    $old = fetch($base . $path);
    check($old['status'] === 301 && in_array($old['location'], [$target, $base . $target], true), 'historical URL 301 ' . $path, $old['location']);
    $final = fetch($base . $target);
    check(indexable($final, $base . $target), 'historical destination indexable ' . $target, "status={$final['status']} canonical={$final['canonical']}");
}
foreach (['/regional/suprobhat.html', '/cgi-sys/suspendedpage.cgi'] as $path) {
    $retired = fetch($base . $path);
    check(in_array($retired['status'], [404, 410], true), 'unmapped historical URL is 404/410 ' . $path, (string) $retired['status']);
}
foreach (['/component/k2/itemlist/user/5793/', '/index.php?option=com_k2&view=item&id=1'] as $path) {
    $obsolete = fetch($base . $path);
    check($obsolete['status'] === 410, 'obsolete Joomla/K2 path 410 ' . $path, (string) $obsolete['status']);
}

$www = fetch('https://www.onlinebanglamedia.com/guides?x=1');
check($www['status'] === 301 && $www['location'] === $base . '/guides?x=1', 'www 301 to apex with query', $www['location']);
$wwwScholarship = fetch('https://www.onlinebanglamedia.com/opportunities/scholarship?utm_source=test');
check($wwwScholarship['status'] === 301 && $wwwScholarship['location'] === $base . '/opportunities/scholarship?utm_source=test', 'www scholarship 301 preserves path/query', $wwwScholarship['location']);

$publicRoot = fetch($base . '/public/');
check($publicRoot['status'] === 301 && $publicRoot['location'] === $base . '/', 'public directory URL 301 to root', $publicRoot['location']);
$publicPath = fetch($base . '/public/guides?x=1');
check($publicPath['status'] === 301 && $publicPath['location'] === $base . '/guides?x=1', 'public directory URL keeps path and query', $publicPath['location']);
$wwwPublic = fetch('https://www.onlinebanglamedia.com/public/');
check($wwwPublic['status'] === 301 && $wwwPublic['location'] === $base . '/', 'www public URL 301 to apex root', $wwwPublic['location']);

$robots = fetch($base . '/robots.txt');
check($robots['status'] === 200 && str_contains($robots['body'], 'Sitemap: ' . $base . '/sitemap.xml') && str_contains($robots['body'], 'Disallow: /admin'), 'robots.txt');
check(!preg_match('/^Disallow:\s*\/\s*$/m', $robots['body']), 'robots.txt does not block the whole site');

$manifestFile = __DIR__ . '/../public/site.webmanifest';
$manifestData = is_file($manifestFile) ? json_decode((string) file_get_contents($manifestFile), true) : null;
check(is_array($manifestData) && count($manifestData['icons'] ?? []) === 2, 'web app manifest file and icons');

$sitemap = fetch($base . '/sitemap.xml');
check($sitemap['status'] === 200 && str_contains($sitemap['content_type'], 'xml'), 'sitemap index status/type', $sitemap['content_type']);
$index = parse_sitemap($sitemap['body']);
check($index['valid'] && $index['root'] === 'sitemapindex', 'sitemap index parses as XML', $index['root']);
$children = $index['urls'];
sort($children);
$expectedChildren = [];
foreach (['pages', 'categories', 'directory', 'jobs', 'scholarships', 'events'] as $section) {
    $expectedChildren[] = $base . '/sitemap-' . $section . '.xml';
}
sort($expectedChildren);
check($children === $expectedChildren, 'sitemap index has exactly the six expected children', implode(',', $children));

$allLocs = [];
$lastmods = [];
foreach ($children as $child) {
    $r = fetch($child);
    $parsed = parse_sitemap($r['body']);
    check($r['status'] === 200 && str_contains($r['content_type'], 'xml') && $parsed['valid'] && $parsed['root'] === 'urlset', 'child sitemap valid XML ' . $child, "status={$r['status']} root={$parsed['root']}");
    check(count($parsed['urls']) > 0, 'child sitemap non-empty ' . $child, 'urls=' . count($parsed['urls']));
    check(count($parsed['urls']) === count(array_unique($parsed['urls'])), 'child sitemap has no duplicate URLs ' . $child);
    foreach ($parsed['urls'] as $loc) {
        check(str_starts_with($loc, $base . '/') && !str_contains($loc, '?'), 'sitemap URL is clean canonical form', $loc);
        $allLocs[] = $loc;
    }
    $lastmods += $parsed['lastmods'];
}
check(count($allLocs) === count(array_unique($allLocs)), 'no duplicate URLs across sitemap files');
$sitemapUrls = array_fill_keys($allLocs, true);
foreach ($lastmods as $loc => $value) {
    check(valid_lastmod($value), 'lastmod is a valid non-future date ' . $loc, $value);
}

$required = [
    '/opportunities/directory', '/opportunities/scholarship', '/opportunities/job', '/opportunities/event', '/opportunities/news',
    '/categories', '/embassies', '/guides', '/bn/guides', '/guides/bangla-newspapers', '/bn/guides/bangla-newspapers',
    '/about', '/bn/about', '/privacy.html', '/bangla.html', '/entry/north-south-university',
];
foreach ($required as $path) {
    check(isset($sitemapUrls[$base . $path]), 'sitemap includes ' . $path);
}

$samplePath = $base . '/entry/sample-software-engineer-job-phkd0fizjb';
check(!isset($sitemapUrls[$samplePath]), 'sample job absent from sitemap');
$sample = fetch($samplePath);
check($sample['status'] === 404, 'sample job not publicly accessible', (string) $sample['status']);

foreach (array_keys($sitemapUrls) as $url) {
    $r = fetch($url);
    check(indexable($r, $url), 'sitemap URL indexable', "status={$r['status']} robots={$r['robots']} canonical={$r['canonical']} {$url}");
}

$legacyPages = glob(__DIR__ . '/../resources/views/legacy/*.html') ?: [];
check(count($legacyPages) > 0, 'legacy page files available');
foreach ($legacyPages as $file) {
    $name = basename($file, '.html');
    if (str_starts_with($name, 'profile-')) {
        continue;
    }
    $url = $base . '/' . $name . '.html';
    $r = fetch($url);
    if (in_array($name, ['privacy', 'bangla', 'emergency'], true)) {
        check(indexable($r, $url), 'legacy page indexable ' . $url, "status={$r['status']} robots={$r['robots']} canonical={$r['canonical']}");
        continue;
    }
    check(in_array($r['status'], [301, 404, 410], true), 'legacy page resolves ' . $url, (string) $r['status']);
    if ($r['status'] === 301 && $r['location'] !== '') {
        $target = str_starts_with($r['location'], 'http') ? $r['location'] : $base . '/' . ltrim($r['location'], '/');
        $final = fetch($target);
        if (str_ends_with($target, '/submit')) {
            check($final['status'] === 200 && $final['canonical'] === $target, 'legacy submit destination is the noindex form', "target={$target} status={$final['status']} robots={$final['robots']}");
        } else {
            check(indexable($final, $target), 'legacy page destination indexable ' . $url, "target={$target} status={$final['status']} canonical={$final['canonical']}");
        }
    }
}

echo PHP_EOL . ($failures === 0 ? 'PASS' : 'FAIL') . " {$checks} checks, {$failures} failures, " . count($sitemapUrls) . " sitemap URLs checked" . PHP_EOL;
exit($failures === 0 ? 0 : 1);
