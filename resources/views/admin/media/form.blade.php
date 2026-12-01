@extends('admin.layout')
@section('body')
<h1>{{ $entry?'Edit media listing':($submission?'Review newspaper submission':'Add newspaper / media') }}</h1><p><a href="/admin/media">← Media manager</a></p>
@php($details=$entry?->details??[])
@if($submission)<div class="panel"><strong>{{ $submission->reference }}</strong><p>{{ $submission->name }} · {{ $submission->email }} · {{ $submission->region }}</p><p>{{ $submission->message }}</p><p>Confirm all details before publishing; do not publish the submitter's private contact details.</p></div>@endif
<form class="panel" method="post" action="/admin/media{{ $entry?'/'.$entry->id:'' }}">@csrf
@if($submission)<input type="hidden" name="submission_id" value="{{ $submission->id }}">@endif
<label>English / primary title<input name="title" required maxlength="255" value="{{ old('title',$entry?->title??$submission?->listing) }}"></label>
<label>Bengali title<input name="title_bn" maxlength="255" value="{{ old('title_bn',$entry?->title_bn) }}"></label>
<label>Official website<input type="url" name="url" required maxlength="2048" value="{{ old('url',$entry?->url??$submission?->website) }}"></label>
<label>Editorial description (at least 20 characters)<textarea name="summary" rows="4" minlength="20" maxlength="10000" required>{{ old('summary',$entry?->summary) }}</textarea></label>
<label>Country<input name="country" required maxlength="100" list="media-countries" value="{{ old('country',$entry?->country??'Bangladesh') }}"><datalist id="media-countries">@foreach(['Bangladesh','India','United Kingdom','United States','Canada','Australia','International'] as $country)<option value="{{ $country }}">@endforeach</datalist></label>
<label>Bangladesh district (optional; sets division and city)<select name="district"><option value="">No district / international</option>@foreach($districts as $slug=>$d)<option value="{{ $slug }}" @selected(old('district',$details['media_district']??(($entry?->country==='Bangladesh'&&$entry?->city===$d['name'])?$slug:''))===$slug)>{{ $d['name'] }} · {{ $d['division'] }}</option>@endforeach</select></label>
<label>State / region<input name="region" maxlength="100" value="{{ old('region',$details['media_region']??$submission?->region) }}"></label><label>City / local area<input name="city" maxlength="100" value="{{ old('city',$entry?->city) }}"></label>
<label>Language<select name="language">@foreach(['bn'=>'Bengali','en'=>'English','both'=>'Bengali & English','other'=>'Other'] as $code=>$label)<option value="{{ $code }}" @selected(old('language',$details['media_language']??($entry?->title_bn?'bn':'en'))===$code)>{{ $label }}</option>@endforeach</select></label>
<label>Media type<select name="kind">@foreach(['Newspaper','Online news','TV','Radio','News agency','Other'] as $kind)<option @selected(old('kind',$details['subcategory']??'Newspaper')===$kind)>{{ $kind }}</option>@endforeach</select></label>
<label>Main directory category<select name="category">@foreach($categories as $c)<option value="{{ $c->name }}" @selected(old('category',$entry?->category??'News & Media')===$c->name)>{{ $c->name }}</option>@endforeach</select></label>
<fieldset><legend>Media categories — select one or more</legend>@php($chosen=(array)old('groups',$entry?$entry->mediaGroups->pluck('id')->all():[]))@foreach($groups as $g)<label class="check"><input type="checkbox" name="groups[]" value="{{ $g->id }}" @checked(in_array($g->id,$chosen))>{{ $g->name }}{{ $g->enabled?'':' (disabled)' }}</label>@endforeach</fieldset>
<label>Homepage display order (lower first)<input name="sort_order" type="number" min="0" max="10000" value="{{ old('sort_order',$details['media_sort']??100) }}" required></label><label class="check"><input type="checkbox" name="featured" value="1" @checked(old('featured',$details['media_featured']??false))> Featured within homepage group</label>
<label>Publication status<select name="status">@foreach(['pending','published','archived','rejected'] as $state)<option @selected(old('status',$entry?->status??'pending')===$state)>{{ $state }}</option>@endforeach</select></label>
<label class="check"><input type="checkbox" name="reviewed" value="1" @checked(old('reviewed',false))> I have checked this publisher's official website and editorial description (required to publish).</label>
<button>Save media listing</button></form>
@if($entry)<section class="panel"><h2>Link health</h2><p>Last check: {{ $entry->link_checked_at??'Never' }} · {{ $entry->link_status??'Unchecked' }}. Redirects require manual review.</p><form method="post" action="/admin/media/{{ $entry->id }}/check">@csrf<button>Run safe link check</button></form></section>@endif
@endsection
