<?php
namespace App\Services;
use App\Models\{Category,Entry};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class DirectoryV15 {
 public const GROUPS=[
 'bangla'=>['Bangla News',['bangla-news','news-media']],
 'english'=>['English News',['english-news']],
 'regional'=>['Regional Bangladesh',['regional-bangladesh','regional-news','regional-bangladesh-news','bangladesh-regional-news']],
 'west-bengal'=>['West Bengal',['west-bengal','west-bengal-news','indian-bengali-media','west-bengal-media']],
 'tripura'=>['Tripura',['tripura','tripura-news','tripura-media']],
 'assam'=>['Assam',['assam','assam-news','assam-media']],
 'india-national'=>['India National',['india-national','india-national-news','indian-national-news','india-national-media']],
 'uk'=>['United Kingdom',['united-kingdom','uk-news','uk-media','united-kingdom-news','uk-newspapers']],
 'international'=>['International Bangla',['international-bangla','international-bangla-news','international-news','international-bangla-media']],
 'world'=>['World News',['world-news','world-media']],
 'probashi'=>['Probashi',['probashi-media','probashi-news','probashi']],
 'tv-radio'=>['TV & Radio',['tv-radio','tv-and-radio','broadcast-media','tv-radio-media']],
 'all'=>['All Media',[]]];
 public static function key(string $url): string {
  $p=parse_url($url); if(!$p||empty($p['host']))return '';
  return preg_replace('/^www\./i','',strtolower($p['host'])).(isset($p['port'])?':'.$p['port']:'').rtrim($p['path']??'','/').(isset($p['query'])?'?'.$p['query']:'');
 }
 public static function rows():array {return json_decode(file_get_contents(database_path('directory-v15.json')),true,512,JSON_THROW_ON_ERROR);}
 public static function categorySlugs(string $name):array {
  foreach(self::GROUPS as [$label,$slugs])if($name===$label||in_array(Str::slug($name),$slugs,true))return array_unique(array_merge([Str::slug($name)],$slugs));
  return [Str::slug($name)];
 }
 public function run(bool $dry=true):array {
  return DB::transaction(function()use($dry){
   $stats=['catalog'=>0,'new'=>0,'existing'=>0,'invalid'=>0];$seen=[];$names=[];
   foreach(Entry::select('url','slug','title','type')->cursor() as $e){$key=self::key($e->url);if($key!=='')$seen[$key]=true;if($e->type==='directory')$names[mb_strtolower(trim($e->title))]=true;}
   foreach(self::rows() as $r){$stats['catalog']++;$key=self::key($r['url']);$name=mb_strtolower(trim($r['name']));
    if(!$key||PublicationGuard::invalid($r['url'],$r['name'])){$stats['invalid']++;continue;}
    if(isset($seen[$key])||isset($names[$name])||Entry::where('slug',$r['id'])->exists()||Entry::where('fingerprint',hash('sha256','directory:'.$r['id']))->exists()){$stats['existing']++;continue;}
    $stats['new']++;$seen[$key]=true;$names[$name]=true;if($dry)continue;
    $cat=null;foreach(self::categorySlugs($r['category']) as $slug){$cat=Category::where('slug',$slug)->first();if($cat)break;}
    $cat=$cat??Category::where('name',$r['category'])->first();
    if(!$cat)$cat=Category::create(['name'=>$r['category'],'slug'=>Str::slug($r['category']),'enabled'=>true,'featured'=>false,'sort_order'=>180]);
    Entry::create(['fingerprint'=>hash('sha256','directory:'.$r['id']),'type'=>'directory','slug'=>$r['id'],'title'=>$r['name'],'title_bn'=>$r['title_bn']?:null,'summary'=>'Visit the original website for current information. Directory candidate awaiting editorial review.','category'=>$cat->name,'country'=>$r['country'],'city'=>$r['city']?:null,'url'=>$r['url'],'status'=>'pending','details'=>['subcategory'=>$r['subcategory'],'verification'=>'V15 candidate; verify ownership, current activity and eligibility before publication','research_reference'=>$r['reference']?:null],'editorial_note'=>'V15 directory candidate; verify original destination before publishing.']);
   }return $stats;
  });
 }
}
