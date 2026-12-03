<?php
namespace App\Services;
use App\Models\{Category,Entry,MediaGroup};
use App\Http\Controllers\RegionalController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MediaCsv {
 public const HEADERS=['title','title_bn','url','groups','country','district','region','city','language','kind','summary'];
 public static function import(string $path,bool $publish=false,bool $attachNonMedia=false):array {
  $handle=fopen($path,'r');if(!$handle)throw new \InvalidArgumentException('Could not read CSV.');
  try{
   $head=fgetcsv($handle,0,',','"','');if($head)$head[0]=preg_replace('/^\xEF\xBB\xBF/','',$head[0]);
   if($head!==self::HEADERS)throw new \InvalidArgumentException('CSV columns must match the downloaded template exactly.');
   $rows=[];$errors=[];$line=1;$max=500;
   $groups=MediaGroup::pluck('id','slug');$names=MediaGroup::all()->mapWithKeys(fn($g)=>[mb_strtolower($g->name)=>$g->slug])->all();$districts=RegionalController::districts();
   while(($cells=fgetcsv($handle,0,',','"',''))!==false){$line++;if($cells===[null])continue;if($line>$max+1)throw new \InvalidArgumentException('Maximum 500 rows per import.');
    if(count($cells)!==count(self::HEADERS)){$errors[]="Row $line: incorrect number of columns.";continue;}
    $r=array_combine(self::HEADERS,array_map(fn($v)=>trim((string)$v),$cells));
    if(!mb_check_encoding(implode('',$r),'UTF-8')){$errors[]="Row $line: invalid UTF-8.";continue;}
    $lengths=['title'=>255,'title_bn'=>255,'url'=>2048,'groups'=>2000,'country'=>100,'district'=>80,'region'=>100,'city'=>100,'summary'=>10000];
    $bad=false;foreach($lengths as $field=>$len)if(mb_strlen($r[$field])>$len){$bad=true;break;}
    if($bad||!$r['title']||!$r['country']||mb_strlen($r['summary'])<20||PublicationGuard::invalid($r['url'],$r['title'])||!in_array($r['language'],['bn','en','both','other'],true)||!in_array($r['kind'],['Newspaper','Online news','TV','Radio','News agency','Other'],true)){$errors[]="Row $line: invalid required fields, URL, summary, language or type.";continue;}
    $slugs=array_values(array_unique(array_filter(array_map(fn($g)=>DirectoryRepair151::alias($names[mb_strtolower(trim($g))]??trim($g)),explode('|',$r['groups'])))));if(!$slugs||count($slugs)>50||array_filter($slugs,fn($slug)=>!isset($groups[$slug]))){$errors[]="Row $line: unknown or missing media category slug.";continue;}
    if($r['district']!==''){if($r['country']!=='Bangladesh'||!isset($districts[$r['district']])){$errors[]="Row $line: invalid Bangladesh district slug.";continue;}$r['city']=$districts[$r['district']]['name'];$r['region']=$districts[$r['district']]['division'];}
    $r['group_ids']=array_map(fn($slug)=>$groups[$slug],$slugs);$rows[]=$r;
   }
  }finally{fclose($handle);}
  $created=0;$duplicates=0;$published=0;$attached=0;$category=Category::where('slug','news-media')->firstOrFail();
  DB::transaction(function()use($rows,$category,$publish,$attachNonMedia,&$created,&$duplicates,&$published,&$attached){MediaDirectory::lockWrites();$known=[];foreach(Entry::where('type','directory')->get(['id','url']) as $item)$known[MediaDirectory::normalizeUrl($item->url)][]=$item->id;foreach($rows as $r){$key=MediaDirectory::normalizeUrl($r['url']);if(isset($known[$key])){$duplicates++;if(count($known[$key])===1){$existing=Entry::find($known[$key][0]);if($existing && ($attachNonMedia||$existing->mediaGroups()->exists()) && !in_array($existing->status,['rejected','archived'],true)){$attached+=count($existing->mediaGroups()->syncWithoutDetaching($r['group_ids'])['attached']);}}continue;}
   $e=Entry::create(['type'=>'directory','slug'=>'media-'.(Str::limit(Str::slug($r['title']),120,'')?:'publisher').'-'.Str::lower(Str::random(8)),'fingerprint'=>hash('sha256','v15-csv:'.Str::uuid()),'title'=>$r['title'],'title_bn'=>$r['title_bn']?:null,'url'=>$r['url'],'summary'=>$r['summary'],'country'=>$r['country'],'city'=>$r['city']?:null,'category'=>$category->name,'status'=>'pending','details'=>['subcategory'=>$r['kind'],'media_language'=>$r['language'],'media_region'=>$r['region']?:null,'media_district'=>$r['district']?:null,'verification'=>'CSV candidate; editorial review pending']]);$e->mediaGroups()->sync($r['group_ids']);$known[$key]=[$e->id];$created++;if($publish && !CataloguePublish152::reason($e)){$e->update(['status'=>'published']);AdminActivity::record('catalogue_publish','entry',$e->id,['from'=>'pending','to'=>'published','editorial_verified'=>false,'origin'=>'file']);$published++;}
  }});return ['created'=>$created,'duplicates'=>$duplicates,'published'=>$published,'assignments_added'=>$attached,'errors'=>$errors];
 }
 public static function write($out,array $row):void {fputcsv($out,array_map(fn($v)=>preg_match('/^[\s]*[=+@-]/u',(string)$v)?"'".$v:(string)$v,$row),',','"','');}
}
