@extends('layout')
@section('title',$name.' resources and directory | OBM')
@section('description','Find published local resources and official information for '.$name.'.')
@section('robots',$entries->isEmpty()||\App\Services\Seo::hasFilters(request())?'noindex,follow':'index,follow')
@section('body')
<p><a href="/{{ $kind }}">Browse all {{ $kind }}</a></p><section class="portal-hero"><p>{{ $subtitle }}</p><h1>{{ $name }} <span lang="bn">{{ $bn }}</span></h1><p>Local organisations and useful services. {{ number_format($entries->total()) }} published listings.</p><a href="{{ $official }}" style="color:white" rel="noopener" target="_blank">Official government directory ↗</a></section>
<div class="portal-grid">
@forelse($entries as $e)
<article class="portal-tile"><h2><a href="/entry/{{ $e->slug }}">{{ $e->title }}</a></h2><p>{{ $e->category }}</p><p>{{ \Illuminate\Support\Str::limit((string)$e->summary,180) }}</p></article>
@empty
<p>Local listings are being developed. Use the official government directory above or suggest a local resource.</p>
@endforelse
</div>{{ $entries->links('admin.pagination') }}<a class="action" href="/submit?listing={{ urlencode($name) }}">Suggest a local resource →</a>
@endsection
