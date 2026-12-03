<?php
namespace App\Services;
use App\Models\{Entry,Category,MediaGroup};
use Illuminate\Support\Facades\DB;

/** Explicit operator-authorised publication of directory links, not editorial verification. */
class CataloguePublish152 {
 public static function reason(Entry $e):?string {
  if($e->type!=='directory'||$e->status!=='pending')return 'Not a pending directory listing';
  if(PublicationGuard::invalid($e->url,$e->title))return 'Invalid URL';
  if($e->expires_at?->isPast()||$e->deadline?->isPast()||$e->event_start?->isPast())return 'Expired';
  if(!Category::where('name',$e->category)->where('enabled',true)->exists())return 'Category missing or disabled';
  if(in_array($e->link_status,['not_found','placeholder','blocked','unsupported'],true))return 'Known invalid or unsupported destination';
  if($e->mediaGroups()->exists()&&!$e->mediaGroups()->where('media_groups.enabled',true)->exists())return 'No enabled media group';
  // Never reverse a human decision or a previous automatic unpublication.
  if(DB::table('admin_activity')->where('subject_id',$e->id)->whereIn('subject_type',['entry','media'])->whereIn('action',['save','status','bulk_status','auto_unpublish','catalogue_publish'])->exists())return 'Previously managed; review manually';
  return null;
 }
 public function run(bool $apply=false,bool $publish=false):array {
  DB::beginTransaction();try{
   // Nested transaction: repair is committed only together with this operation.
   $stats=app(DirectoryRepair151::class)->run(true);
   $keys=[];foreach(DirectoryV15::rows() as $r)$keys[MediaDirectory::normalizeUrl($r['url'])]=true;
   foreach(json_decode(file_get_contents(database_path('media-v15.json')),true,512,JSON_THROW_ON_ERROR) as $r)$keys[MediaDirectory::normalizeUrl($r['url'])]=true;
   $conflictKeys=[];foreach($stats['conflicts'] as $c)if(isset($c['url']))$conflictKeys[MediaDirectory::normalizeUrl($c['url'])]=true;
   $stats['catalogue_unique_urls']=count($keys);$stats['published_now']=0;$stats['publication_skipped']=[];
   if($publish){$rows=Entry::where('type','directory')->where('status','pending')->lockForUpdate()->get();foreach($rows as $e){$key=MediaDirectory::normalizeUrl($e->url);if(!isset($keys[$key]))continue;
    $reason=isset($conflictKeys[$key])?'Catalogue match conflict':self::reason($e);
    if($reason){$stats['publication_skipped'][]=['id'=>$e->id,'title'=>$e->title,'reason'=>$reason];continue;}
    $e->update(['status'=>'published']); // deliberately do not set verified_at
    AdminActivity::record('catalogue_publish','entry',$e->id,['from'=>'pending','to'=>'published','editorial_verified'=>false]);$stats['published_now']++;
   }}
   foreach(MediaGroup::orderBy('sort_order')->get() as $g)$stats['groups'][$g->slug]=['total'=>$g->entries()->count(),'pending'=>$g->entries()->where('status','pending')->count(),'published'=>$g->entries()->where('status','published')->count(),'visible'=>MediaDirectory::query($g)->count()];
   $stats['visible_media_total']=MediaDirectory::query()->count();$stats['visible_directory_total']=\App\Http\Controllers\PortalController::active()->where('type','directory')->count();
   if($apply)DB::commit();else DB::rollBack();return $stats;
  }catch(\Throwable $e){DB::rollBack();throw $e;}
 }
}
