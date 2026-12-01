<?php
namespace App\Services;
use App\Models\{Entry,MediaGroup,Category};
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MediaDirectory {
 public static function groups(){return MediaGroup::where('enabled',true)->orderBy('sort_order')->orderBy('id')->get();}
 public static function query(?MediaGroup $group=null){
  $q=PortalController::active()->where('type','directory')->whereNotNull('url');
  return $q->whereHas('mediaGroups',fn($g)=>$g->where('media_groups.enabled',true)->when($group,fn($x)=>$x->where('media_groups.id',$group->id)));
 }
 public static function eligible(?MediaGroup $group=null):bool {return self::query($group)->whereNotNull('summary')->whereRaw("TRIM(summary) <> ''")->exists();}
 public static function order($query){return $query->orderBy('title')->orderBy('id');}
 public static function normalizeUrl(string $url):string {
  $p=parse_url(trim($url));if(!$p||empty($p['host']))return '';
  $host=preg_replace('/^www\./i','',strtolower(rtrim($p['host'],'.')));
  $port=isset($p['port'])&&!in_array($p['port'],[80,443],true)?':'.$p['port']:'';
  return $host.$port.rtrim($p['path']??'','/').(!empty($p['query'])?'?'.$p['query']:'');
 }
 public static function lockWrites():void {MediaGroup::orderBy('id')->lockForUpdate()->first();}
 public static function urlIndex():array {$index=[];foreach(Entry::where('type','directory')->select(['id','url'])->cursor() as $entry){$key=self::normalizeUrl($entry->url);if($key!=='')$index[$key]=$entry->id;}return $index;}
 public static function duplicate(string $url,?int $except=null):?Entry {
  $key=self::normalizeUrl($url);if($key==='')return null;
  foreach(Entry::where('type','directory')->when($except,fn($q)=>$q->where('id','!=',$except))->select(['id','url','slug','title','type'])->cursor() as $entry)if(self::normalizeUrl($entry->url)===$key)return $entry;
  return null;
 }
 // Candidate import is opt-in and never changes existing content or publishes an unreviewed source.
 public static function importCandidates():array {
  $rows=json_decode(file_get_contents(database_path('media-v15.json')),true,512,JSON_THROW_ON_ERROR);
  $groups=MediaGroup::pluck('id','slug');$category=Category::where('slug','news-media')->firstOrFail();
  $created=$matched=$skipped=0;
  DB::transaction(function()use($rows,$groups,$category,&$created,&$matched,&$skipped){
   self::lockWrites();$known=self::urlIndex();
   foreach($rows as $r){if(PublicationGuard::invalid($r['url'],$r['title'])){$skipped++;continue;}
    $key=self::normalizeUrl($r['url']);$entry=Entry::where('slug',$r['slug'])->first()??(isset($known[$key])?Entry::find($known[$key]):null);
    if($entry){if($entry->type!=='directory'){$skipped++;continue;}if(!$entry->mediaGroups()->exists())$entry->mediaGroups()->syncWithoutDetaching(collect($r['groups'])->map(fn($g)=>$groups[$g]??null)->filter()->all());$matched++;continue;}
    $entry=Entry::create(['type'=>'directory','slug'=>$r['slug'],'fingerprint'=>hash('sha256','v15-candidate:'.$r['slug']),'title'=>$r['title'],'title_bn'=>$r['title_bn']??null,'summary'=>$r['summary'],'url'=>$r['url'],'category'=>$category->name,'country'=>$r['country'],'city'=>$r['city']??null,'status'=>'pending','details'=>['subcategory'=>$r['kind']??'Newspaper','media_language'=>$r['language']??'','media_region'=>$r['region']??'','verification'=>'V15 candidate; verify official website and editorial summary before publishing']]);
    $entry->mediaGroups()->sync(collect($r['groups'])->map(fn($g)=>$groups[$g]??null)->filter()->all());$known[$key]=$entry->id;$created++;
   }
  });return compact('created','matched','skipped');
 }
}
