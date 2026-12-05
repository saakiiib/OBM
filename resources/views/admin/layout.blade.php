<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>@yield('title','OBM Administration')</title><link rel="icon" href="/favicon.ico"><link rel="stylesheet" href="/admin-v44.css"></head><body>
<div class="workspace"><aside class="sidebar"><a class="identity" href="/admin"><img src="/assets/logo-header.webp" alt="OBM" width="42" height="42"><span>OBM <small>Administration</small></span></a><nav aria-label="Administration"><span class="navlabel">WORKSPACE</span><a href="/admin" @if(request()->is('admin')) aria-current="page" @endif>Overview</a><span class="navlabel">CONTENT</span>
@foreach(config('obm.types') as $key=>$label)
<a href="/admin/content/{{ $key }}" @if(request()->is('admin/content/'.$key)) aria-current="page" @endif>{{ $label }}</a>
@endforeach
<a href="/admin/content/all">All entries</a>@if(\App\Services\AdminAccess::allows(auth()->user(),'/admin/media'))<a href="/admin/media">Media manager</a>@endif
@if(\App\Services\AdminAccess::allows(auth()->user(),'/admin/users'))<a href="/admin/users">Administrator accounts</a>@endif
@if(\App\Services\AdminAccess::allows(auth()->user(),'/admin/directory-import'))<a href="/admin/directory-import">Directory imports</a>@endif
<a href="/admin/account">My account</a><span class="navlabel">WEBSITE</span><a href="/admin/categories">Categories</a><a href="/admin/menus">Navigation menus</a><a href="/admin/guides">Resource guides</a><a href="/admin/website">Website & house ads</a><a href="/admin/missions">Embassies</a><a href="/admin/seo">SEO Manager</a>@if(\App\Services\AdminAccess::allows(auth()->user(),'/admin/seo-audit'))<a href="/admin/seo-audit">SEO audit reports</a>@endif<a href="/admin/health">SEO & import health</a><a href="/admin/content-health">Content health</a><a href="/admin/advertising">Commercial advertising</a><span class="navlabel">OPERATIONS</span><a href="/admin/submissions">Submissions</a><a href="/admin/sources">Import sources</a><a href="/admin/imports">Import history</a><a href="/admin/activity">Activity log</a></nav></aside><div class="workspace-body"><header class="top"><a href="/" target="_blank" rel="noopener">View website ↗</a><span>{{ auth()->user()->name ?? 'Administrator' }}</span><form method="post" action="/admin/logout">@csrf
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
@if(session('review_skipped'))
<div class="errors" role="alert"><strong>Skipped entries</strong>
@foreach(session('review_skipped') as $reason)
<p>{{ $reason }}</p>
@endforeach
</div>
@endif
@yield('body')</main><footer>Online Bangla Media · Administration V17</footer></div></div></body></html>
