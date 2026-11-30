@extends('layout')
@section('title',$guide['title'].' | Online Bangla Media')
@section('description',$guide['description'])
@push('structured')
<script type="application/ld+json">{!! \App\Services\Seo::json(\App\Services\Seo::articleSchema($guide,$lang,$slug)) !!}</script>
@endpush
@section('body')
@include('guides.languages')
<p><a href="{{ $lang==='bn'?'/bn/guides':'/guides' }}">{{ $lang==='bn'?'সব নির্দেশিকা':'All guides' }}</a></p>
<article class="obm12-article"><header><p>Online Bangla Media · {{ $lang==='bn'?'সম্পাদকীয় নির্দেশিকা':'Editorial guide' }}</p><h1>{{ $guide['title'] }}</h1><p class="obm12-lead">{{ $guide['description'] }}</p></header>
@foreach($guide['sections'] as $section)<section><h2>{{ $section['heading'] }}</h2><p>{{ $section['body'] }}</p></section>@endforeach
<h2>{{ $lang==='bn'?'দরকারি লিংক':'Useful starting points' }}</h2><ul>@foreach($guide['links'] as $link)<li><a href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>@endforeach</ul>
<p class="small">{{ $lang==='bn'?'বর্তমান তথ্য মূল সূত্র থেকে নিশ্চিত করুন।':'Confirm current details directly with the original provider.' }}</p>
@include('guides.share')</article>
@endsection
