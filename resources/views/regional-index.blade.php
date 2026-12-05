@extends('layout')
@section('title',($kind==='districts'?'All 64 Bangladesh districts':'Probashi country directory').' | OBM')
@section('body')
@php($resourceCounts=\App\Services\ResourceCounts::snapshot())
<section class="portal-hero"><h1>{{ $kind==='districts'?'Explore Bangladesh — 64 districts':'Probashi Centre' }}</h1><p>Find local resources and official information.</p></section>
@foreach($items as $group=>$rows)
<section class="obm45-section"><div class="obm45-heading"><h2>{{ $group }}</h2></div><div class="portal-grid">
@foreach($rows as $slug=>$d)
<a class="portal-tile" href="/{{ $kind }}/{{ $slug }}"><strong>{{ $d['name'] }}</strong><span lang="bn">{{ $d['bn']??'' }}</span><span class="obm17-count">{{ number_format($resourceCounts[$kind==='districts'?'districts':'countries'][$slug]??0) }} useful links</span></a>
@endforeach
</div></section>
@endforeach
@endsection
