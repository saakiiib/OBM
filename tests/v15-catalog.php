<?php
require __DIR__.'/../app/Services/PublicationGuard.php';
require __DIR__.'/../app/Services/DirectoryV15.php';
use App\Services\{DirectoryV15,PublicationGuard};
function ensure($condition,$message){if(!$condition){fwrite(STDERR,$message.PHP_EOL);exit(1);}}
$rows=json_decode(file_get_contents(__DIR__.'/../database/directory-v15.json'),true,512,JSON_THROW_ON_ERROR);
$seen=[];$ids=[];$counts=[];
foreach($rows as $r){ensure(!PublicationGuard::invalid($r['url'],$r['name']),'Invalid candidate '.$r['name']);$k=DirectoryV15::key($r['url']);ensure(!isset($seen[$k]),'Duplicate URL: '.$k);ensure(!isset($ids[$r['id']]),'Duplicate ID');$seen[$k]=1;$ids[$r['id']]=1;$counts[$r['category']]=($counts[$r['category']]??0)+1;}
ensure(DirectoryV15::key('https://www.example.com/')===DirectoryV15::key('http://example.com'),'URL normalization');
foreach(['Tripura','Assam','West Bengal','World News','Probashi Media','Education'] as $group)ensure(($counts[$group]??0)>0,'Missing group '.$group);
echo count($rows).' candidates passed structural validation (not network verification).'.PHP_EOL;
