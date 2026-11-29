@extends('admin.layout')
@section('body')
<h1>Content Health Centre</h1><p>Review missing, redirected and unchecked original sources. A temporary connection error is not a confirmed broken link.</p><div class="panel">
@foreach($counts as $status=>$count)
<p>{{ $status?:'Unchecked' }}: {{ $count }}</p>
@endforeach
</div><form method="get" class="panel filters"><label>Condition<select name="condition"><option value="">All requiring attention</option>
@foreach(['unchecked','not_found','placeholder','redirect_review','other'] as $condition)
<option value="{{ $condition }}" @selected(request('condition')===$condition)>{{ $condition }}</option>
@endforeach
</select></label><button>Filter</button></form><div class="panel tablewrap"><table><thead><tr><th>Entry</th><th>Publication</th><th>Source health</th><th>Action</th></tr></thead><tbody>
@forelse($entries as $entry)
<tr><td>{{ $entry->title }}</td><td>{{ $entry->status }}</td><td>{{ $entry->link_status??'Unchecked' }}<small>{{ $entry->link_checked_at }}</small></td><td><a href="/admin/entries/{{ $entry->id }}">Review / edit</a><form method="post" action="/admin/entries/{{ $entry->id }}/check-link">
@csrf
<button>Check link</button></form></td></tr>
@empty
<tr><td colspan="4">No matching entries.</td></tr>
@endforelse
</tbody></table></div>{{ $entries->links('admin.pagination') }}
@endsection
