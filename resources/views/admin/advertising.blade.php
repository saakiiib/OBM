@extends('admin.layout')
@section('body')
<h1>Commercial advertising</h1><p>Manage the three direct advertising positions beside Help improve OBM. Inactive campaigns display the advertising enquiry placeholder.</p>
@foreach(range(1,3) as $slot)
@php($c=$campaigns->get($slot))
<section class="panel"><h2>Position {{ $slot }}</h2><form method="post" enctype="multipart/form-data" action="/admin/advertising/{{ $slot }}">
@csrf
<label>Campaign title<input required maxlength="100" name="title" value="{{ $c?->title }}"></label><label>Description<textarea required maxlength="300" name="description">{{ $c?->description }}</textarea></label><label>HTTPS destination<input required type="url" name="url" value="{{ $c?->url }}"></label><label>Banner (JPG, PNG, WebP; max 1 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
@if($c?->image_path)
<img src="{{ asset($c->image_path) }}" alt="Current campaign banner" width="160">
@endif
<label>Start date (server time)<input type="datetime-local" name="starts_at" value="{{ $c?->starts_at?->format('Y-m-d\\TH:i') }}"></label><label>End date (server time)<input type="datetime-local" name="ends_at" value="{{ $c?->ends_at?->format('Y-m-d\\TH:i') }}"></label><label><input type="checkbox" name="enabled" value="1" @checked($c?->enabled)> Enable campaign</label><button>Save campaign</button></form></section>
@endforeach
@endsection
