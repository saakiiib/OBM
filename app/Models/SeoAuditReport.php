<?php namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoAuditReport extends Model
{
    protected $fillable = [
        'run_at', 'run_type', 'published', 'indexable', 'noindex',
        'missing_summaries', 'expired', 'sample_like', 'samples',
        'canonical_base', 'canonical_ok', 'app_url',
    ];

    protected $casts = [
        'run_at' => 'datetime',
        'canonical_ok' => 'boolean',
        'samples' => 'array',
        'published' => 'integer',
        'indexable' => 'integer',
        'noindex' => 'integer',
        'missing_summaries' => 'integer',
        'expired' => 'integer',
        'sample_like' => 'integer',
    ];

    public function healthy(): bool
    {
        return $this->sample_like === 0
            && $this->missing_summaries === 0
            && $this->expired === 0;
    }
}
