<?php namespace App\Http\Middleware;
use App\Services\AdminAccess;
class AdminOnly {public function handle($request,\Closure $next){$u=$request->user();abort_unless(AdminAccess::allows($u,$request->path()),403);if((int)$request->session()->get('obm_auth_version',-1)!==(int)$u->admin_auth_version){\Illuminate\Support\Facades\Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect('/admin/login');}return $next($request);}}
