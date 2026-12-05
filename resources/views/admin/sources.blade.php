@extends('admin.layout')
@section('body')
<h2 id="sources">Import sources</h2><p>Configuration readiness is a local check only. A successful import and provider permission are still required before content is considered live.</p><details class="panel"><summary>Add source</summary><form method="post" action="/admin/sources">@include('sourceform',['source'=>null])</form></details>@foreach($sources as $source)<details class="panel"><summary>{{ $source->name }} — {{ $source->enabled?'Enabled':'Disabled' }} — {{ $source->last_success??'Never imported' }}</summary>
@php($readiness=\App\Services\SourceReadiness::issues($source))
<p>{{ $readiness?implode(' · ',$readiness):'Configuration ready for an import test' }}. Last attempt: {{ $source->last_attempt??'Never' }}.</p><form method="post" action="/admin/sources/{{ $source->id }}">@include('sourceform',['source'=>$source])</form>@if($source->enabled)<form method="post" action="/admin/sources/{{ $source->id }}/run">@csrf<button>Import now</button></form>@endif</details>@endforeach{{ $sources->links('admin.pagination') }}
@endsection
