@extends('admin.layout')
@section('body')
<div class="heading"><div><h1>Media manager</h1><p>Manage publishers across multiple media categories without creating duplicate directory profiles.</p></div><a class="button" href="/admin/media/create">Add newspaper / media</a></div>
<p><a href="/admin/media/groups">Manage categories</a> · <a href="/admin/media/submissions">Newspaper submissions</a> · <a href="/media" target="_blank" rel="noopener">View media directory ↗</a></p>
<section class="panel"><h2>Directory status</h2><p><strong>{{ $visibleTotal }}</strong> publicly visible publishers · {{ $entries->total() }} matching admin records</p><p>Public counts exclude pending, archived, rejected and disabled records.</p></section>
@if(\App\Services\AdminAccess::allows(auth()->user(),'/admin/content/all'))
<section class="panel"><h2>Install bundled catalogue</h2><p>Reconcile the 333 directory candidates and 311 media candidates, automatically assign groups and preserve existing records. Preview first. Publication makes eligible links public without claiming editorial verification.</p>
<form method="post" action="/admin/media/install-catalogue">
@csrf
<label class="check"><input type="checkbox" name="publish_links" value="1"> Publish eligible catalogue directory links immediately (including unchecked links). I authorise publication; editorial review remains outstanding.</label>
<label class="check"><input type="checkbox" name="apply" value="1"> Apply changes (leave unticked for preview).</label><button>Run catalogue installation / preview</button></form>
@if(session('catalogue_report'))
<p>Projected or committed public media: {{ session('catalogue_report.visible_media_total') }} · Added pending: {{ session('catalogue_report.created_pending') }} · Published now: {{ session('catalogue_report.published_now') }} · Conflicts: {{ count(session('catalogue_report.conflicts',[])) }}</p>
<details><summary>Full report</summary><pre style="white-space:pre-wrap;overflow-wrap:anywhere">{{ json_encode(session('catalogue_report'),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre></details>
@endif
</section>
@endif
<section class="panel"><h2>Upload publishers — CSV or XML</h2><p><a href="/admin/media/template">CSV template</a> · <a href="/admin/media/xml-template">XML template</a> · <a href="/admin/media/export">Export media inventory</a></p><p>UTF-8, up to 500 rows or 1 MB. Groups accept category names or slugs separated by |. Existing URLs gain category assignments without creating duplicate profiles. New rows default to pending.</p><form action="/admin/media/csv" method="post" enctype="multipart/form-data">
@csrf
<label>CSV or XML file<input type="file" name="csv" accept=".csv,.xml,text/csv,application/xml,text/xml" required></label>
@if(\App\Services\AdminAccess::allows(auth()->user(),'/admin/content/all'))
<label class="check"><input type="checkbox" name="publish_links" value="1"> Publish eligible new directory links now, without marking editorial review complete.</label>
@endif
<button>Import publisher file</button></form>
@if(session('media_csv_errors'))
<div class="errors">@foreach(session('media_csv_errors') as $error)<p>{{ $error }}</p>@endforeach</div>
@endif
</section>
<details class="panel" open><summary>Publication counts by media group</summary><div class="tablewrap"><table><thead><tr><th>Group</th><th>Total</th><th>Pending</th><th>Published</th><th>Visible</th></tr></thead><tbody>
@foreach($groupCounts as $g)
<tr><td>{{ $g->name }}</td><td>{{ $g->entries_count }}</td><td>{{ $g->pending_count }}</td><td>{{ $g->published_count }}</td><td>{{ $g->enabled?\App\Services\MediaDirectory::query($g)->count():0 }}</td></tr>
@endforeach
</tbody></table></div><p>Published counts may include records in a disabled directory category or with expired dates. The repair report shows actual publicly eligible counts.</p></details><form class="panel filters" method="get"><label>Search<input name="q" value="{{ request('q') }}" placeholder="Title or website"></label><label>Category<select name="group"><option value="">All categories</option>@foreach($groups as $g)<option value="{{ $g->id }}" @selected((string)request('group')===(string)$g->id)>{{ $g->name }}</option>@endforeach</select></label><label>Status<select name="status"><option value="">All statuses</option>@foreach(['published','pending','archived','rejected'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select></label><button>Filter</button></form>
<form id="media-bulk" action="/admin/media/bulk" method="post" class="panel filters">@csrf<label>Selected entries<select name="status"><option value="reviewed">Mark manually reviewed (no publication)</option><option value="pending">Return to review</option><option value="published">Publish verified / reachable entries</option><option value="archived">Archive</option><option value="rejected">Reject</option></select></label><label class="check"><input type="checkbox" name="confirmed" value="1"> I manually checked every selected original website and its information (required for manual override or bulk review).</label><button>Apply to selected on this page</button></form><div class="panel tablewrap"><table><thead><tr><th><label class="check"><input type="checkbox" id="media-select-all"> Select all on page</label> Publisher</th><th>Groups / geography</th><th>Status</th><th>Actions</th></tr></thead><tbody>
@forelse($entries as $e)<tr><td><label class="check"><input form="media-bulk" type="checkbox" name="ids[]" value="{{ $e->id }}"> Select</label>{{ $e->title }}<small>{{ $e->title_bn }} · ID {{ $e->id }}</small><small style="overflow-wrap:anywhere">{{ $e->url }}</small></td><td>{{ $e->mediaGroups->pluck('name')->join(', ') }}<small>{{ $e->city }} {{ $e->country }}</small></td><td>{{ $e->status }}<small>{{ $e->verified_at?'Reviewed':'Review pending' }} · {{ $e->link_status??'Unchecked' }}</small></td><td><a href="/admin/media/{{ $e->id }}">Edit / review</a>@if($e->status==='published')<small><a href="/entry/{{ $e->slug }}" target="_blank" rel="noopener">Public profile ↗</a></small>@endif</td></tr>@empty<tr><td colspan="4">No matching publishers.</td></tr>@endforelse
</tbody></table></div>{{ $entries->links('admin.pagination') }}
@if(\App\Services\AdminAccess::allows(auth()->user(),'/admin/content/all'))
<section class="panel"><h2>Assign an existing directory entry</h2><p>Search by publisher name or website, then select the existing record.</p><form method="get" action="/admin/media"><label>Find existing entry<input name="assign_q" value="{{ request('assign_q') }}" required placeholder="Publisher name or domain"></label><button>Find entry</button></form>
@if(request('assign_q'))
@if($assignEntries->isNotEmpty())
<form method="post" action="/admin/media/attach">
@csrf
<label>Choose publisher<select name="entry_id" required><option value="">Choose a matching record</option>
@foreach($assignEntries as $item)
<option value="{{ $item->id }}">{{ $item->title }} — {{ $item->url }}</option>
@endforeach
</select></label><fieldset><legend>Media categories</legend>@foreach($groups as $g)<label class="check"><input type="checkbox" name="groups[]" value="{{ $g->id }}">{{ $g->name }}</label>@endforeach</fieldset><button>Assign existing entry</button></form>
@else
<p>No matching directory entries.</p>
@endif
@endif
</section>
@endif
<script>
(function(){const all=document.getElementById('media-select-all');if(!all)return;const boxes=[...document.querySelectorAll('input[form="media-bulk"][name="ids[]"]')];function sync(){const n=boxes.filter(b=>b.checked).length;all.checked=boxes.length>0&&n===boxes.length;all.indeterminate=n>0&&n<boxes.length;}all.addEventListener('change',()=>{boxes.forEach(b=>b.checked=all.checked);sync();});boxes.forEach(b=>b.addEventListener('change',sync));sync();})();
</script>
@endsection
