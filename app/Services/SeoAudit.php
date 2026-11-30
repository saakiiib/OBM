<?php namespace App\Services;

use App\Models\{Entry, SeoAuditReport};

class SeoAudit
{
    public function run(): array
    {
        $entries = Entry::where('status', 'published')->get();
        $samples = [];
        $indexable = 0;
        $missing = 0;
        $expired = 0;
        $sampleLike = 0;

        foreach ($entries as $entry) {
            if (Seo::entryIndexable($entry)) {
                $indexable++;
            }
            if (trim((string) $entry->summary) === '') {
                $missing++;
            }
            if ($this->isExpired($entry)) {
                $expired++;
            }
            if (PublicationGuard::looksLikeSample((string) $entry->title, (string) $entry->slug)) {
                $sampleLike++;
                $samples[] = [
                    'id' => $entry->id,
                    'type' => $entry->type,
                    'slug' => $entry->slug,
                    'title' => $entry->title,
                ];
            }
        }

        return [
            'published' => $entries->count(),
            'indexable' => $indexable,
            'noindex' => $entries->count() - $indexable,
            'missing_summaries' => $missing,
            'expired' => $expired,
            'sample_like' => $sampleLike,
            'samples' => $samples,
            'canonical_base' => Seo::url('/'),
            'canonical_ok' => Seo::configuredCorrectly(),
            'app_url' => config('app.url'),
        ];
    }

    public function record(string $runType = 'manual'): SeoAuditReport
    {
        return SeoAuditReport::create(array_merge($this->run(), [
            'run_at' => now(),
            'run_type' => $runType,
        ]));
    }

    private function isExpired(Entry $entry): bool
    {
        $now = now();
        return ($entry->expires_at && $entry->expires_at->lte($now))
            || ($entry->deadline && $entry->deadline->lte($now))
            || ($entry->event_start && $entry->event_start->lte($now));
    }
}
