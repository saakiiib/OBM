<?php
namespace App\Services;
use App\Models\{Entry,Category};
class ReviewPolicy151 {
 public static function reason(Entry $e,bool $confirmed=false):?string {
  if(PublicationGuard::invalid($e->url,$e->title))return 'Invalid or placeholder URL';
  if($e->expires_at?->isPast()||$e->deadline?->isPast()||$e->event_start?->isPast())return 'Expired dates';
  if($e->type==='directory'&&!Category::where('name',$e->category)->where('enabled',true)->exists())return 'Directory category missing or disabled';
  if(in_array($e->link_status,['not_found','placeholder'],true))return 'Correct the invalid destination and check again';
  if($e->type==='directory'&&!$e->verified_at&&!$confirmed)return 'Editorial review required';
  if($e->link_status!=='reachable'&&!$confirmed)return 'Link check or explicit manual confirmation required';
  return null;
 }
}
