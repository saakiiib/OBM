<?php
/** Read-only public-route smoke tests against a migrated staging database. */
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
$base=rtrim(\App\Services\Seo::url('/'),'/');$fail=0;$count=0;
function verify($ok,$label){global $fail,$count;$count++;echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;if(!$ok)$fail++;}
function getPage($path){global $kernel,$base;$r=Illuminate\Http\Request::create($base.$path,'GET');$res=$kernel->handle($r);$kernel->terminate($r,$res);return [$res->getStatusCode(),(string)$res->getContent(),$res->headers->get('Location')];}
[$code,$html]=getPage('/');verify($code===200&&str_contains($html,'/media'),'homepage exposes media directory');
verify(str_contains($html,'/submit?type=newspaper'),'homepage newspaper submission link');
[$code,$html]=getPage('/media');verify($code===200,'media hub');
verify(str_contains($html,'rel="canonical"'),'media hub canonical tag present');
[$code,$html]=getPage('/submit?type=newspaper');verify($code===200&&str_contains($html,'value="newspaper"'),'newspaper submission form');
[$code]=getPage('/?id=5891&option=com_k2&task=user&view=itemlist');verify($code===410,'legacy Joomla profile retirement retained');
[$code,$xml]=getPage('/sitemap-pages.xml');verify($code===200,'page sitemap');
foreach(App\Services\MediaDirectory::groups() as $group){$path='/media/'.$group->slug;[$code,$html]=getPage($path);verify($code===200,'public group '.$path);verify(str_contains($html,'href="'.$base.$path.'"'),'canonical '.$path);$eligible=App\Services\MediaDirectory::eligible($group)&&empty(App\Services\Seo::settings($path)['noindex']);verify(str_contains($xml,$base.$path.'</loc>')===$eligible,'sitemap eligibility '.$path);}
[$code]=getPage('/media/does-not-exist-v15');verify($code===404,'unknown category 404');
[$code]=getPage('/admin/users');verify(in_array($code,[302,303,401,403],true),'unauthenticated accounts blocked');
[$code]=getPage('/admin/media');verify(in_array($code,[302,303,401,403],true),'unauthenticated media admin blocked');
echo "$count smoke checks, $fail failures\n";exit($fail?1:0);
