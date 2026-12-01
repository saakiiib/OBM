<?php
namespace App\Models;
class MediaGroup extends \Illuminate\Database\Eloquent\Model {
 protected $guarded=['id'];
 protected $casts=['enabled'=>'boolean','show_home'=>'boolean','sort_order'=>'integer'];
 public function entries(){return $this->belongsToMany(Entry::class,'entry_media_group');}
}
