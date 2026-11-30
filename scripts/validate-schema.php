<?php
/**
 * Validate the rendered JSON-LD with Google's schema.org validator.
 * Run: php scripts/validate-schema.php
 * Requires outbound HTTPS access to validator.schema.org.
 */
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['app.url' => 'https://onlinebanglamedia.com']);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$base = 'https://onlinebanglamedia.com';

function render_page($kernel, string $url): string
{
    $request = Illuminate\Http\Request::create($url, 'GET');
    $response = $kernel->handle($request);
    $html = (string) $response->getContent();
    $kernel->terminate($request, $response);

    return $html;
}

function validate_schema(string $html, string $label): bool
{
    $handle = curl_init('https://validator.schema.org/validate');
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['html' => $html]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_USERAGENT => 'OBM-SEO-Validator/1.0',
    ]);
    $raw = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $error = curl_error($handle);
    curl_close($handle);

    if ($raw === false) {
        echo "{$label}: network error ({$error})" . PHP_EOL;

        return false;
    }
    $raw = preg_replace('/^\)\]\}\'\s*/', '', $raw);
    $json = json_decode($raw, true);
    if (!is_array($json)) {
        echo "{$label}: invalid validator response (HTTP {$status}) " . substr($raw, 0, 200) . PHP_EOL;

        return false;
    }

    $types = [];
    foreach (($json['tripleGroups'] ?? []) as $group) {
        foreach (($group['nodes'] ?? []) as $node) {
            foreach (($node['types'] ?? []) as $type) {
                $types[] = $type['value'] ?? '?';
            }
        }
    }
    $errors = (int) ($json['totalNumErrors'] ?? 1);
    $warnings = (int) ($json['totalNumWarnings'] ?? 0);
    echo "{$label}: HTTP {$status}, errors={$errors}, warnings={$warnings}, types=" . implode(',', array_unique($types)) . PHP_EOL;
    foreach (($json['errors'] ?? []) as $item) {
        echo '  ERROR ' . json_encode($item) . PHP_EOL;
    }

    return $errors === 0;
}

$ok = true;
foreach (['/' => 'home', '/entry/north-south-university' => 'entry', '/guides/bangla-newspapers' => 'guide'] as $path => $label) {
    $ok = validate_schema(render_page($kernel, $base . $path), $label) && $ok;
}
exit($ok ? 0 : 1);
