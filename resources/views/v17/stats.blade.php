<section class="obm17-stats" aria-label="Published directory statistics">
<a href="/opportunities/directory"><strong>{{ number_format($resourceCounts['total']) }}</strong><span>Useful links</span></a>
<a href="/media-directory"><strong>{{ number_format($resourceCounts['media']) }}</strong><span>Media sources</span></a>
<a href="/districts"><strong>{{ $resourceCounts['district_total'] }}</strong><span>District portals</span></a>
@if($availableCategories->has('education'))
<a href="/categories/education"><strong>{{ number_format($resourceCounts['universities']) }}</strong><span>University links</span></a>
@endif
</section>
