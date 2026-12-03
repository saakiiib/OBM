@extends('admin.layout')
@section('body')
<div class="heading"><div><p class="eyebrow">CONTENT MANAGEMENT</p><h1>{{ config('obm.types')[$type]??'All entries' }}</h1><p>Review original sources before publishing. Pending and rejected entries are hidden.</p></div><a class="button" href="#new">Add entry</a></div><form class="panel filters" method="get"><label>Search<input name="q" value="{{ request('q') }}" placeholder="English or Bengali title"></label><label>Status<select name="status"><option value="">All statuses</option>
@foreach(['pending','published','rejected','archived'] as $state)
<option @selected(request('status')===$state)>{{ $state }}</option>
@endforeach
</select></label><label>Category<select name="category"><option value="">All categories</option>
@foreach($categories as $c)
<option value="{{ $c->name }}" @selected(request('category')===$c->name)>{{ $c->name }}</option>
@endforeach
</select></label><button>Filter</button></form><form id="bulk-review" method="post" action="/admin/entries-bulk" class="panel filters">
@csrf
<label>Selected entries<select name="status"><option value="reviewed">Mark manually reviewed (no publication)</option><option value="pending">Return to review / unpublish</option><option value="rejected">Reject</option><option value="archived">Archive</option><option value="published">Publish checked entries</option></select></label><label class="check"><input type="checkbox" name="confirmed" value="1"> I manually checked every selected original website and its information (required for manual override or bulk review).</label><button>Apply to selected on this page</button><a href="/admin/entries-export">Export CSV</a></form><div class="panel tablewrap"><table><thead><tr><th><label class="check"><input type="checkbox" id="select-all" aria-label="Select all entries on this page"> Select all</label></th><th>Status</th><th>Review / Link</th><th>Actions</th></tr></thead><tbody>
@forelse($entries as $entry)
<tr><td><label><input type="checkbox" name="ids[]" value="{{ $entry->id }}" form="bulk-review"> Select</label><strong>{{ $entry->title }}</strong><small>{{ $entry->type }} · {{ $entry->category }}</small></td><td><span class="state {{ $entry->status }}">{{ $entry->status }}</span></td><td>{{ $entry->verified_at?'Reviewed':'Not reviewed' }}<small>{{ $entry->link_status??'Unchecked' }}</small></td><td><a href="/admin/entries/{{ $entry->id }}">Edit / review</a>
@if($entry->status==='published')
<small><a href="/entry/{{ $entry->slug }}" target="_blank" rel="noopener">Public page ↗</a></small>
@endif
</td></tr>
@empty
<tr><td colspan="4">No matching entries.</td></tr>
@endforelse
</tbody></table></div>{{ $entries->links('admin.pagination') }}<section class="panel" id="new"><h2>Add entry</h2><form method="post" action="/admin/entries" class="editor">@include('entryform',['defaultType'=>$type==='all'?'directory':$type])</form></section>
<script>
(function () {
  var all = document.getElementById('select-all');
  var boxes = [].slice.call(document.querySelectorAll('input[name="ids[]"][form="bulk-review"]'));
  if (!all || !boxes.length) return;
  function sync() {
    var checked = boxes.filter(function (b) { return b.checked; }).length;
    all.checked = checked === boxes.length;
    all.indeterminate = checked > 0 && checked < boxes.length;
  }
  all.addEventListener('change', function () {
    boxes.forEach(function (b) { b.checked = all.checked; });
  });
  boxes.forEach(function (b) { b.addEventListener('change', sync); });
  sync();
})();
</script>
@endsection
