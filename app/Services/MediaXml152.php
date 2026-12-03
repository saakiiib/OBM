<?php
namespace App\Services;
/** A deliberately small XML interchange format, not an RSS/sitemap importer. */
class MediaXml152 {
 public static function import(string $path,bool $publish=false,bool $attachNonMedia=false):array {
  $raw=file_get_contents($path);if($raw===false||strlen($raw)>1048576||!preg_match('//u',$raw)||str_contains($raw,"\0")||preg_match('/<!\s*(DOCTYPE|ENTITY)/i',$raw))throw new \InvalidArgumentException('Use UTF-8 XML without DTDs or entities (maximum 1 MB).');
  $old=libxml_use_internal_errors(true);
  try{$xml=simplexml_load_string($raw,\SimpleXMLElement::class,LIBXML_NONET);if($xml===false||$xml->getName()!=='publishers'||$xml->getNamespaces(true)||count($xml->children())>500)throw new \InvalidArgumentException('Expected <publishers> with up to 500 <publisher> rows.');
   $tmp=tmpfile();if(!$tmp)throw new \RuntimeException('Cannot create temporary file.');
   try{fputcsv($tmp,MediaCsv::HEADERS,',','"','');foreach($xml->children() as $row){if($row->getName()!=='publisher')throw new \InvalidArgumentException('Only publisher elements are allowed.');$values=[];foreach($row->children() as $field){$name=$field->getName();if(!in_array($name,MediaCsv::HEADERS,true)||isset($values[$name])||count($field->children()))throw new \InvalidArgumentException('Unexpected or repeated XML field: '.$name);$values[$name]=(string)$field;}fputcsv($tmp,array_map(fn($h)=>$values[$h]??'',MediaCsv::HEADERS),',','"','');}fflush($tmp);return MediaCsv::import(stream_get_meta_data($tmp)['uri'],$publish,$attachNonMedia);}finally{fclose($tmp);}
  }finally{libxml_clear_errors();libxml_use_internal_errors($old);}
 }
}
