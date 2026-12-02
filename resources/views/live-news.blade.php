@extends('layout')
@section('title','Latest Bangla news headlines | Online Bangla Media')
@section('description','Browse approved headlines with original publisher links and publication dates.')
@section('robots',$items->isEmpty()||count(array_diff(array_keys(request()->query()),['page']))?'noindex,follow':'index,follow')
@section('body')
<section class="portal-hero"><h1>Latest news headlines</h1><p>Read the original publishers. Headlines appear after editorial review.</p></section>
<form class="filters" method="get"><select name="source" aria-label="Publisher"><option value="">All publishers</option>
@foreach($sources as $s)
<option value="{{ $s->id }}" @selected((string)request('source')===(string)$s->id)>{{ $s->name }}</option>
@endforeach
</select><button>Filter</button></form>
<div class="portal-grid">
@forelse($items as $e)
<article class="portal-tile"><p class="small">{{ $names[$e->source_id]??'Publisher' }} · {{ $e->source_published_at->format('d M Y H:i T') }}</p><h2><a href="{{ $e->url }}" rel="noopener noreferrer nofollow" target="_blank">{{ $e->title }} ↗</a></h2></article>
@empty
<p>No approved headlines are available yet. <a href="/categories/news-media">Browse newspapers directly →</a></p>
@endforelse
</div>{{ $items->links('admin.pagination') }}
@endsection
