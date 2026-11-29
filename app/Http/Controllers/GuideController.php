<?php
namespace App\Http\Controllers;
class GuideController {
 public static function guides(): array {$base=json_decode(file_get_contents(resource_path('editorial/guides.json')),true,512,JSON_THROW_ON_ERROR);$overrides=\Illuminate\Support\Facades\DB::table('website_settings')->where('key','like','guide:%')->pluck('value','key');foreach($overrides as $key=>$value){[, $slug,$lang]=explode(':',$key);if(isset($base[$slug][$lang]))$base[$slug][$lang]=array_replace($base[$slug][$lang],json_decode($value,true,512,JSON_THROW_ON_ERROR));}return $base;}
 public static function paths(): array { $paths=['/guides','/bn/guides','/about','/bn/about'];foreach(array_keys(self::guides()) as $slug){$paths[]='/guides/'.$slug;$paths[]='/bn/guides/'.$slug;}return $paths; }
 public function index(){ $lang=request()->is('bn/*')?'bn':'en';return view('guides.index',['guides'=>self::guides(),'lang'=>$lang]); }
 public function show(string $slug){$guide=self::guides()[$slug]??null;abort_unless($guide,404);$lang=request()->is('bn/*')?'bn':'en';return view('guides.show',['guide'=>$guide[$lang],'slug'=>$slug,'lang'=>$lang]);}
 public function about(){return view('guides.about',['lang'=>request()->is('bn/*')?'bn':'en']);}
}
