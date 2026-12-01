<?php namespace App\Models;
class User extends \Illuminate\Foundation\Auth\User { protected $casts=['is_admin'=>'boolean','admin_active'=>'boolean','admin_auth_version'=>'integer']; protected $guarded=['id']; protected $hidden=['password','remember_token']; }
