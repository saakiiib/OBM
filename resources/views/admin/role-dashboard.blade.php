@extends('admin.layout')
@section('body')
<h1>Welcome, {{ auth()->user()->name }}</h1><p>Your role is {{ \App\Services\AdminAccess::ROLES[auth()->user()->admin_role] }}. Use the permitted modules in the sidebar.</p>
@endsection
