<?php
namespace App\Services;
use App\Models\Entry;
use Illuminate\Support\Facades\DB;
class ContentReview {
 public function check(Entry $entry):string {
  $url=$entry->url;
  try{$status=PublicationGuard::invalid($url,$entry->title)?'placeholder':app(LinkChecker::class)->check($url);}catch(\Throwable $e){$status='check_error';}
  DB::transaction(function()use($entry,$url,$status){$current=Entry::lockForUpdate()->find($entry->id);if(!$current||$current->url!==$url)return;
   $failures=$status==='not_found'?$current->link_failures+1:0;
   $values=['link_status'=>$status,'link_checked_at'=>now(),'link_failures'=>$failures];
   if($current->status==='published'&&($status==='placeholder'||($failures>=3&&config('obm.auto_unpublish_broken',false)))){$values['status']='pending';AdminActivity::record('auto_unpublish','entry',$current->id,['reason'=>$status]);}
   $current->update($values);
  });return $status;
 }
}
