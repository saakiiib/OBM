<?php
namespace App\Services;
class FeedFetcher {
 public function fetch(string $url): string {
  $p=parse_url($url);$host=$p['host']??'';
  if(($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||($p['port']??443)!==443||!in_array($host,config('obm.rss_hosts',[]),true)||!preg_match('/^[a-z0-9.-]+$/iD',$host))throw new \RuntimeException('Feed URL blocked');
  $ips=gethostbynamel($host);if(!$ips)throw new \RuntimeException('DNS failed');
  foreach($ips as $ip)if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE))throw new \RuntimeException('Nonpublic address');
  $body='';$c=curl_init($url);curl_setopt_array($c,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[$host.':443:'.$ips[0]],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'OBM-FeedReader/1.0',CURLOPT_WRITEFUNCTION=>function($c,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>2000000)return 0;$body.=$chunk;return strlen($chunk);}]);
  $ok=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);if($ok===false||$code<200||$code>=300)throw new \RuntimeException('Feed request failed');if(stripos($body,'<!DOCTYPE')!==false)throw new \RuntimeException('DTD blocked');return $body;
 }
}
