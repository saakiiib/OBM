<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class Seo {
 public static function configuredCorrectly():bool{return rtrim((string)config('app.url'),'/')==='https://onlinebanglamedia.com';}
 public static function url(string $path='/'): string {$base=(app()->environment('production')||in_array(request()->getHost(),['onlinebanglamedia.com','www.onlinebanglamedia.com'],true))?'https://onlinebanglamedia.com':rtrim((string)config('app.url'),'/');return $base.'/'.ltrim($path,'/');}
 public static function settings(string $path): array {if(!Schema::hasTable('seo_pages'))return [];return (array)(DB::table('seo_pages')->where('path',$path)->first()??[]);}
 public static function meta(string $title,string $description,string $robots): array {
 $r=request();$path='/'.ltrim($r->path(),'/');$s=self::settings($path);
 $filtered=count(array_diff(array_keys($r->query()),['page']))>0;
 $page=filter_var($r->query('page',1),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
 $canonical=self::url($path);if(!$filtered && $page>1)$canonical.='?page='.$page;
 if($r->is('admin','admin/*'))$robots='noindex,nofollow';
 if(!$r->is('admin','admin/*') && ($filtered||$page===false||!empty($s['noindex'])))$robots='noindex,follow';
 return ['title'=>($s['title']??null)?:$title,'description'=>($s['description']??null)?:($description?:'Explore Bengali resources worldwide on Online Bangla Media.'),'robots'=>$robots,'canonical'=>$canonical];
 }
}
