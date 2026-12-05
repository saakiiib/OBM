@extends('admin.layout')
@section('title','SEO Manager | OBM')
@section('body')
<h1>SEO Manager</h1><p><a href="/admin/seo-audit">SEO audit reports and weekly checks →</a></p><p>Override metadata for dynamic public paths. Blank fields retain automatic defaults. Exclusion cannot override built-in safety restrictions.</p>
<p><a href="/sitemap.xml" target="_blank" rel="noopener">XML sitemap index</a> · <a href="/robots.txt" target="_blank" rel="noopener">Robots.txt</a></p>
<form method="post" action="/admin/seo">@csrf
<label>Page path<input name="path" required placeholder="/categories/news-media" maxlength="190" value="{{ old('path',request('path')) }}"></label>
<label>SEO title<input name="title" maxlength="180" value="{{ old('title') }}"></label>
<label>Meta description<textarea name="description" maxlength="320">{{ old('description') }}</textarea></label>
<label><input type="checkbox" name="noindex" value="1"> Exclude from search indexing</label><button>Save or update path</button></form>
<div class="panel"><h2>SEO content quality</h2>
@foreach($quality as $label=>$total)
<p>{{ $label }}: {{ $total }}</p>
@endforeach
<p>News headlines may intentionally have no summary. Review counts before taking action.</p><a href="/admin/content-health">Review source links</a></div><p><a href="/admin/health">Production SEO & import health →</a></p><h2>Launch SEO checks</h2><p>Open each page and inspect its canonical URL, metadata and language links. These are review links, not a live Google indexing report.</p><ul><li><a href="/about" target="_blank" rel="noopener">Relaunch page</a></li><li><a href="/guides" target="_blank" rel="noopener">English resource guides</a></li><li><a href="/bn/guides" target="_blank" rel="noopener">Bengali resource guides</a></li><li><a href="/sitemap-pages.xml" target="_blank" rel="noopener">Editorial sitemap entries</a></li><li><a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a></li></ul><h2>Saved overrides</h2>
@foreach($pages as $p)
<article><h3>{{ $p->path }}</h3><p>{{ $p->title }} · {{ $p->noindex?'Noindex':'Default indexing' }}</p><p>{{ $p->description }}</p><form method="post" action="/admin/seo/{{ $p->id }}">@csrf @method('DELETE')<button>Restore automatic defaults</button></form></article>
@endforeach
{{ $pages->links('admin.pagination') }}
@endsection
