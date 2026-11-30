<?php
/**
 * SEO-12 bulk URL verification.
 *
 * Local post-fix run:
 *   php scripts/legacy-url-audit.php
 *
 * With the owner's 117-row export:
 *   php scripts/legacy-url-audit.php --csv=OBM_SEO_URL_Audit.csv
 *
 * Optional:
 *   --live  use real HTTP GET probes instead of the local Laravel kernel
 *   --out=SEO_V14_URL_REPORT.csv
 *   --base=https://onlinebanglamedia.com
 *
 * The script uses GET (not HEAD), follows every redirect hop, and records the
 * final status, canonical and robots directive. Redirects are resolved through
 * the application kernel, so it is a staging/local check, not a live probe.
 */
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['app.url' => 'https://onlinebanglamedia.com']);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$base = 'https://onlinebanglamedia.com';
$out = __DIR__ . '/../SEO_V14_URL_REPORT.csv';

$args = [];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--live') {
        $args['live'] = true;
    } elseif (preg_match('/^--([a-z-]+)=(.*)$/', $arg, $m)) {
        $args[$m[1]] = $m[2];
    }
}
if (isset($args['base'])) {
    $base = rtrim($args['base'], '/');
}
if (isset($args['out'])) {
    $out = $args['out'];
}

function absolute_url(string $base, string $location): string
{
    if (str_starts_with($location, 'http://') || str_starts_with($location, 'https://')) {
        return $location;
    }
    if (str_starts_with($location, '//')) {
        return 'https:' . $location;
    }

    return rtrim($base, '/') . '/' . ltrim($location, '/');
}

function parse_page(array $result, string $body): array
{
    $result['body'] = $body;
    $result['robots'] = '';
    $result['canonical'] = '';
    $result['title'] = '';
    if (preg_match('~<meta\b[^>]*name=["\']robots["\'][^>]*content=["\']([^"\']*)["\']~i', $body, $m)
        || preg_match('~<meta\b[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']robots["\']~i', $body, $m)) {
        $result['robots'] = $m[1];
    }
    if (preg_match('~<link\b[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']*)["\']~i', $body, $m)
        || preg_match('~<link\b[^>]*href=["\']([^"\']*)["\'][^>]*rel=["\']canonical["\']~i', $body, $m)) {
        $result['canonical'] = $m[1];
    }
    if (preg_match('~<title[^>]*>(.*?)</title>~is', $body, $m)) {
        $result['title'] = trim(html_entity_decode(strip_tags($m[1])));
    }

    return $result;
}

function fetch_http(string $url): array
{
    $headers = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_ENCODING => '',
        CURLOPT_USERAGENT => 'OBM-SEO-Audit/1.0 (+https://onlinebanglamedia.com)',
        CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers): int {
            $length = strlen($line);
            $colon = strpos($line, ':');
            if ($colon !== false) {
                $name = strtolower(trim(substr($line, 0, $colon)));
                $headers[$name] = trim(substr($line, $colon + 1));
            }

            return $length;
        },
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    $result = [
        'status' => $status,
        'location' => $headers['location'] ?? '',
        'x_robots' => $headers['x-robots-tag'] ?? '',
        'error' => $status === 0 ? $error : '',
    ];

    return parse_page($result, is_string($body) ? $body : '');
}

function fetch_url(string $url, bool $live = false): array
{
    if ($live) {
        return fetch_http($url);
    }

    global $kernel;
    $request = Illuminate\Http\Request::create($url, 'GET');
    $response = $kernel->handle($request);
    $result = [
        'status' => $response->getStatusCode(),
        'location' => (string) ($response->headers->get('Location') ?: ''),
        'x_robots' => (string) ($response->headers->get('X-Robots-Tag') ?: ''),
        'error' => '',
    ];
    $body = (string) $response->getContent();
    $kernel->terminate($request, $response);

    return parse_page($result, $body);
}

function follow_url(string $url, string $base, int $max = 8, bool $live = false): array
{
    $chain = [];
    $seen = [];
    $current = $url;
    $firstStatus = null;

    for ($hop = 0; $hop <= $max; $hop++) {
        if (isset($seen[$current])) {
            return ['loop' => true, 'chain' => $chain, 'first' => $firstStatus, 'final_url' => $current, 'final' => null];
        }
        $seen[$current] = true;
        $r = fetch_url($current, $live);
        if ($firstStatus === null) {
            $firstStatus = $r['status'];
        }
        $chain[] = $r['status'] . ' ' . $current;
        if (! in_array($r['status'], [301, 302, 303, 307, 308], true) || $r['location'] === '') {
            return ['loop' => false, 'chain' => $chain, 'first' => $firstStatus, 'final_url' => $current, 'final' => $r];
        }
        $current = absolute_url($base, $r['location']);
    }

    return ['loop' => true, 'chain' => $chain, 'first' => $firstStatus, 'final_url' => $current, 'final' => null];
}

