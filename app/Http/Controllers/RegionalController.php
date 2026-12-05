<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class RegionalController {
 public static function districts(): array {return json_decode(file_get_contents(database_path('districts.json')),true,512,JSON_THROW_ON_ERROR);}
 public static function countries(): array {return ['uk'=>['United Kingdom','UK','GB'],'usa'=>['United States','USA','US'],'canada'=>['Canada','CA'],'italy'=>['Italy','IT'],'germany'=>['Germany','DE'],'france'=>['France','FR'],'spain'=>['Spain','ES'],'saudi-arabia'=>['Saudi Arabia','SA'],'uae'=>['United Arab Emirates','UAE','AE'],'qatar'=>['Qatar','QA'],'malaysia'=>['Malaysia','MY'],'australia'=>['Australia','AU']];}
 public static function districtAliases(string $slug,array $d): array {$extra=['chattogram'=>['Chittagong'],'cumilla'=>['Comilla'],'bogura'=>['Bogra'],'jashore'=>['Jessore'],'barishal'=>['Barisal']];return array_merge([$d['name']],$extra[$slug]??[]);}
 public function districtsIndex(){return view('regional-index',['items'=>collect(self::districts())->groupBy('division',true),'kind'=>'districts']);}
 public function district(string $slug){$d=self::districts()[$slug]??null;abort_unless($d,404);$aliases=self::districtAliases($slug,$d);$q=PortalController::active()->where('type','directory')->whereIn('country',['Bangladesh','BD'])->whereIn('city',$aliases);return view('regional-detail',['name'=>$d['name'],'bn'=>$d['bn'],'subtitle'=>$d['division'].' Division','kind'=>'districts','entries'=>\App\Services\Seo::page($q->orderBy('title')->orderBy('id')->paginate(24)->withQueryString()),'official'=>$d['official']]);}
 public function probashiIndex(){return view('regional-index',['items'=>collect(['Worldwide'=>collect(self::countries())->map(fn($c)=>['name'=>$c[0]])]),'kind'=>'probashi']);}
 public function probashi(string $slug){$c=self::countries()[$slug]??null;abort_unless($c,404);$q=PortalController::active()->where('type','directory')->whereIn('country',$c);return view('regional-detail',['name'=>$c[0],'bn'=>null,'subtitle'=>'Bengali communities abroad','kind'=>'probashi','entries'=>\App\Services\Seo::page($q->orderBy('title')->orderBy('id')->paginate(24)->withQueryString()),'official'=>'https://mofa.gov.bd/']);}
}
