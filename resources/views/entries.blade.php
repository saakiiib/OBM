@extends('layout')
@section('title',($category?->name??config('obm.types')[$type]).' | Online Bangla Media')
@section('description',$category?->description??'Explore '.strtolower(config('obm.types')[$type]).' for Bengali communities worldwide. Confirm details with the original provider.')
@section('robots',\App\Services\Seo::hasFilters(request())||($entries->isEmpty()&&(!isset($providerResources)||$providerResources->isEmpty()))?'noindex,follow':'index,follow')
@section('body')
@php($resourceCounts=\App\Services\ResourceCounts::snapshot())
<p class="small"><a href="/">Home</a> / <a href="/categories">Categories</a></p><h1>{{ $category?->name??config('obm.types')[$type] }}</h1>
@if($category)
<p class="obm17-count">{{ number_format($resourceCounts['categories'][$category->name]??0) }} useful links in this category</p>
@endif
@if($category?->slug==='education')
<p>Public universities: {{ $resourceCounts['public'] }} · Private universities: {{ $resourceCounts['private'] }}</p>
@endif
@include('v17.opportunity-links')
@if($category?->name_bn)
<p lang="bn">{{ $category->name_bn }}</p>
@endif
<p>{{ $category?->description??'Explore published resources and opportunities. Always confirm information with the original provider.' }}</p><form class="filters" method="get"><input name="q" aria-label="Search" placeholder="Search English or Bangla" value="{{ request('q') }}"><select name="country" aria-label="Country"><option value="">All countries</option>
@foreach($countries as $c)
<option @selected(request('country')===$c)>{{ $c }}</option>
@endforeach
</select>
@if($type==='directory' && !$category)
<select name="category" aria-label="Category"><option value="">All categories</option>
@foreach($directoryCategories as $c)
<option value="{{ $c->slug }}" @selected(request('category')===$c->slug)>{{ $c->name }}</option>
@endforeach
</select>
@endif
@if($category?->slug==='education')
<select name="institution" aria-label="University type"><option value="">All education resources</option><option value="public" @selected(request('institution')==='public')>Public universities</option><option value="private" @selected(request('institution')==='private')>Private universities</option></select>
@endif
@if(in_array($type,['job','scholarship'],true))
<select name="region" aria-label="Region"><option value="">All regions</option>
@foreach(\App\Services\OpportunityRegions::LABELS as $key=>$label)
<option value="{{ $key }}" @selected(request('region')===$key)>{{ $label }}</option>
@endforeach
</select>
@endif
<button>Search</button></form><div class="portal-grid listing-grid">
@forelse($entries as $e)
<article class="portal-tile"><h2><a href="/entry/{{ $e->slug }}">{{ $e->title }}</a></h2>
@if($e->title_bn)
<p lang="bn">{{ $e->title_bn }}</p>
@endif
<p class="small">{{ $e->country }} {{ $e->city }} · {{ $e->category }}</p>@if($e->source_id)<p class="small">Source: {{ $sourceNames[$e->source_id]??'External provider' }} · Confirm availability and eligibility at the original website.</p>@endif<p>{{ \Illuminate\Support\Str::limit((string)$e->summary,220) }}</p>
@if($e->deadline)
<p>Deadline: {{ $e->deadline->format('d M Y') }}</p>
@endif
@if($e->type==='directory')
<p class="small">{{ $e->verified_at?'Editorially reviewed':'Editorial review pending' }}</p>
@endif
<a href="/entry/{{ $e->slug }}">View details →</a>
@if(filter_var($e->url,FILTER_VALIDATE_URL) && in_array(parse_url($e->url,PHP_URL_SCHEME),['http','https'],true))
<a href="{{ $e->url }}" target="_blank" rel="noopener noreferrer nofollow">Original website ↗</a>
@endif
</article>
@empty
<p>No current published entries match this selection. Provider websites are listed separately below when available. <a href="/submit">Suggest a resource</a>.</p>
@if($type==='job')
<p><a href="/categories/jobs">Browse official recruitment providers →</a></p>
@elseif($type==='event')
<p><a href="/categories/community-resources">Browse community and event resources →</a></p>
@elseif($type==='scholarship')
<p><a href="/scholarship-sources">Browse official scholarship providers →</a></p>
@endif
@endforelse
</div>{{ $entries->links('admin.pagination') }}
@if($type==='directory' && !$category)
@include('promotion')
@include('ad-slot',['slot'=>'directory_bottom'])
@endif
@if($category)
@include('ad-slot',['slot'=>'category_bottom'])
@endif
@if(in_array($type,['job','scholarship'],true))
@include('v17.provider-list')
@endif
@endsection
