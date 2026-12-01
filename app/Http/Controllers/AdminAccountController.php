<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\{AdminAccess,AdminActivity};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\Rule;

class AdminAccountController
{
 public function index(){return view('admin.users',['users'=>User::where('is_admin',true)->orderBy('name')->paginate(25),'roles'=>AdminAccess::ROLES]);}
 public function save(Request $r, ?User $user=null){
  if($user)abort_unless($user->is_admin,404);
  $v=$r->validate(['name'=>'required|string|max:150','email'=>['required','email:rfc','max:254',Rule::unique('users','email')->ignore($user?->id)],'admin_role'=>['required',Rule::in(array_keys(AdminAccess::ROLES))],'admin_active'=>'nullable|boolean','password'=>[$user?'nullable':'required','string','min:12','max:72','confirmed']]);
  DB::transaction(function()use($r,$v,$user){
   // Serialize role changes; protect the last active super administrator and current account.
   User::where('is_admin',true)->orderBy('id')->lockForUpdate()->get();
   $current=User::findOrFail($r->user()->id);abort_unless($current->admin_role==='super_admin'&&$current->admin_active&&$current->is_admin,403);
   $target=$user?User::findOrFail($user->id):new User;
   $active=$r->boolean('admin_active');$role=$v['admin_role'];
   if($target->exists && $target->id===$current->id){abort_if(!$active||$role!=='super_admin'||$v['email']!==$target->email||!empty($v['password']),422,'Use My account to change your own password. You cannot disable or demote yourself.');}
   if($target->exists && $target->admin_role==='super_admin' && $target->admin_active && (!$active||$role!=='super_admin'))abort_unless(User::where('is_admin',true)->where('admin_active',true)->where('admin_role','super_admin')->where('id','!=',$target->id)->exists(),422,'At least one active super administrator is required.');
   $old=['role'=>$target->admin_role,'active'=>(bool)$target->admin_active];
   $invalidate=$target->exists&&($target->admin_role!==$role||(bool)$target->admin_active!==$active||$target->email!==$v['email']||!empty($v['password']));
   $target->fill(['name'=>$v['name'],'email'=>$v['email'],'is_admin'=>true,'admin_role'=>$role,'admin_active'=>$active]);
   if(!empty($v['password']))$target->password=Hash::make($v['password']);
   if($invalidate){$target->admin_auth_version=(int)$target->admin_auth_version+1;$target->remember_token=null;}
   $target->save();AdminActivity::record($user?'update':'create','administrator',$target->id,['before'=>$old,'after'=>['role'=>$role,'active'=>$active],'password_reset'=>!empty($v['password'])]);
  });return back()->with('success','Administrator saved. Changed access takes effect on the next request.');
 }
 public function account(){return view('admin.account');}
 public function password(Request $r){
  $v=$r->validate(['current_password'=>'required|current_password','password'=>'required|string|min:12|max:72|confirmed']);
  DB::transaction(function()use($r,$v){$u=User::lockForUpdate()->findOrFail($r->user()->id);abort_unless(Hash::check($v['current_password'],$u->password),422);$u->update(['password'=>Hash::make($v['password']),'admin_auth_version'=>(int)$u->admin_auth_version+1,'remember_token'=>null]);$r->session()->put('obm_auth_version',$u->admin_auth_version);AdminActivity::record('password_change','administrator',$u->id);});
  $r->session()->regenerate();return back()->with('success','Password updated; other sessions are invalidated.');
 }
}
