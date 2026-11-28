@extends('layout')
@section('title',$lang==='bn'?'অনলাইন বাংলা মিডিয়া সম্পর্কে | নতুন রূপে ফিরে এসেছে':'About Online Bangla Media | Back with a New Look')
@section('description',$lang==='bn'?'নতুন রূপে অনলাইন বাংলা মিডিয়া। সংবাদ, চাকরি, বৃত্তি, সরকারি সেবা ও প্রবাসী কমিউনিটির তথ্য এক জায়গায়।':'Online Bangla Media is back with a new look: a gateway to Bengali news, jobs, scholarships, public services and community resources.')
@section('body')
@include('guides.languages')
<section class="obm12-hero"><p>Online Bangla Media</p><h1>{{ $lang==='bn'?'নতুন রূপে ফিরে এসেছে অনলাইন বাংলা মিডিয়া':'Online Bangla Media is back!' }}</h1><p>{{ $lang==='bn'?'বিশ্বজুড়ে বাঙালির তথ্যসঙ্গী':'Your gateway to Bengali resources worldwide' }}</p></section>
<article class="obm12-article">
@if($lang==='bn')
<h2>আমাদের লক্ষ্য</h2><p>বাংলাদেশ ও বিশ্বের বাঙালি কমিউনিটির জন্য দরকারি তথ্য এক জায়গায় খুঁজে পাওয়া সহজ করা। সংবাদমাধ্যম, শিক্ষা, চাকরি, বৃত্তি, সরকারি সেবা ও কমিউনিটির তথ্য নিয়ে আমাদের এই উদ্যোগ।</p><h2>আমাদের তথ্য সম্পর্কে</h2><p>আমরা মূল তথ্যসূত্রে যাওয়ার পথ দেখাই। কোনো চাকরি, বৃত্তি বা সেবার শর্ত সংশ্লিষ্ট প্রতিষ্ঠানের কাছে যাচাই করুন। ভুল বা অকার্যকর লিংক দেখলে আমাদের জানান। বিজ্ঞাপন ও বাণিজ্যিক প্রচার সম্পাদকীয় তথ্য থেকে আলাদা রাখার লক্ষ্য রয়েছে।</p><h2>আমাদের সঙ্গে থাকুন</h2><p>দরকারি ওয়েবসাইট, সংগঠন বা অনুষ্ঠানের তথ্য পাঠান এবং বন্ধুদের সঙ্গে পোর্টালটি শেয়ার করুন।</p>
@else
<h2>Our purpose</h2><p>We aim to make useful information easier to discover for Bengali communities in Bangladesh and around the world. Explore media, education, careers, scholarships, government services and community resources through one portal.</p><h2>How we approach information</h2><p>We link readers to original providers. Confirm the terms of any job, scholarship or public service directly with the responsible organisation. Report incorrect or broken links using our submission form. We aim to keep commercial promotion distinct from editorial information.</p><h2>Be part of the community</h2><p>Suggest useful websites, organisations and public events, and share the portal with friends and family.</p>
@endif
<p><a class="action" href="/">{{ $lang==='bn'?'পোর্টাল দেখুন':'Explore the portal' }}</a> <a href="/submit">{{ $lang==='bn'?'তথ্য পাঠান':'Suggest a resource' }}</a></p>
@include('guides.share')</article>
@endsection
