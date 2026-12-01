<?php
/** Dependency-free release checks. These do not replace Laravel HTTP/database testing. */
require __DIR__.'/../app/Services/AdminAccess.php';
require __DIR__.'/../app/Services/MediaDirectory.php';
require __DIR__.'/../app/Services/PublicationGuard.php';
use App\Services\{AdminAccess,MediaDirectory,PublicationGuard};
$checks=0;$failures=[];
function expect($ok,$label){global $checks,$failures;$checks++;if(!$ok)$failures[]=$label;}
$u=fn($role,$active=true,$admin=true)=>(object)['admin_role'=>$role,'admin_active'=>$active,'is_admin'=>$admin];
$routes=['/admin','/admin/logout','/admin/account/password','/admin/users','/admin/users/{user?}','/admin/media','/admin/media/groups/{group?}','/admin/media/submissions/{submission}/reject','/admin/content/all','/admin/entries/{entry}','/admin/seo','/admin/seo-audit/run','/admin/sources/{source}/run','/admin/advertising/1','/admin/activity'];
foreach($routes as $route)expect(AdminAccess::allows($u('super_admin'),$route),'super admin '.$route);
foreach($routes as $route)expect(!AdminAccess::allows($u('super_admin',false),$route),'disabled '.$route);
foreach($routes as $route)expect(!AdminAccess::allows($u('super_admin',true,false),$route),'non-admin '.$route);
foreach(['administrator','editor','media_editor','seo_manager','operations','unknown'] as $role)foreach(['/admin/users','/admin/users/{user?}'] as $route)expect(!AdminAccess::allows($u($role),$route),$role.' cannot manage accounts');
foreach(['/admin/media','/admin/media/{entry?}','/admin/media/groups/{group?}','/admin/media/submissions/{submission}','/admin/media/csv','/admin/media/bulk'] as $route)expect(AdminAccess::allows($u('media_editor'),$route),'media editor '.$route);
foreach(['/admin/entries/{entry}','/admin/content/all','/admin/website','/admin/seo','/admin/sources','/admin/advertising','/admin/activity','/admin/submissions'] as $route)expect(!AdminAccess::allows($u('media_editor'),$route),'media editor blocked '.$route);
expect(AdminAccess::allows($u('seo_manager'),'/admin/seo-audit/run'),'SEO manager audit');expect(!AdminAccess::allows($u('seo_manager'),'/admin/media'),'SEO manager not media');expect(AdminAccess::allows($u('operations'),'/admin/sources/{source}/run'),'operations import');expect(!AdminAccess::allows($u('operations'),'/admin/seo'),'operations not SEO');expect(AdminAccess::allows($u('editor'),'/admin/media'),'editor media');expect(!AdminAccess::allows($u('editor'),'/admin/advertising'),'editor not ads');expect(!AdminAccess::allows($u('unknown'),'/admin'),'unknown denied');expect(!AdminAccess::allows(null,'/admin'),'guest denied');expect(!AdminAccess::allows($u('media_editor'),'/admin/future'),'restricted default deny');
foreach([['http://www.prothomalo.com/','https://prothomalo.com',true],['https://www.bbc.com/news','https://www.bbc.com/bengali',false],['https://www.example.net/a?x=1','https://example.net/a?x=2',false],['https://www.example.net/a/','http://example.net/a',true]] as [$a,$b,$same])expect((MediaDirectory::normalizeUrl($a)===MediaDirectory::normalizeUrl($b))===$same,'URL normalization '.$a);
$groups=['bangla','english','regional','west-bengal','tripura','assam','india','uk','international','world-news','probashi','tv-radio'];$rows=json_decode(file_get_contents(__DIR__.'/../database/media-v15.json'),true,512,JSON_THROW_ON_ERROR);$seen=[];$slugs=[];$counts=array_fill_keys($groups,0);
foreach($rows as $r){$key=MediaDirectory::normalizeUrl($r['url']);expect(!isset($seen[$key]),'unique URL '.$r['url']);$seen[$key]=true;expect(!isset($slugs[$r['slug']]),'unique slug '.$r['slug']);$slugs[$r['slug']]=$r;expect(!PublicationGuard::invalid($r['url'],$r['title']),'candidate syntax '.$r['slug']);expect(strlen($r['summary'])>=20,'candidate summary '.$r['slug']);expect(count($r['groups'])===count(array_unique($r['groups'])),'unique group assignment '.$r['slug']);foreach($r['groups'] as $group){expect(in_array($group,$groups,true),'valid group '.$group);if(isset($counts[$group]))$counts[$group]++;}}
foreach($counts as $g=>$count)expect($count>0,'nonempty candidate group '.$g);
foreach(['resource-prothom-alo'=>'bangla','resource-the-daily-star'=>'english','resource-bbc-bangla'=>'international','resource-anandabazar-patrika'=>'west-bengal','resource-channel-i'=>'tv-radio'] as $slug=>$group)expect(isset($slugs[$slug])&&in_array($group,$slugs[$slug]['groups'],true),'existing profile mapping '.$slug);
expect(!isset($slugs['resource-dinajpur-news']),'suspected legacy spam URL not imported');
foreach($failures as $failure)fwrite(STDERR,"FAIL $failure\n");echo ($failures?'FAIL':'PASS')." $checks checks, ".count($failures)." failures; ".count($rows)." publisher candidates (not live verified).\n";echo json_encode($counts,JSON_UNESCAPED_SLASHES).PHP_EOL;exit($failures?1:0);
