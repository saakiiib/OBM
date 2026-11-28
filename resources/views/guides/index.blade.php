@extends('layout')
@section('title',$lang==='bn'?'বাংলা তথ্য ও নির্দেশিকা | Online Bangla Media':'Bangladesh & Bengali Community Resource Guides | Online Bangla Media')
@section('description',$lang==='bn'?'সংবাদ, চাকরি, বৃত্তি, সরকারি সেবা ও প্রবাসী কমিউনিটির ব্যবহারিক নির্দেশিকা।':'Practical guides to Bangla news, jobs, scholarships, public services and Bengali communities abroad.')
@section('body')
@include('guides.languages')
<section class="obm12-hero"><p>Online Bangla Media</p><h1>{{ $lang==='bn'?'তথ্য ও নির্দেশিকা':'Practical resource guides' }}</h1><p>{{ $lang==='bn'?'দরকারি তথ্য খুঁজুন, মূল সূত্র যাচাই করুন এবং অন্যদের সঙ্গে শেয়ার করুন।':'Find useful information, verify original sources and share what you discover.' }}</p></section>
<div class="obm12-grid">@foreach($guides as $slug=>$g)<article><h2><a href="{{ ($lang==='bn'?'/bn':'').'/guides/'.$slug }}">{{ $g[$lang]['title'] }}</a></h2><p>{{ $g[$lang]['description'] }}</p></article>@endforeach</div>
@endsection
