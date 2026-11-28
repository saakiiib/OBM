<?php
// Dependency-free V12 editorial data integrity checks.
$data=json_decode(file_get_contents(__DIR__.'/../resources/editorial/guides.json'),true,512,JSON_THROW_ON_ERROR);
foreach($data as $slug=>$pair){
 if(!preg_match('/^[a-z0-9-]+$/D',$slug)||array_keys($pair)!==['en','bn'])throw new RuntimeException('Invalid guide: '.$slug);
 foreach($pair as $lang=>$g){if(empty($g['title'])||empty($g['description'])||count($g['sections'])<3||empty($g['links']))throw new RuntimeException('Incomplete guide: '.$slug.'/'.$lang);foreach($g['sections'] as $s)if(empty($s['heading'])||empty($s['body']))throw new RuntimeException('Empty section');foreach($g['links'] as $l)if(empty($l['label'])||!preg_match('~^(?:/(?!/)|https://)~',$l['url']))throw new RuntimeException('Invalid link');}
 if(array_column($pair['en']['links'],'url')!==array_column($pair['bn']['links'],'url'))throw new RuntimeException('Translation link mismatch: '.$slug);
 echo "OK $slug (en/bn)\n";
}
echo count($data)." paired guides validated.\n";
