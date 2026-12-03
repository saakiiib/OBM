<?php
namespace App\Services;
use App\Models\{Entry,Category,MediaGroup};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class DirectoryRepair151 {
 public static function alias(string $slug):string{return ['india-national'=>'india','world'=>'world-news'][$slug]??$slug;}
 public static function categoryGroups(string $category,string $sub=''):array {
  $slug=Str::slug($category);
  if($slug==='news-and-media')$slug='news-media';
  if($slug==='news-media')return preg_match('/tv|radio|television|broadcast/i',$sub)?['tv-radio']:(stripos($sub,'english')!==false?['english']:['bangla']);
  foreach(DirectoryV15::GROUPS as $key=>[$label,$aliases])if($slug===Str::slug($label)||in_array($slug,$aliases,true))return $key==='all'?[]:[self::alias($key)];
  return [];
 }
 public function run(bool $apply=false):array {
  $stats=['directory_catalog'=>0,'media_catalog'=>0,'created_pending'=>0,'matched'=>0,'invalid'=>0,'conflicts'=>[],'assignments_added'=>0,'categories_repaired'=>0,'category_issues'=>[]];
  DB::beginTransaction();try{
   MediaDirectory::lockWrites();$groups=MediaGroup::pluck('id','slug');$national=Category::where('slug','news-media')->firstOrFail();
   $rows=[];foreach(DirectoryV15::rows() as $r){$stats['directory_catalog']++;$rows[]=['slug'=>$r['id'],'title'=>$r['name'],'title_bn'=>$r['title_bn'],'url'=>$r['url'],'category'=>$r['category'],'country'=>$r['country'],'city'=>$r['city'],'kind'=>$r['subcategory'],'groups'=>self::categoryGroups($r['category'],$r['subcategory']),'summary'=>'Visit the original website for current information.','reference'=>$r['reference']??null];}
   foreach(json_decode(file_get_contents(database_path('media-v15.json')),true,512,JSON_THROW_ON_ERROR) as $r){$stats['media_catalog']++;$rows[]=$r+['category'=>$national->name];}
   $byUrl=[];$bySlug=[];$byName=[];foreach(Entry::where('type','directory')->get() as $e){$byUrl[MediaDirectory::normalizeUrl($e->url)][]=$e;$bySlug[$e->slug]=$e;$byName[mb_strtolower(trim($e->title))][]=$e;}
   foreach($rows as $r){$key=MediaDirectory::normalizeUrl($r['url']);if(!$key||PublicationGuard::invalid($r['url'],$r['title'])){$stats['invalid']++;continue;}
    $matches=$byUrl[$key]??[];$slugMatch=$bySlug[$r['slug']]??null;$name=mb_strtolower(trim($r['title']));
    if(count($matches)>1||($slugMatch&&(!$matches||$slugMatch->id!==$matches[0]->id))||(!$matches&&!empty($byName[$name]))){$stats['conflicts'][]=['title'=>$r['title'],'url'=>$r['url'],'reason'=>'Ambiguous existing URL, slug or title; manual review'];continue;}
    $e=$matches[0]??null;
    if(!$e){$cat=null;foreach(DirectoryV15::categorySlugs($r['category']) as $s){$cat=Category::where('slug',$s)->first();if($cat)break;}$cat??=Category::where('name',$r['category'])->first();if(!$cat)$cat=Category::create(['name'=>$r['category'],'slug'=>Str::slug($r['category']),'enabled'=>true,'featured'=>false,'sort_order'=>180]);
     if(Entry::where('slug',$r['slug'])->exists()){$stats['conflicts'][]=['title'=>$r['title'],'url'=>$r['url'],'reason'=>'Slug already used by another record'];continue;}
     $e=Entry::create(['slug'=>$r['slug'],'fingerprint'=>hash('sha256','v151:'.$key),'type'=>'directory','title'=>$r['title'],'title_bn'=>$r['title_bn']??null,'summary'=>$r['summary'],'url'=>$r['url'],'category'=>$cat->name,'country'=>$r['country'],'city'=>$r['city']??null,'status'=>'pending','details'=>['subcategory'=>$r['kind']??'Newspaper','research_reference'=>$r['reference']??null],'editorial_note'=>'V15.1 candidate: verify official source before publication.']);$byUrl[$key]=[$e];$bySlug[$e->slug]=$e;$byName[$name]=[$e];$stats['created_pending']++;
    }else { $stats['matched']++;
     // Restore a missing category reference only when a single known, enabled catalogue category exists. Never re-enable a disabled category.
     if($e->category!==null&&!Category::where('name',$e->category)->exists()){
      $target=Category::where('name',$r['category'])->where('enabled',true)->first();
      if(!$target)foreach(DirectoryV15::categorySlugs($r['category']) as $slug){$target=Category::where('slug',$slug)->where('enabled',true)->first();if($target)break;}
      if($target){$e->update(['category'=>$target->name]);$stats['categories_repaired']++;}
     }
    }
    // Only add catalogue memberships; preserve existing memberships and publication decisions.
    $ids=[];foreach($r['groups'] as $g){$id=$groups[self::alias($g)]??null;if($id)$ids[]=$id;}
    if($ids)$stats['assignments_added']+=count($e->mediaGroups()->syncWithoutDetaching(array_unique($ids))['attached']);
   }
   // Assign legacy records with no explicit membership. Never override an existing assignment.
   foreach(Entry::where('type','directory')->whereDoesntHave('mediaGroups')->cursor() as $e){$ids=[];foreach(self::categoryGroups((string)$e->category,$e->details['subcategory']??'') as $g)if(isset($groups[$g]))$ids[]=$groups[$g];if($ids)$stats['assignments_added']+=count($e->mediaGroups()->syncWithoutDetaching($ids)['attached']);}
   foreach(Entry::where('type','directory')->where('status','published')->whereNotNull('category')->whereNotIn('category',Category::where('enabled',true)->select('name'))->get(['id','title','category']) as $e)$stats['category_issues'][]=$e->toArray();
   $stats['groups']=[];foreach(MediaGroup::orderBy('sort_order')->get() as $g)$stats['groups'][$g->slug]=['total'=>$g->entries()->count(),'pending'=>$g->entries()->where('status','pending')->count(),'published'=>$g->entries()->where('status','published')->count(),'visible'=>MediaDirectory::query($g)->count()];
   if($apply)DB::commit();else DB::rollBack();return $stats;
  }catch(\Throwable $e){DB::rollBack();throw $e;}
 }
}
