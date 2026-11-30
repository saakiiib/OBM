<?php
namespace App\Services;
class PublicationGuard {
 public static function invalid(string $url,string $title=''): bool {
  $p=parse_url($url); $host=strtolower(rtrim($p['host']??'','.'));
  if(!filter_var($url,FILTER_VALIDATE_URL)||!in_array($p['scheme']??'',['https','http'],true)||isset($p['user'])||isset($p['pass'])||!str_contains($host,'.')||filter_var($host,FILTER_VALIDATE_IP))return true;
  foreach(['example.com','example.org','example.net','example','invalid','test','localhost','local'] as $domain)if($host===$domain||str_ends_with($host,'.'.$domain))return true;
  return self::looksLikeSample($title);
 }

 public static function looksLikeSample(string $title,string $slug=''): bool {
  $text=trim($title.' '.$slug);
  if(preg_match('/\b(sample|dummy|placeholder|lorem ipsum)\b/i',$text)===1)return true;
  return preg_match('/(?:^|[\s\-_])test[\s\-_](?:job|listing|entry|event|scholarship|profile)(?:[\s\-_]|$)/i',$text)===1;
 }
}
