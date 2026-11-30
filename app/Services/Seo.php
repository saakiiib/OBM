<?php
namespace App\Services;

use App\Models\Entry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seo
{
    public const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;

    private static ?bool $seoTable = null;

    public static function configuredCorrectly(): bool
    {
        return rtrim((string) config('app.url'), '/') === 'https://onlinebanglamedia.com';
    }

    public static function url(string $path = '/'): string
    {
        $base = (app()->environment('production') || in_array(request()->getHost(), ['onlinebanglamedia.com', 'www.onlinebanglamedia.com'], true))
            ? 'https://onlinebanglamedia.com'
            : rtrim((string) config('app.url'), '/');

        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    public static function settings(string $path): array
    {
        self::$seoTable ??= Schema::hasTable('seo_pages');
        if (!self::$seoTable) {
            return [];
        }

        return (array) (DB::table('seo_pages')->where('path', $path)->first() ?? []);
    }

    public static function lang(): string
    {
        return request()->is('bn/*') ? 'bn' : 'en';
    }

    /**
     * True only when a real query filter is present. Homepage tabs and
     * tracking parameters are not result filters and must not noindex a page.
     */
    public static function filteredQuery(): bool
    {
        foreach (array_keys(request()->query()) as $key) {
            if (in_array($key, ['page', 'media', 'fbclid', 'gclid'], true) || str_starts_with((string) $key, 'utm_')) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * Page metadata plus the structured-data arrays and language alternates.
     * Everything is prepared here so Blade never has to contain "@context".
     */
    public static function meta(string $title, string $description, string $robots): array
    {
        $r = request();
        $path = '/' . ltrim($r->path(), '/');
        $s = self::settings($path);

        $filtered = self::filteredQuery();
        $page = filter_var($r->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $canonical = self::url($path);
        if (!$filtered && $page && $page > 1) {
            $canonical .= '?page=' . $page;
        }

        if ($r->is('admin', 'admin/*')) {
            $robots = 'noindex,nofollow';
        }
        if (!$r->is('admin', 'admin/*') && ($filtered || $page === false || !empty($s['noindex']))) {
            $robots = 'noindex,follow';
        }

        return [
            'title' => ($s['title'] ?? null) ?: $title,
            'description' => ($s['description'] ?? null) ?: ($description ?: 'Explore Bengali resources worldwide on Online Bangla Media.'),
            'robots' => $robots,
            'canonical' => $canonical,
            'lang' => self::lang(),
            'alternates' => self::alternates($path),
            'jsonld' => self::pageSchemas($path),
        ];
    }

    /**
     * Reciprocal hreflang pairs for genuine English/Bengali equivalents only.
     */
    public static function alternates(string $path): array
    {
        $path = '/' . ltrim($path, '/');
        $en = $bn = null;

        if ($path === '/about') {
            $en = '/about';
            $bn = '/bn/about';
        } elseif ($path === '/bn/about') {
            $en = '/about';
            $bn = '/bn/about';
        } elseif ($path === '/guides') {
            $en = '/guides';
            $bn = '/bn/guides';
        } elseif ($path === '/bn/guides') {
            $en = '/guides';
            $bn = '/bn/guides';
        } elseif (preg_match('~^/guides/([a-z0-9-]+)$~', $path, $m)) {
            $en = '/guides/' . $m[1];
            $bn = '/bn/guides/' . $m[1];
        } elseif (preg_match('~^/bn/guides/([a-z0-9-]+)$~', $path, $m)) {
            $en = '/guides/' . $m[1];
            $bn = '/bn/guides/' . $m[1];
        }

        if ($en === null || $bn === null) {
            return [];
        }

        return [
            ['hreflang' => 'en', 'href' => self::url($en)],
            ['hreflang' => 'bn', 'href' => self::url($bn)],
            ['hreflang' => 'x-default', 'href' => self::url($en)],
        ];
    }

    public static function pageSchemas(string $path): array
    {
        if ($path !== '/') {
            return [];
        }

        return [self::websiteSchema(), self::organizationSchema()];
    }

    public static function websiteSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Online Bangla Media',
            'alternateName' => 'OBM',
            'url' => self::url('/'),
        ];
    }

    public static function organizationSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'Online Bangla Media',
            'url' => self::url('/'),
            'logo' => self::url('/assets/logo-header.webp'),
        ];
    }

    public static function breadcrumbSchema(Entry $entry): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => self::url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => config('obm.types')[$entry->type] ?? ucfirst((string) $entry->type), 'item' => self::url('/opportunities/' . $entry->type)],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $entry->title, 'item' => self::url('/entry/' . $entry->slug)],
            ],
        ];
    }

    public static function articleSchema(array $guide, string $lang, string $slug): array
    {
        $path = ($lang === 'bn' ? '/bn' : '') . '/guides/' . $slug;

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $guide['title'],
            'description' => $guide['description'],
            'inLanguage' => $lang === 'bn' ? 'bn-BD' : 'en-GB',
            'author' => ['@type' => 'Organization', 'name' => 'Online Bangla Media', 'url' => self::url('/about')],
            'mainEntityOfPage' => self::url($path),
            'url' => self::url($path),
        ];
    }

    public static function json(array $data): string
    {
        return json_encode($data, self::JSON_FLAGS);
    }

    /**
     * A published entry may be indexed when it has real editorial copy, is not a
     * sample, is not expired and does not point at a placeholder domain.
     * Editorial review (verified_at) is shown to readers but is no longer used as
     * an indexing switch: it was suppressing every genuine directory profile.
     */
    public static function entryIndexable(Entry $entry): bool
    {
        if (($entry->status ?? '') !== 'published' || $entry->type === 'news') {
            return false;
        }
        if (trim((string) $entry->summary) === '' || mb_strlen(trim((string) $entry->summary)) < 20) {
            return false;
        }
        foreach (['expires_at', 'deadline', 'event_start'] as $field) {
            if ($entry->{$field} && $entry->{$field}->isPast()) {
                return false;
            }
        }
        if (PublicationGuard::looksLikeSample((string) $entry->title, (string) $entry->slug)) {
            return false;
        }
        if (trim((string) $entry->url) !== '' && PublicationGuard::invalid((string) $entry->url, (string) $entry->title)) {
            return false;
        }

        return true;
    }

    public static function entryRobots(Entry $entry): string
    {
        $settings = self::settings('/entry/' . $entry->slug);

        return (self::entryIndexable($entry) && empty($settings['noindex'])) ? 'index,follow' : 'noindex,follow';
    }
}
