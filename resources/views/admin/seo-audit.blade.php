@extends('admin.layout')
@section('title','SEO audit reports | OBM')
@section('body')
<div class="heading">
    <div>
        <p class="eyebrow">SEO OPERATIONS</p>
        <h1>SEO audit reports</h1>
        <p>Weekly content audit results are saved here, so you do not need to open the server log. The audit checks published entries for placeholder or invalid source URLs, missing summaries, expired dates and indexing eligibility.</p>
    </div>
    <form method="post" action="/admin/seo-audit/run">@csrf
        <button>Run audit now</button>
    </form>
</div>

<p>The scheduled audit is configured for every Monday at 08:00 Bangladesh time. Hostinger runs <code>php artisan schedule:run</code> every minute and Laravel decides when the weekly task is due.</p>

@if($latest)
    <section class="panel">
        <div class="heading">
            <div>
                <h2 style="margin:0">Latest report</h2>
                <p class="small">{{ $latest->run_at?->timezone('Asia/Dhaka')->format('d M Y, H:i') }} Bangladesh time · {{ $latest->run_type === 'manual' ? 'Manual run' : 'Cron / CLI run' }}</p>
            </div>
            <div>
                @if($latest->healthy())
                    <span class="state published">Healthy</span>
                @else
                    <span class="state rejected">Needs attention</span>
                @endif
                @if(!$latest->canonical_ok)
                    <span class="state pending">Canonical warning</span>
                @endif
            </div>
        </div>

        <div class="metrics">
            <section class="metric"><span>Published entries</span><strong>{{ number_format($latest->published) }}</strong></section>
            <section class="metric"><span>Indexable entries</span><strong>{{ number_format($latest->indexable) }}</strong></section>
            <section class="metric"><span>Published but noindex</span><strong>{{ number_format($latest->noindex) }}</strong></section>
            <section class="metric"><span>Missing summaries</span><strong>{{ number_format($latest->missing_summaries) }}</strong></section>
            <section class="metric"><span>Expired still published</span><strong>{{ number_format($latest->expired) }}</strong></section>
            <section class="metric"><span>Invalid / placeholder sources</span><strong>{{ number_format($latest->sample_like) }}</strong></section>
        </div>

        <p class="small">“Published but noindex” can include intentional news/thin entries. A report is marked healthy when there are no invalid-source, missing-summary or expired published records.</p>

        @if(!$latest->canonical_ok)
            <div class="errors" role="alert">
                <p>The audit used <code>{{ $latest->canonical_base }}</code> while <code>APP_URL</code> was <code>{{ $latest->app_url ?: 'not set' }}</code>.</p>
                <p>Set <code>APP_URL=https://onlinebanglamedia.com</code> in the production <code>.env</code>, then run <code>php artisan config:cache</code>. SEO URLs are forced to the production host, but the mismatch should be corrected.</p>
            </div>
        @endif

        @if(!empty($latest->samples))
            <h2>Invalid or placeholder sources in this run</h2>
            <div class="panel tablewrap">
                <table>
                    <thead><tr><th>Type</th><th>Slug</th><th>Title</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach($latest->samples as $sample)
                        <tr>
                            <td>{{ $sample['type'] ?? '' }}</td>
                            <td>{{ $sample['slug'] ?? '' }}</td>
                            <td>{{ $sample['title'] ?? '' }}</td>
                            <td><a href="/admin/entries/{{ $sample['id'] ?? '' }}">Review / edit</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@else
    <div class="panel">
        <p>No SEO audit report has been saved yet. Run the audit now, or wait for the weekly scheduled run.</p>
    </div>
@endif

<h2>Report history</h2>
<div class="panel tablewrap">
    <table>
        <thead>
            <tr><th>Run</th><th>Trigger</th><th>Published</th><th>Indexable</th><th>Noindex</th><th>Missing</th><th>Expired</th><th>Samples</th><th>Canonical base</th><th>Status</th></tr>
        </thead>
        <tbody>
        @forelse($reports as $report)
            <tr>
                <td>{{ $report->run_at?->timezone('Asia/Dhaka')->format('d M Y, H:i') }}</td>
                <td>{{ $report->run_type === 'manual' ? 'Manual' : 'Cron / CLI' }}</td>
                <td>{{ number_format($report->published) }}</td>
                <td>{{ number_format($report->indexable) }}</td>
                <td>{{ number_format($report->noindex) }}</td>
                <td>{{ number_format($report->missing_summaries) }}</td>
                <td>{{ number_format($report->expired) }}</td>
                <td>{{ number_format($report->sample_like) }}</td>
                <td><code>{{ $report->canonical_base }}</code></td>
                <td>
                    @if($report->healthy())
                        <span class="state published">Healthy</span>
                    @else
                        <span class="state rejected">Needs attention</span>
                    @endif
                    @if(!$report->canonical_ok)
                        <span class="state pending">Canonical</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="10">No audit reports yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $reports->links('admin.pagination') }}
@endsection
