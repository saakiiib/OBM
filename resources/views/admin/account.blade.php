@extends('admin.layout')
@section('body')
<h1>My account</h1><p>{{ auth()->user()->name }} · {{ auth()->user()->email }} · {{ \App\Services\AdminAccess::ROLES[auth()->user()->admin_role] }}</p>
<form method="post" action="/admin/account/password" class="panel">@csrf
<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<label>New password<input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
<label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label><button>Change password</button></form>
@endsection
