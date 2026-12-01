@extends('admin.layout')
@section('body')
<h1>Media categories &amp; homepage tabs</h1><p>Categories can be added, renamed, reordered and disabled. Existing slugs remain stable to protect SEO. Disabling a group removes its tab and sitemap landing page but retains its publishers.</p><p><a href="/admin/media">← Media manager</a></p>
<section class="panel"><h2>Create category</h2><form action="/admin/media/groups" method="post">@csrf @include('admin.media.group-form',['g'=>null])</form></section>
@foreach($groups as $g)<details class="panel"><summary>{{ $g->name }} · /media/{{ $g->slug }} · {{ $g->enabled?'Enabled':'Disabled' }}</summary><form action="/admin/media/groups/{{ $g->id }}" method="post">@csrf @include('admin.media.group-form',['g'=>$g])</form></details>@endforeach
@endsection