$cases = [
    ['url' => $base . '/?id=5891&option=com_k2&task=user&view=itemlist', 'status' => 410, 'action' => '410 retired K2 profile'],
    ['url' => $base . '/?option=com_k2&view=itemlist&task=user&id=9999', 'status' => 410, 'action' => '410 retired K2 profile (reordered / different id)'],
    ['url' => $base . '/index.php?option=com_k2&view=itemlist&task=user&id=5891', 'status' => 410, 'action' => '410 retired K2 profile via /index.php'],
    ['url' => $base . '/?option=com_k2&view=item&id=1', 'status' => 200, 'action' => '200 non-profile K2 query remains untouched'],
    ['url' => $base . '/', 'status' => 200, 'action' => '200 homepage'],
    ['url' => $base . '/?utm_source=test', 'status' => 200, 'action' => '200 homepage with UTM'],
    ['url' => $base . '/?media=bangla', 'status' => 200, 'action' => '200 media tab'],
    ['url' => $base . '/?q=dhaka', 'status' => 200, 'robots_contains' => 'noindex', 'action' => '200 real filter with noindex'],
    ['url' => $base . '/bangla-news-paper/prothom-alo.html', 'status' => 301, 'target' => $base . '/entry/resource-prothom-alo', 'action' => '301 verified newspaper entry'],
    ['url' => $base . '/bangla-news-paper/jugantor.html', 'status' => 301, 'target' => $base . '/entry/resource-jugantor', 'action' => '301 verified newspaper entry'],
    ['url' => $base . '/english-news-paper/daily-sun.html', 'status' => 301, 'target' => $base . '/entry/resource-daily-sun', 'action' => '301 verified newspaper entry'],
    ['url' => $base . '/jobs/bdjobs.html', 'status' => 301, 'target' => $base . '/entry/resource-bdjobs', 'action' => '301 verified job entry'],
    ['url' => $base . '/index.html', 'status' => 301, 'target' => $base . '/', 'action' => '301 old front page'],
    ['url' => $base . '/regional/suprobhat.html', 'status' => 410, 'action' => '410 no verified equivalent'],
    ['url' => $base . '/cgi-sys/suspendedpage.cgi', 'status' => 404, 'action' => '404 cPanel artifact'],
    ['url' => $base . '/profile-rajshahi-university.html', 'status' => 301, 'target' => $base . '/entry/rajshahi-university', 'action' => '301 legacy profile'],
    ['url' => $base . '/profile-shahjalal-university.html', 'status' => 301, 'target' => $base . '/entry/shahjalal-university', 'action' => '301 legacy profile'],
    ['url' => $base . '/profile-mygov-bd.html', 'status' => 301, 'target' => $base . '/entry/mygov-bd', 'action' => '301 legacy profile'],
    ['url' => $base . '/profile-buet.html', 'status' => 301, 'target' => $base . '/entry/buet', 'action' => '301 legacy profile'],
    ['url' => $base . '/opportunities/scholarship', 'status' => 200, 'action' => '200 scholarship landing page'],
    ['url' => 'https://www.onlinebanglamedia.com/opportunities/scholarship?utm_source=test', 'status' => 301, 'target' => $base . '/opportunities/scholarship?utm_source=test', 'action' => '301 WWW to apex, path/query preserved'],
    ['url' => $base . '/public/', 'status' => 301, 'target' => $base . '/', 'action' => '301 internal public path removed'],
    ['url' => $base . '/component/k2/itemlist/user/5793/', 'status' => 410, 'action' => '410 obsolete K2 path'],
    ['url' => $base . '/sitemap.xml', 'status' => 200, 'action' => '200 sitemap index'],
];

if (isset($args['csv'])) {
    $csv = $args['csv'];
    if (! is_file($csv)) {
        fwrite(STDERR, 'CSV not found: ' . $csv . PHP_EOL);
        exit(2);
    }
    $handle = fopen($csv, 'rb');
    $head = fgetcsv($handle);
    $norm = array_map(fn ($v) => strtolower(trim((string) $v)), $head ?: []);
    $urlKey = null;
    foreach (['original url', 'url', 'original_url'] as $candidate) {
        $i = array_search($candidate, $norm, true);
        if ($i !== false) {
            $urlKey = $i;
            break;
        }
    }
    if ($urlKey === null) {
        fwrite(STDERR, 'CSV needs an Original URL or url column.' . PHP_EOL);
        exit(2);
    }
    while (($row = fgetcsv($handle)) !== false) {
        $url = trim((string) ($row[$urlKey] ?? ''));
        if ($url === '') {
            continue;
        }
        if (! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
            $url = $base . '/' . ltrim($url, '/');
        }
        $cases[] = ['url' => $url, 'status' => null, 'action' => 'Review supplied historical record'];
    }
    fclose($handle);
}

