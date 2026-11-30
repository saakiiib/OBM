<?php
namespace App\Models;
class Entry extends \Illuminate\Database\Eloquent\Model { protected $casts = ["source_published_at"=>"datetime","details"=>"array","deadline"=>"datetime","event_start"=>"datetime","expires_at"=>"datetime","verified_at"=>"datetime"]; protected $hidden = ["editorial_note"]; protected $guarded = ["id"]; }
