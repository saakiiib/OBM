<?php
namespace App\Services;
use App\Models\Source;
class SourceReadiness {
 public static function issues(Source $s):array {
  $errors=[];if(!$s->enabled)$errors[]='Disabled';if(!trim((string)$s->rights_note))$errors[]='Provider permission not recorded';
  if($s->driver==='adzuna'){if(!config('obm.adzuna_id')||!config('obm.adzuna_key'))$errors[]='Adzuna credentials missing';if($s->type!=='job'||!preg_match('/^[a-z]{2}$/D',strtolower((string)$s->country)))$errors[]='Check job type and ISO country code';}
  elseif($s->driver==='ticketmaster'){if(!config('obm.ticketmaster_key'))$errors[]='Ticketmaster credential missing';if($s->type!=='event'||!preg_match('/^[A-Z]{2}$/D',strtoupper((string)$s->country)))$errors[]='Check event type and ISO country code';}
  elseif($s->driver==='rss'){if(parse_url((string)$s->url,PHP_URL_SCHEME)!=='https'||!in_array(parse_url((string)$s->url,PHP_URL_HOST),config('obm.rss_hosts',[]),true))$errors[]='HTTPS RSS host not in allowlist';if(!function_exists('simplexml_load_string'))$errors[]='PHP SimpleXML unavailable';}
  else $errors[]='Unsupported provider';
  if($s->type==='news'&&$s->driver!=='rss')$errors[]='News requires authorised RSS';
  return $errors;
 }
 public static function report():array {return Source::orderBy('type')->orderBy('name')->get()->map(fn($s)=>['id'=>$s->id,'name'=>$s->name,'type'=>$s->type,'enabled'=>(bool)$s->enabled,'issues'=>self::issues($s),'last_attempt'=>$s->last_attempt,'last_success'=>$s->last_success])->all();}
}
