@if(in_array($type,['job','scholarship'],true) || in_array($category?->slug,['jobs','scholarship-providers'],true))
@php($isJob=$type==='job'||$category?->slug==='jobs')
<nav class="obm17-opportunity-links" aria-label="Opportunity resources">
<a href="/opportunities/{{ $isJob?'job':'scholarship' }}">{{ $isJob?'Current vacancies':'Current scholarships' }} →</a>
@if(\App\Models\Category::where('slug',$isJob?'jobs':'scholarship-providers')->where('enabled',true)->exists())
<a href="/categories/{{ $isJob?'jobs':'scholarship-providers' }}">{{ $isJob?'Recruitment websites':'Official funding providers' }} →</a>
@endif
<a href="/submit?type={{ $isJob?'job':'scholarship' }}">Suggest an opportunity →</a>
</nav>
@endif