$live = isset($args['live']);
$seen = [];
$rows = [];
$counts = ['PASS' => 0, 'FAIL' => 0, 'REVIEW' => 0];
$total = 0;

foreach ($cases as $case) {
    if (isset($seen[$case['url']])) {
        continue;
    }
    $seen[$case['url']] = true;
    $total++;
    $run = follow_url($case['url'], $base, 8, $live);
    $final = $run['final'];
    $finalStatus = $final ? $final['status'] : 0;
    $expectedStatus = $case['status'];
    $target = $case['target'] ?? null;

    $pass = false;
    if ($run['loop']) {
        $verdict = 'FAIL';
        $notes = 'redirect loop or more than 8 hops';
    } elseif ($final && ! empty($final['error'])) {
        $verdict = 'FAIL';
        $notes = 'request error/timeout: ' . $final['error'];
    } elseif ($finalStatus >= 500) {
        $verdict = 'FAIL';
        $notes = 'server error';
    } elseif ($expectedStatus === null) {
        $verdict = 'REVIEW';
        $notes = 'not classified; owner CSV row has no expected action';
    } elseif ($expectedStatus === 410 || $expectedStatus === 404) {
        $branded = $final && str_contains($final['body'], 'Error ' . $expectedStatus);
        $pass = $run['first'] === $expectedStatus && $finalStatus === $expectedStatus && $branded;
        $verdict = $pass ? 'PASS' : 'FAIL';
        $notes = $pass ? 'intentional retired URL; branded ' . $expectedStatus . ' page' : 'expected ' . $expectedStatus . ' with branded page, got ' . $run['first'] . ($branded ? '' : ' (template marker missing)');
    } elseif ($expectedStatus === 301) {
        // A direct 301 -> 200 is two chain entries. More means an avoidable hop.
        $pass = $run['first'] === 301 && $finalStatus === 200 && $target !== null && $run['final_url'] === $target && count($run['chain']) === 2;
        $verdict = $pass ? 'PASS' : 'FAIL';
        $notes = $pass ? 'direct 301 -> 200' : 'expected one 301 to ' . ($target ?: 'a verified target') . ', got ' . $run['first'] . ' -> ' . $run['final_url'] . ' (' . count($run['chain']) . ' hops)';
    } elseif ($expectedStatus === 200) {
        $pass = $run['first'] === 200 && $finalStatus === 200;
        if ($pass && isset($case['robots_contains'])) {
            $pass = str_contains(strtolower($final['robots'] . ' ' . $final['x_robots']), strtolower($case['robots_contains']));
        }
        // Query-string variants intentionally canonicalise to their clean page;
        // only demand a self-canonical when the original URL has no query.
        if ($pass && $target === null && $final['canonical'] !== '' && parse_url($case['url'], PHP_URL_QUERY) === null) {
            $pass = rtrim($final['canonical'], '/') === rtrim($run['final_url'], '/');
        }
        $verdict = $pass ? 'PASS' : 'FAIL';
        $notes = $pass ? ($case['robots_contains'] ?? false ? 'noindex retained for a real filter' : '200 and self-canonical') : 'unexpected status/canonical/robots';
    } else {
        $verdict = 'REVIEW';
        $notes = 'unsupported expected status';
    }

    $counts[$verdict]++;
    $rows[] = [
        'original' => $case['url'],
        'initial' => $run['first'] ?? 0,
        'chain' => implode(' -> ', $run['chain']),
        'final_url' => $run['final_url'],
        'final_status' => $finalStatus,
        'action' => $case['action'],
        'verdict' => $verdict,
        'notes' => trim(($live ? 'live probe' : 'local post-fix') . '; ' . $notes . ($final && $final['canonical'] !== '' ? '; canonical=' . $final['canonical'] : '') . ($final && $final['robots'] !== '' ? '; robots=' . $final['robots'] : '')),
    ];
    usleep($live ? 300000 : 150000);
}

$handle = fopen($out, 'wb');
fputcsv($handle, ['Original URL', 'Initial HTTP status', 'Redirect chain', 'Final URL', 'Final HTTP status', 'Expected action', 'Pass / fail', 'Notes']);
foreach ($rows as $row) {
    fputcsv($handle, array_values($row));
}
fclose($handle);

echo 'Wrote ' . $total . ' ' . ($live ? 'live' : 'local') . ' rows to ' . realpath($out) . PHP_EOL;
echo 'PASS ' . $counts['PASS'] . ' | FAIL ' . $counts['FAIL'] . ' | REVIEW ' . $counts['REVIEW'] . PHP_EOL;
exit($counts['FAIL'] === 0 ? 0 : 1);
