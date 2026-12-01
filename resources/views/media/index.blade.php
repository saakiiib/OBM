@extends('layout')
@section('title',($group?->name??'All Media Links & Newspapers').' | Online Bangla Media')
@section('description',$group?->description??'Explore Bangla newspapers, regional media, Indian Bengali publishers, UK and international news sources in the Online Bangla Media directory.')
@section('robots',$indexable?'index,follow':'noindex,follow')
@push('head')<link rel="stylesheet" href="/media-v15.css?v=15">@endpush
@section('body')
<div class="obm15-media"><nav aria-label="Breadcrumb"><a href="/">Home</a> / <a href="/media">Media directory</a>@if($group) / {{ $group->name }}@endif</nav>
<h1>{{ $group?->name??'All Media Links & Newspapers' }}</h1><p class="media-intro">{{ $group?->description??'Browse national and regional newspapers, Bengali news outlets and international publishers. Choose a country or region to discover relevant news sources. Always consult the original publication for current reporting.' }}</p>
<nav class="obm46-tabs" aria-label="Media categories"><a href="/media" @if(!$group) aria-current="true" @endif>All media</a>@foreach($groups as $g)<a href="/media/{{ $g->slug }}" @if($group?->id===$g->id) aria-current="true" @endif>{{ $g->name }}</a>@endforeach</nav>
<p><a href="/submit?type=newspaper" class="action">＋ Suggest a newspaper</a> <a href="/categories/news-media">Existing national media directory →</a> <a href="/districts">Browse Bangladesh districts →</a></p>
<form method="get" class="filters"><input name="q" maxlength="100" aria-label="Search newspapers" placeholder="English or Bengali title, district" value="{{ request('q') }}"><button>Search</button></form>
<p class="small">{{ $entries->total() }} matching publishers. Visit their official websites directly.</p><div class="obm45-papers">
@forelse($entries as $e)
<div>@include('home-resource',['e'=>$e,'style'=>'paper'])<p class="small">{{ $e->city }} {{ $e->country }}</p><p>{{ \Illuminate\Support\Str::limit($e->summary??'',180) }}</p></div>
@empty<p>No matching publishers yet. <a href="/submit?type=newspaper">Suggest one for review.</a></p>@endforelse
</div>{{ $entries->links('admin.pagination') }}</div>
@endsection
