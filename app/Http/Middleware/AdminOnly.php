<?php namespace App\Http\Middleware;
use App\Services\AdminAccess;
use Illuminate\Support\Facades\Auth;
class AdminOnly {
 public function handle($request,\Closure $next){
  $user=$request->user();
  if($user && (!$user->admin_active || (int)$request->session()->get('obm_auth_version',0)!==(int)$user->admin_auth_version)){
   Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect('/admin/login');
  }
  abort_unless(AdminAccess::allows($user,$request->route()?->uri()??$request->path()),403);
  return $next($request);
 }
}
