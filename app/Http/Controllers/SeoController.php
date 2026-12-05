<?php
namespace App\Http\Controllers;
use App\Services\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SeoController {
 public function index(){return view('admin.seo',['pages'=>DB::table('seo_pages')->orderBy('path')->paginate(30),'quality'=>['Published entries'=>PortalController::active()->count(),'Published entries missing summaries'=>PortalController::active()->where(fn($q)=>$q->whereNull('summary')->orWhereRaw("TRIM(summary) = ''"))->count(),'Manual noindex overrides'=>DB::table('seo_pages')->where('noindex',true)->count(),'Published directory entries awaiting verification'=>PortalController::active()->where('type','directory')->whereNull('verified_at')->count()]]);}
 public function save(Request $r){$d=$r->validate(['path'=>['required','string','max:190','regex:~^/(?:[a-z0-9-]+/)*[a-z0-9-]*$~D'],'title'=>'nullable|string|max:180','description'=>'nullable|string|max:320','noindex'=>'nullable|boolean']);abort_if(preg_match('~^/admin(?:/|$)~',$d['path']),422);DB::table('seo_pages')->updateOrInsert(['path'=>$d['path']],['title'=>$d['title']??null,'description'=>$d['description']??null,'noindex'=>$r->boolean('noindex'),'updated_at'=>now()]);return back()->with('success','SEO settings saved.');}
 public function remove(int $id){DB::table('seo_pages')->where('id',$id)->delete();return back()->with('success','Default SEO restored.');}
 public function sitemap(string $section='index'){
 $sections=['pages','categories','directory','jobs','scholarships','events'];
 $xml='<?xml version="1.0" encoding="UTF-8"?>';$escape=fn($v)=>htmlspecialchars($v,ENT_XML1|ENT_QUOTES,'UTF-8');
 if($section==='index'){$xml.='<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';foreach($sections as $s)$xml.='<sitemap><loc>'.$escape(Seo::url('/sitemap-'.$s.'.xml')).'</loc></sitemap>';return response($xml.'</sitemapindex>',200,['Content-Type'=>'application/xml']);}
 abort_unless(in_array($section,$sections,true),404);
 $blocked=DB::table('seo_pages')->where('noindex',true)->pluck('path')->flip();
 $xml.='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';$add=function($path,$date=null)use(&$xml,$escape,$blocked){if(isset($blocked[$path]))return;$xml.='<url><loc>'.$escape(Seo::url($path)).'</loc>'.($date?'<lastmod>'.$escape($date->toAtomString()).'</lastmod>':'').'</url>';};
 $active=PortalController::active();
 if($section==='pages'){foreach(['/','/categories','/districts','/probashi','/embassies','/emergency.html','/privacy.html','/bangla.html',...GuideController::paths()] as $p)$add($p);if(NewsController::query()->exists())$add('/live-news');if(\App\Services\MediaDirectory::eligible())$add('/media-directory');foreach(RegionalController::districts() as $slug=>$d)if((clone $active)->where('type','directory')->whereIn('country',['Bangladesh','BD'])->whereIn('city',RegionalController::districtAliases($slug,$d))->exists())$add('/districts/'.$slug);foreach(RegionalController::countries() as $slug=>$c)if((clone $active)->where('type','directory')->whereIn('country',$c)->exists())$add('/probashi/'.$slug);}
 elseif($section==='categories'){foreach(\App\Models\Category::where('enabled',true)->get() as $c)if((clone $active)->where('type','directory')->where('category',$c->name)->exists())$add('/categories/'.$c->slug);}
 else{$type=['directory'=>'directory','jobs'=>'job','scholarships'=>'scholarship','events'=>'event'][$section];$q=(clone $active)->where('type',$type);if($q->exists()|| (in_array($type,['job','scholarship'],true)&&(clone $active)->where('type','directory')->whereNotNull('url')->whereIn('category',\App\Models\Category::where('enabled',true)->where('slug',$type==='job'?'jobs':'scholarship-providers')->select('name'))->exists()))$add('/opportunities/'.$type);if($type==='directory')$q->whereNotNull('verified_at');$q->whereNotNull('summary')->whereRaw("TRIM(summary) <> ''");foreach($q->orderBy('id')->cursor() as $e)if(Seo::entryContentIndexable($e))$add('/entry/'.$e->slug,$e->updated_at);}
 return response($xml.'</urlset>',200,['Content-Type'=>'application/xml']);
 }
}
