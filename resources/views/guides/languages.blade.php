@php($enPath = $lang==='bn' ? substr(request()->getPathInfo(),3) : request()->getPathInfo())
@push('head')
<link rel="alternate" hreflang="en" href="{{ \App\Services\Seo::url($enPath) }}">
<link rel="alternate" hreflang="bn" href="{{ \App\Services\Seo::url('/bn'.$enPath) }}">
<link rel="alternate" hreflang="x-default" href="{{ \App\Services\Seo::url($enPath) }}">
@endpush
<nav class="obm12-languages" aria-label="Language"><a href="{{ $enPath }}" lang="en" @if($lang==='en') aria-current="page" @endif>English</a><a href="{{ '/bn'.$enPath }}" lang="bn" @if($lang==='bn') aria-current="page" @endif>বাংলা</a></nav>
