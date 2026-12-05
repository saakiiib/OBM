<?php
namespace App\Services;
use App\Http\Controllers\{PortalController,RegionalController};

/** Request-local snapshot: counts distinct normalized URLs, never pending entries. */
class ResourceCounts {
 public static function snapshot(): array {
  $request=request(); if($request->attributes->has('obm.v17.counts'))return $request->attributes->get('obm.v17.counts');
  $query=PortalController::active()->where('type','directory')->whereNotNull('url')->select(['id','title','url','category','country','city','details'])->with(['mediaGroups'=>fn($q)=>$q->where('media_groups.enabled',true)]);
  $result=self::summarize($query->lazyById(500),RegionalController::districts(),RegionalController::countries());
  $request->attributes->set('obm.v17.counts',$result);return $result;
 }
 /** Only pass entries selected by the public directory visibility query. */
 public static function summarize(iterable $rows,array $districtDefinitions,array $countryDefinitions):array {
  $sets=['total'=>[],'media'=>[],'universities'=>[],'public'=>[],'private'=>[]];$categories=$groups=$districts=$countries=[];
  $districtMap=[];foreach( $districtDefinitions as $slug=>$d)foreach(RegionalController::districtAliases($slug,$d) as $alias)$districtMap[strtolower($alias)]=$slug;
  $countryMap=[];foreach($countryDefinitions as $slug=>$aliases)foreach($aliases as $alias)$countryMap[strtolower($alias)]=$slug;
  foreach($rows as $e){
   if(PublicationGuard::invalid((string)$e->url,(string)$e->title))continue;
   $key=MediaDirectory::normalizeUrl($e->url);if($key==='')continue;
   $sets['total'][$key]=true;$categories[(string)$e->category][$key]=true;
   foreach($e->mediaGroups as $g){$groups[$g->slug][$key]=true;$sets['media'][$key]=true;}
   $sub=strtolower(trim((string)($e->details['subcategory']??'')));
   if(in_array($sub,['public university','private university','university','international university','medical university','medical university / hospital'],true)){$sets['universities'][$key]=true;if($sub==='public university')$sets['public'][$key]=true;if($sub==='private university')$sets['private'][$key]=true;}
   $country=strtolower(trim((string)$e->country));$city=strtolower(trim((string)$e->city));
   if(in_array($country,['bangladesh','bd'],true)&&isset($districtMap[$city]))$districts[$districtMap[$city]][$key]=true;
   if(isset($countryMap[$country]))$countries[$countryMap[$country]][$key]=true;
  }
  return array_map('count',$sets)+['categories'=>array_map('count',$categories),'groups'=>array_map('count',$groups),'districts'=>array_map('count',$districts),'countries'=>array_map('count',$countries),'district_total'=>count($districtDefinitions)];
 }
 public static function group(array $counts,string $key):int{return $key==='all'?$counts['media']:($counts['groups'][DirectoryRepair151::alias($key)]??0);}
}
