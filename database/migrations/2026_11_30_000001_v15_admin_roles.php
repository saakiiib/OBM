<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::table('users',function(Blueprint $t){$t->string('admin_role',40)->nullable();$t->boolean('admin_active')->default(true);$t->unsignedInteger('admin_auth_version')->default(0);});
  DB::table('users')->where('is_admin',true)->update(['admin_role'=>'super_admin']);
 }
 public function down():void {
  // Older releases do not understand roles. Do not silently elevate restricted admins.
  DB::table('users')->where('is_admin',true)->where(fn($q)=>$q->whereNull('admin_role')->orWhere('admin_role','!=','super_admin')->orWhere('admin_active',false))->update(['is_admin'=>false]);
  Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['admin_role','admin_active','admin_auth_version']));
 }
};
