@php($kind=in_array($menu->destination,['/categories/jobs','/opportunities/job'],true)?'job':(in_array($menu->destination,['/categories/scholarship-providers','/opportunities/scholarship','/scholarship-sources'],true)?'scholarship':null))
@if($kind)
<details class="obm17-nav-group"><summary>{{ $menu->label }} ⌄</summary><div class="obm47-dropdown">
<a href="{{ $menu->destination }}">{{ $menu->label }} overview →</a>
<a href="/opportunities/{{ $kind }}">{{ $kind==='job'?'Latest vacancies':'Latest scholarships' }}</a>
@if(in_array($kind==='job'?'jobs':'scholarship-providers',$enabledSlugs,true))
<a href="/categories/{{ $kind==='job'?'jobs':'scholarship-providers' }}">{{ $kind==='job'?'Recruitment websites':'Official funding providers' }}</a>
@endif
@foreach(['bangladesh','uk','europe','middle-east'] as $region)
<a href="/opportunities/{{ $kind }}?region={{ $region }}">{{ \App\Services\OpportunityRegions::LABELS[$region] }} {{ $kind==='job'?'jobs':'scholarships' }}</a>
@endforeach
<a href="/submit?type={{ $kind }}">{{ $kind==='job'?'Submit a vacancy':'Suggest a scholarship' }}</a>
</div></details>
@else
<a href="{{ $menu->destination }}" @if(request()->getPathInfo() === $menu->destination) aria-current="page" @endif>{{ $menu->label }}</a>
@endif
