@extends('admin.layout')
@section('body')
<h1>Administrator accounts</h1><p>Only super administrators can create accounts, change roles, reset passwords or disable access. Existing administrators retain full access after migration. Share initial passwords securely.</p>
<section class="panel"><h2>Create account</h2><form action="/admin/users" method="post">@csrf @include('admin.user-form',['u'=>null])</form></section>
@foreach($users as $u)<details class="panel"><summary><strong>{{ $u->name }}</strong> · {{ $u->email }} · {{ $roles[$u->admin_role]??'Unknown role' }} · {{ $u->admin_active?'Active':'Disabled' }}</summary><form action="/admin/users/{{ $u->id }}" method="post">@csrf @include('admin.user-form',['u'=>$u])</form></details>@endforeach
{{ $users->links('admin.pagination') }}
@endsection
