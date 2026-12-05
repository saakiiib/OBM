@extends('layout')
@section('title',$defs[$group][0].' | Bangladesh & International Media | Online Bangla Media')
@section('description','Browse published newspaper, television and radio website links in the OBM media directory.')
@section('robots',($entries->isEmpty()||!\App\Services\MediaDirectory::eligible())?'noindex,follow':'index,follow')
@section('body')
@php($resourceCounts=\App\Services\ResourceCounts::snapshot())
<div class="obm45-home">
<nav aria-label="Breadcrumb"><a href="/">Home</a> / Media directory</nav>
<section class="obm45-section"><div class="obm45-heading"><h1>Bangladesh &amp; international media directory</h1></div>
<p>Browse original publisher websites. These are directory links, not live headlines. Some listings are awaiting editorial verification; confirm information at the original website.</p>
<nav class="obm46-tabs" aria-label="Media groups">
@foreach($defs as $key=>[$label,$slugs])
<a href="/media-directory?group={{ $key }}" @if($group===$key) aria-current="true" @endif>{{ $label }} <span class="obm17-tab-count">{{ number_format(\App\Services\ResourceCounts::group($resourceCounts,$key)) }}</span></a>
@endforeach
</nav>
<form class="filters" method="get" action="/media-directory"><input type="hidden" name="group" value="{{ $group }}"><label>Search publishers<input name="q" value="{{ request('q') }}" maxlength="100"></label><button>Search</button></form>
<p>{{ $entries->total() }} published resources · {{ $defs[$group][0] }}</p>
<div class="obm45-papers">
@forelse($entries as $e)
@include('home-resource',['e'=>$e,'style'=>'paper'])
@empty
<p>No published resources in this group yet. <a href="/submit?type=newspaper&amp;category=News%20%26%20Media">Suggest a newspaper →</a></p>
@endforelse
</div>
{{ $entries->links('admin.pagination') }}
</section></div>
@endsection
