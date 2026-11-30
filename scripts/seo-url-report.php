<?php
/**
 * Build the URL-level report requested by the SEO brief.
 * Run: php scripts/seo-url-report.php
 * Output: SEO_URL_REPORT.csv
 */
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['app.url' => 'https://onlinebanglamedia.com']);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$base = 'https://onlinebanglamedia.com';

function request_page(string $url): array
{
    global $kernel;
    $request = Illuminate\Http\Request::create($url, 'GET');
    $response = $kernel->handle($request);
    $body = (string) $response->getContent();
    $result = [
        'status' => $response->getStatusCode(),
        'location' => (string) ($response->headers->get('Location') ?: ''),
        'body' => $body,
        'robots' => '',
        'canonical' => '',
        'x_robots' => (string) ($response->headers->get('X-Robots-Tag') ?: ''),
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

function absolute(string $base, string $url): string
{
    if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
        return $url;
    }

    return $base . '/' . ltrim($url, '/');
}

function sitemap_locs(string $xml): array
{
    $previous = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $loaded = $document->loadXML($xml, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded || !$document->documentElement) {
        return [];
    }
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $out = [];
    foreach ($xpath->query('//s:loc') as $loc) {
        $out[] = trim($loc->textContent);
    }

    return $out;
}

$urls = [];
$add = function (string $url) use (&$urls): void {
    $urls[$url] = true;
};

$sitemap = request_page($base . '/sitemap.xml');
foreach (sitemap_locs($sitemap['body']) as $child) {
    $childPage = request_page($child);
    foreach (sitemap_locs($childPage['body']) as $loc) {
        $add($loc);
    }
}
foreach (App\Models\Entry::where('status', 'published')->where('type', 'directory')->pluck('slug') as $slug) {
    $add($base . '/profile-' . $slug . '.html');
}
foreach (glob(__DIR__ . '/../resources/views/legacy/*.html') ?: [] as $file) {
    $name = basename($file, '.html');
    if (!str_starts_with($name, 'profile-')) {
        $add($base . '/' . $name . '.html');
    }
}
foreach ([
    '/', '/opportunities/directory', '/opportunities/scholarship', '/opportunities/job', '/opportunities/event', '/opportunities/news',
    '/categories', '/embassies', '/guides', '/bn/guides', '/guides/bangla-newspapers', '/bn/guides/bangla-newspapers',
    '/about', '/bn/about', '/privacy.html', '/bangla.html', '/government.html', '/live-news',
    '/entry/does-not-exist-obm', '/profile-does-not-exist.html', '/english-news-paper/thedailystar.html',
    '/news-media/north-south-university.html', '/regional/dailykaratoa.html', '/jobs/totaljobs.html',
    '/component/k2/itemlist/user/5793/', '/index.php?option=com_k2&view=item&id=1',
    'https://www.onlinebanglamedia.com/guides?x=1',
] as $path) {
    $add(str_starts_with($path, 'http') ? $path : $base . $path);
}

$controls = [
    $base . '/entry/does-not-exist-obm',
    $base . '/profile-does-not-exist.html',
    $base . '/component/k2/itemlist/user/5793/',
    $base . '/index.php?option=com_k2&view=item&id=1',
];
$controls = array_fill_keys($controls, true);
$rows = [];
$summary = [];
foreach (array_keys($urls) as $url) {
    $control = isset($controls[$url]);
    $first = request_page($url);
    $finalUrl = $url;
    $final = $first;
    if (in_array($first['status'], [301, 302, 307, 308], true) && $first['location'] !== '') {
        $finalUrl = absolute($base, $first['location']);
        $final = request_page($finalUrl);
    }
    $error = '';
    if ($first['status'] >= 500) {
        $error = 'server error';
    } elseif ($final['status'] >= 400 && !$control) {
        $error = 'final status ' . $final['status'];
    } elseif ($final['status'] === 200 && $final['canonical'] === '') {
        $error = 'missing canonical';
    } elseif ($final['status'] === 200 && $final['canonical'] !== explode('?', $finalUrl, 2)[0]) {
        $error = 'canonical mismatch: ' . $final['canonical'];
    }
    $summary[$first['status']] = ($summary[$first['status']] ?? 0) + 1;
    $rows[] = [
        'url' => $url,
        'status' => $first['status'],
        'final_url' => $finalUrl,
        'final_status' => $final['status'],
        'robots' => $final['robots'],
        'x_robots_tag' => $final['x_robots'],
        'canonical' => $final['canonical'],
        'error' => $error,
        'note' => $control ? 'intentional 4xx control' : '',
    ];
}

$out = __DIR__ . '/../SEO_URL_REPORT.csv';
$handle = fopen($out, 'wb');
fputcsv($handle, ['url', 'status', 'final_url', 'final_status', 'robots', 'x_robots_tag', 'canonical', 'error', 'note']);
foreach ($rows as $row) {
    fputcsv($handle, $row);
}
fclose($handle);
ksort($summary);
echo 'Wrote ' . count($rows) . ' rows to ' . realpath($out) . PHP_EOL;
echo 'First-status counts: ' . json_encode($summary) . PHP_EOL;
$errors = array_filter($rows, fn ($row) => $row['error'] !== '');
echo 'Rows with errors: ' . count($errors) . PHP_EOL;
foreach ($errors as $row) {
    echo $row['url'] . ' | ' . $row['status'] . ' | ' . $row['error'] . PHP_EOL;
}
exit(count($errors) === 0 ? 0 : 1);
