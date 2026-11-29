<?php namespace App\Services;
use App\Models\{Source,Entry};
use Illuminate\Support\Facades\Http;
use Illuminate\Support\{Str,Carbon};
class Importer {
 private function canPublish(Source $s,array $x):bool {
 if(!$s->enabled||!$s->auto_publish||!trim((string)$s->rights_note)||!in_array($s->type,['job','scholarship'],true)||!trim(strip_tags((string)($x['summary']??''))))return false;
 if(parse_url($x['url'],PHP_URL_SCHEME)!=='https')return false;
 foreach(['deadline','expires_at','event_start'] as $field)if(!empty($x[$field])&&$x[$field]->isPast())return false;
 return $s->type==='job'||(!empty($x['deadline'])&&$x['deadline']->isFuture());
 }
 private function date($value): ?Carbon {if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}/',$value))return null;try{return Carbon::parse($value)->utc();}catch(\Throwable $e){return null;}}
 public function run(Source $s): int {
 $items=[];
 if(in_array($s->type,['job','scholarship','news','event'],true)&&!trim((string)$s->rights_note))throw new \RuntimeException('Provider permission not recorded');
 if($s->type==='news' && ($s->driver!=='rss'||!trim((string)$s->rights_note)))throw new \RuntimeException('News redistribution permission not recorded');
 if($s->driver==='adzuna'){
 if($s->type!=='job'||!config('obm.adzuna_id')||!config('obm.adzuna_key'))throw new \RuntimeException('Invalid Adzuna configuration');
 $country=strtolower($s->country??'');if(!preg_match('/^[a-z]{2}$/D',$country))throw new \RuntimeException('Invalid country');
 for($page=1;$page<=max(1,min(3,(int)$s->pages));$page++){ $params=['app_id'=>config('obm.adzuna_id'),'app_key'=>config('obm.adzuna_key'),'results_per_page'=>50];if(trim((string)$s->keywords)!=='')$params['what']=$s->keywords;$response=Http::timeout(20)->withoutRedirecting()->get('https://api.adzuna.com/v1/api/jobs/'.$country.'/search/'.$page,$params)->throw();
 foreach($response->json('results',[]) as $x)$items[]=['title'=>$x['title']??'','url'=>$x['redirect_url']??'','summary'=>$x['description']??'','city'=>$x['location']['display_name']??null,'details'=>['company'=>$x['company']['display_name']??null,'salary_min'=>$x['salary_min']??null,'salary_max'=>$x['salary_max']??null],'expires_at'=>now()->addDays(14)];if(count($response->json('results',[]))<50)break;}
 }elseif($s->driver==='ticketmaster'){
 if($s->type!=='event'||!config('obm.ticketmaster_key')||!preg_match('/^[A-Z]{2}$/D',strtoupper($s->country??'')))throw new \RuntimeException('Invalid Ticketmaster configuration');
 foreach(['Bengali','Bangla','Bangladesh'] as $keyword){$res=Http::timeout(20)->withoutRedirecting()->get('https://app.ticketmaster.com/discovery/v2/events.json',['apikey'=>config('obm.ticketmaster_key'),'countryCode'=>strtoupper($s->country),'keyword'=>$keyword,'size'=>40])->throw();
 foreach($res->json('_embedded.events',[]) as $x){if(($x['dates']['status']['code']??'')!=='onsale'&&($x['dates']['status']['code']??'')!=='offsale')continue;$start=$this->date($x['dates']['start']['dateTime']??null);if(!$start||$start->isPast())continue;$items[]=['title'=>$x['name']??'','url'=>$x['url']??'','summary'=>$x['info']??'','city'=>$x['_embedded']['venues'][0]['city']['name']??null,'event_start'=>$start,'details'=>['venue'=>$x['_embedded']['venues'][0]['name']??null]];}}
 }elseif($s->driver==='rss'){
 $host=parse_url($s->url,PHP_URL_HOST);if(parse_url($s->url,PHP_URL_SCHEME)!=='https'||!in_array($host,config('obm.rss_hosts',[]),true)||parse_url($s->url,PHP_URL_USER)||parse_url($s->url,PHP_URL_PASS))throw new \RuntimeException('RSS host not allowlisted');
 $body=app(FeedFetcher::class)->fetch($s->url);$xml=simplexml_load_string($body,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);if(!$xml)throw new \RuntimeException('Invalid XML');
 foreach($xml->channel->item??$xml->entry??[] as $x){$link=(string)$x->link;if(!$link)$link=(string)$x->link['href']; $published=null;try{$raw=(string)($x->pubDate??$x->published??$x->updated??'');if($raw!=='')$published=Carbon::parse($raw)->utc();}catch(\Throwable $ignored){}
 $items[]=['source_published_at'=>$published,'title'=>(string)$x->title,'url'=>$link,'summary'=>(string)($x->description??$x->summary??''),'deadline'=>$this->date((string)($x->deadline??'')),'event_start'=>$this->date((string)($x->event_start??''))];if(count($items)>=100)break;}
 }else throw new \RuntimeException('Unsupported driver');
 $count=0;$seen=[];foreach($items as $x){if(PublicationGuard::invalid($x['url'],$x['title'])||!filter_var($x['url'],FILTER_VALIDATE_URL)||strlen($x['url'])>2048||!in_array(parse_url($x['url'],PHP_URL_SCHEME),['http','https'],true)||!trim($x['title']))continue;
 if($s->type==='news'&&(!($x['source_published_at']??null)||$x['source_published_at']->isFuture()))continue;
 $fp=hash('sha256',$s->type.'|'.$x['url']);if(isset($seen[$fp]))continue;$seen[$fp]=true;$e=Entry::where('type',$s->type)->where('url',$x['url'])->orderByRaw("CASE WHEN status IN ('rejected','archived') THEN 0 ELSE 1 END")->first()??Entry::firstOrNew(['fingerprint'=>$fp]);
 if(!$e->exists){$e->fill(['source_id'=>$s->id,'type'=>$s->type,'slug'=>Str::limit(Str::slug(strip_tags($x['title'])),150,'').'-'.substr($fp,0,16),'title'=>Str::limit(strip_tags($x['title']),250,''),'source_published_at'=>$x['source_published_at']??null,'summary'=>$s->type==='news'?'':Str::limit(strip_tags((string)($x['summary']??'')),1500,''),'url'=>$x['url'],'country'=>$s->country,'city'=>isset($x['city'])?Str::limit($x['city'],100,''):null,'details'=>$x['details']??null,'status'=>$this->canPublish($s,$x)?'published':'pending','deadline'=>$x['deadline']??null,'event_start'=>$x['event_start']??null,'expires_at'=>$x['expires_at']??($s->type==='job'?now()->addDays(14):null)]);}
 // Preserve editorial decisions and do not silently renew expired vacancies.
 if($s->type==='news'&&$e->source_id===$s->id&&!$e->source_published_at)$e->source_published_at=$x['source_published_at'];
 $e->last_seen=now();$e->save();$count++;}return $count;
 }
}
