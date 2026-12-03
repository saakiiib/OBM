<?php
// Use staging only. All database changes roll back. No external network requests.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Entry,Category,MediaGroup};
use App\Services\{CataloguePublish152,MediaDirectory,MediaCsv,MediaXml152,AdminActivity};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
if(app()->environment('production')){fwrite(STDERR,"Refusing production. Use staging.\n");exit(1);}
function ok152($condition,$name){if(!$condition)throw new RuntimeException($name);echo "PASS $name\n";}
DB::beginTransaction();$tmp=null;$xml=null;
try{
 $group=MediaGroup::where('slug','probashi')->where('enabled',true)->firstOrFail();
 $cat=Category::where('slug','news-media')->where('enabled',true)->firstOrFail();
 $token=(string)Str::uuid();$url='https://www.bbc.co.uk/news/'.$token;
 $e=Entry::create(['slug'=>'v152-fixture-'.$token,'fingerprint'=>hash('sha256',$token),'title'=>'Temporary regression fixture '.$token,'type'=>'directory','category'=>$cat->name,'url'=>$url,'summary'=>'Temporary staging regression fixture.','status'=>'pending','link_status'=>'http_403']);$e->mediaGroups()->attach($group->id);
 ok152(CataloguePublish152::reason($e)===null,'Explicitly authorised directory publication tolerates automated HTTP 403');
 $e->update(['link_status'=>'not_found']);ok152(CataloguePublish152::reason($e)!==null,'Confirmed missing page blocked');
 $e->update(['link_status'=>'reachable','status'=>'rejected']);ok152(CataloguePublish152::reason($e)!==null,'Rejected records never revived');
 $e->update(['status'=>'archived']);ok152(CataloguePublish152::reason($e)!==null,'Archived records never revived');
 $e->update(['status'=>'pending']);AdminActivity::record('status','entry',$e->id,['to'=>'pending']);ok152(CataloguePublish152::reason($e)!==null,'Manual pending decision preserved');
 $tmp=tmpfile();fputcsv($tmp,MediaCsv::HEADERS,',','"','');$name='Temporary import fixture '.$token;$url2='https://www.bbc.co.uk/news/'.$token.'-csv';
 fputcsv($tmp,[$name,'',$url2,'Probashi','United Kingdom','','','','en','Online news','Temporary staging regression fixture.'],',','"','');fflush($tmp);
 $path=stream_get_meta_data($tmp)['uri'];$result=MediaCsv::import($path,true,true);ok152($result['created']===1&&$result['published']===1,'CSV new eligible directory entry published');
 $new=Entry::where('url',$url2)->firstOrFail();ok152($new->verified_at===null,'No false editorial verification');ok152(MediaDirectory::query($group)->whereKey($new->id)->exists(),'Published import appears in public media query');
 $result=MediaCsv::import($path,true,true);ok152($result['created']===0&&$result['duplicates']===1,'Repeated CSV import is idempotent');
 $new->update(['status'=>'rejected']);MediaCsv::import($path,true,true);ok152($new->fresh()->status==='rejected','CSV repeat preserves rejection');
 $xml=tmpfile();$url3='https://www.bbc.co.uk/news/'.$token.'-xml';$values=[$name.' XML','',$url3,'probashi','United Kingdom','','','','en','Online news','Temporary staging regression fixture.'];$doc=new SimpleXMLElement('<publishers/>');$row=$doc->addChild('publisher');foreach(MediaCsv::HEADERS as $i=>$key)$row->addChild($key,htmlspecialchars($values[$i],ENT_XML1));fwrite($xml,$doc->asXML());fflush($xml);
 $result=MediaXml152::import(stream_get_meta_data($xml)['uri'],false,true);ok152($result['created']===1&&$result['published']===0,'XML pending import works');
 $bad=tmpfile();fwrite($bad,'<!DOCTYPE publishers [<!ENTITY ext SYSTEM "file:///etc/passwd">]><publishers/>');fflush($bad);$blocked=false;try{MediaXml152::import(stream_get_meta_data($bad)['uri']);}catch(InvalidArgumentException $err){$blocked=true;}finally{fclose($bad);}ok152($blocked,'XML DTD/external entity rejected');
 foreach(['/admin/media/install-catalogue','/admin/media/csv','/admin/media/xml-template'] as $path){$method=str_ends_with($path,'xml-template')?'GET':'POST';ok152((bool)app('router')->getRoutes()->match(Illuminate\Http\Request::create($path,$method)),'Registered '.$method.' '.$path);}
}finally{if(is_resource($tmp))fclose($tmp);if(is_resource($xml))fclose($xml);DB::rollBack();}
echo "Fixture rolled back. Run browser and authenticated permission checks separately.\n";
