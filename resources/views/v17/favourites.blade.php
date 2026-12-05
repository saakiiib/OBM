@extends('layout')
@section('title','Saved resources | Online Bangla Media')
@section('robots','noindex,follow')
@section('body')
<h1>Saved resources</h1><p>Keep useful listings on this browser for easy access. Saved links are stored locally on this device, not in an OBM account.</p>
<div id="obm17-saved-list" aria-live="polite"><p>Enable JavaScript to view saved resources.</p></div>
<a href="/opportunities/directory">Browse directory →</a>
<script defer src="/favourites-v17.js"></script>
@endsection
