<?php namespace App\Services;
use App\Models\{Category,Entry,Source};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class DirectoryExpansion {
 public function run(bool $publish=false): int {
 $rows=json_decode(file_get_contents(database_path('directory-v7.json')),true,512,JSON_THROW_ON_ERROR);
 return DB::transaction(function() use($rows,$publish){$count=0;
 foreach($rows as $r){$c=Category::where('name',$r['category'])->first()??Category::where('slug',Str::slug($r['category']))->first();if(!$c)$c=Category::create(['name'=>$r['category'],'slug'=>Str::slug($r['category']),'enabled'=>true,'featured'=>false,'sort_order'=>150]);
 if(Entry::where('slug',$r['id'])->orWhere('url',$r['website'])->exists())continue;
 Entry::create(['fingerprint'=>hash('sha256','directory:'.$r['id']),'type'=>'directory','slug'=>$r['id'],'title'=>$r['name'],'summary'=>$r['description'],'category'=>$c->name,'country'=>$r['country'],'city'=>$r['district']?:null,'url'=>$r['website'],'status'=>$publish?'published':'pending','details'=>['subcategory'=>$r['subcategory'],'verification'=>'Candidate; editorial review pending']]);$count++;}
 foreach(['gb','us','ca','au','de','fr','nl','it','in'] as $country)Source::firstOrCreate(['name'=>'Adzuna '.strtoupper($country)],['driver'=>'adzuna','type'=>'job','url'=>'https://developer.adzuna.com/','country'=>$country,'enabled'=>false,'interval_minutes'=>180]);
 foreach(['GB','FR','DE','IT','ES','NL','AE','SA','QA','US','CA'] as $country)Source::firstOrCreate(['name'=>'Ticketmaster Bengali '.$country],['driver'=>'ticketmaster','type'=>'event','url'=>'https://developer.ticketmaster.com/','country'=>$country,'enabled'=>false,'interval_minutes'=>360]);
 return $count;});
 }
}
