@if($providerResources->isNotEmpty())
<section class="obm45-section"><div class="obm45-heading"><h2>{{ $type==='job'?'Recruitment websites':'Official funding providers' }}</h2><a href="/categories/{{ $type==='job'?'jobs':'scholarship-providers' }}">View all →</a></div>
<p>Provider directory links, not confirmed current openings. Check application dates and eligibility directly.</p><div class="portal-grid">
@foreach($providerResources as $provider)
@include('home-resource',['e'=>$provider,'style'=>'paper'])
@endforeach
</div></section>
@endif
