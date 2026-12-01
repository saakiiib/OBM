<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>@yield('title','OBM Administration')</title><link rel="icon" href="/favicon.ico"><link rel="stylesheet" href="/admin-v44.css"></head><body>
<div class="workspace"><aside class="sidebar"><a class="identity" href="/admin"><img src="/assets/logo-header.webp" alt="OBM" width="42" height="42"><span>OBM <small>Administration</small></span></a><nav aria-label="Administration">
@php($links=['WORKSPACE'=>['/admin'=>'Overview','/admin/account'=>'My account','/admin/users'=>'Administrator accounts'],'CONTENT'=>array_merge(collect(config('obm.types'))->mapWithKeys(fn($label,$key)=>['/admin/content/'.$key=>$label])->all(),['/admin/content/all'=>'All entries','/admin/media'=>'Media manager','/admin/media/groups'=>'Media categories','/admin/media/submissions'=>'Newspaper submissions']),'WEBSITE'=>['/admin/categories'=>'Categories','/admin/menus'=>'Navigation menus','/admin/guides'=>'Resource guides','/admin/website'=>'Website & house ads','/admin/missions'=>'Embassies','/admin/seo'=>'SEO Manager','/admin/seo-audit'=>'SEO audit reports','/admin/health'=>'SEO & import health','/admin/content-health'=>'Content health','/admin/advertising'=>'Commercial advertising'],'OPERATIONS'=>['/admin/submissions'=>'Submissions','/admin/sources'=>'Import sources','/admin/imports'=>'Import history','/admin/activity'=>'Activity log']])
@foreach($links as $section=>$items)
@php($allowed=array_filter($items,fn($label,$path)=>\App\Services\AdminAccess::allows(auth()->user(),$path),ARRAY_FILTER_USE_BOTH))
@if($allowed)<span class="navlabel">{{ $section }}</span>@foreach($allowed as $path=>$label)<a href="{{ $path }}" @if('/'.request()->path()===$path) aria-current="page" @endif>{{ $label }}</a>@endforeach @endif
@endforeach
</nav></aside><div class="workspace-body"><header class="top"><a href="/" target="_blank" rel="noopener">View website ↗</a><span>{{ auth()->user()->name ?? 'Administrator' }}</span><form method="post" action="/admin/logout">@csrf
<button class="secondary">Sign out</button></form></header><main>
@if(session('success'))
<p class="notice" role="status">{{ session('success') }}</p>
@endif
@if($errors->any())
<div class="errors" role="alert">
@foreach($errors->all() as $error)
<p>{{ $error }}</p>
@endforeach
</div>
@endif
@yield('body')</main><footer>Online Bangla Media · Administration V15</footer></div></div></body></html>
