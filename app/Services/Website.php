<?php namespace App\Services;
use Illuminate\Support\Facades\DB;
class Website {
 public static function defaults():array{return ['hero_title'=>'Bangla News, Jobs, Scholarships & Bangladesh Resources','hero_description'=>'News, education, careers, scholarships, public services and Bengali communities worldwide.','relaunch'=> (bool)config('seo.relaunch_banner'),'promotion_enabled'=>true,'promotion_title'=>'Tools for everyday life and business','promotion_label'=>'House advertisement · Our products','products'=>config('advertising.products')];}
 public static function settings():array {return array_replace(self::defaults(),DB::table('website_settings')->where('key','not like','guide:%')->pluck('value','key')->map(fn($v)=>json_decode($v,true))->all());}
}