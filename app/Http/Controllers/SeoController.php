<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeoController
{
    public function index()
    {
        return view('admin.seo', [
            'pages' => DB::table('seo_pages')->orderBy('path')->paginate(30),
            'quality' => [
                'Published entries' => PortalController::active()->count(),
                'Published entries missing summaries' => PortalController::active()->where(fn ($q) => $q->whereNull('summary')->orWhereRaw("TRIM(summary) = ''"))->count(),
                'Manual noindex overrides' => DB::table('seo_pages')->where('noindex', true)->count(),
                'Published directory entries awaiting verification' => PortalController::active()->where('type', 'directory')->whereNull('verified_at')->count(),
            ],
        ]);
    }

    public function save(Request $r)
    {
        $d = $r->validate([
            'path' => ['required', 'string', 'max:190', 'regex:~^/(?:[a-z0-9-]+/)*[a-z0-9-]*$~D'],
            'title' => 'nullable|string|max:180',
            'description' => 'nullable|string|max:320',
            'noindex' => 'nullable|boolean',
        ]);
        abort_if(preg_match('~^/admin(?:/|$)~', $d['path']), 422);
        DB::table('seo_pages')->updateOrInsert(['path' => $d['path']], [
            'title' => $d['title'] ?? null,
            'description' => $d['description'] ?? null,
            'noindex' => $r->boolean('noindex'),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'SEO settings saved.');
    }

    public function remove(int $id)
    {
        DB::table('seo_pages')->where('id', $id)->delete();

        return back()->with('success', 'Default SEO restored.');
    }

    public function sitemap(string $section = 'index')
    {
        $sections = ['pages', 'categories', 'directory', 'jobs', 'scholarships', 'events'];
        abort_unless($section === 'index' || in_array($section, $sections, true), 404);

        $escape = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';

        if ($section === 'index') {
            $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            foreach ($sections as $s) {
                // Never advertise an empty child sitemap.
                if ($this->urlsFor($s) === []) {
                    continue;
                }
                $xml .= '<sitemap><loc>' . $escape(Seo::url('/sitemap-' . $s . '.xml')) . '</loc></sitemap>';
            }

            return response($xml . '</sitemapindex>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        }

        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($this->urlsFor($section) as $row) {
            $xml .= '<url><loc>' . $escape(Seo::url($row['path'])) . '</loc>'
                . ($row['lastmod'] ? '<lastmod>' . $escape($row['lastmod']->toAtomString()) . '</lastmod>' : '')
                . '</url>';
        }

        return response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Canonical, indexable URLs for one sitemap section. This is the single
     * source of truth used by both the sitemap index and each child sitemap.
     */
    private function urlsFor(string $section): array
    {
        $blocked = DB::table('seo_pages')->where('noindex', true)->pluck('path')->flip()->all();
        $urls = [];
        $add = function (string $path, $date = null) use (&$urls, $blocked) {
            if (!isset($urls[$path]) && !isset($blocked[$path])) {
                $urls[$path] = $date;
            }
        };

        $active = PortalController::active();

        if ($section === 'pages') {
            foreach (['/', '/categories', '/districts', '/probashi', '/embassies', '/emergency.html', '/privacy.html', '/bangla.html', ...GuideController::paths()] as $p) {
                $add($p);
            }
            if (NewsController::query()->exists() || $this->hasFallback('news')) {
                $add('/opportunities/news');
            }
            if (NewsController::query()->exists()) {
                $add('/live-news');
            }
            foreach (RegionalController::districts() as $slug => $d) {
                if ((clone $active)->where('type', 'directory')->whereIn('country', ['Bangladesh', 'BD'])->whereIn('city', RegionalController::districtAliases($slug, $d))->exists()) {
                    $add('/districts/' . $slug);
                }
            }
            foreach (RegionalController::countries() as $slug => $c) {
                if ((clone $active)->where('type', 'directory')->whereIn('country', $c)->exists()) {
                    $add('/probashi/' . $slug);
                }
            }
            if (\App\Services\MediaDirectory::eligible()) { $add('/media'); }
            foreach (\App\Services\MediaDirectory::groups() as $group) { if (\App\Services\MediaDirectory::eligible($group)) { $add('/media/'.$group->slug); } }
        } elseif ($section === 'categories') {
            foreach (Category::where('enabled', true)->get() as $c) {
                if ((clone $active)->where('type', 'directory')->where('category', $c->name)->exists()) {
                    $add('/categories/' . $c->slug);
                }
            }
        } else {
            $type = ['directory' => 'directory', 'jobs' => 'job', 'scholarships' => 'scholarship', 'events' => 'event'][$section];
            $q = (clone $active)->where('type', $type);

            // Keep useful hubs even before their first live listing exists.
            if ($type === 'directory' ? $q->exists() : ($q->exists() || $this->hasFallback($type))) {
                $add('/opportunities/' . $type);
            }

            $q->whereNotNull('summary')->whereRaw("TRIM(summary) <> ''");
            foreach ($q->orderBy('id')->cursor() as $e) {
                if (Seo::entryIndexable($e)) {
                    $add('/entry/' . $e->slug, $e->updated_at);
                }
            }
        }

        return array_map(fn ($path, $date) => ['path' => $path, 'lastmod' => $date], array_keys($urls), array_values($urls));
    }

    private function hasFallback(string $type): bool
    {
        $slug = ['news' => 'news-media', 'job' => 'jobs', 'scholarship' => 'scholarship-providers', 'event' => 'community-resources'][$type] ?? null;
        if ($slug === null) {
            return false;
        }
        $name = Category::where('slug', $slug)->where('enabled', true)->value('name');

        return $name !== null && PortalController::active()->where('type', 'directory')->where('category', $name)->exists();
    }
}
