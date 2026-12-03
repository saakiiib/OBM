<?php
// Run on a backed-up staging database after migrations and repair. All fixture writes are rolled back.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Entry,MediaGroup,Category};
use App\Services\{DirectoryRepair151,MediaDirectory,ReviewPolicy151,AdminAccess};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
if(app()->environment('production')){fwrite(STDERR,"Refusing production. Use staging.\n");exit(1);}
function check151($ok,$message){if(!$ok)throw new RuntimeException($message);echo "PASS $message\n";}
DB::beginTransaction();
try {
 $group=MediaGroup::where('slug','probashi')->where('enabled',true)->firstOrFail();
 $cat=Category::where('slug','news-media')->where('enabled',true)->firstOrFail();
 $token=(string)Str::uuid();
 $e=Entry::create(['slug'=>'v151-fixture-'.$token,'fingerprint'=>hash('sha256',$token),'title'=>'Temporary V15.1 regression fixture','type'=>'directory','category'=>$cat->name,'url'=>'https://www.bbc.co.uk/news','summary'=>'Temporary regression fixture, never to be published outside this transaction.','status'=>'pending','link_status'=>'reachable']);
 $e->mediaGroups()->attach($group->id);
 check151(!MediaDirectory::query($group)->whereKey($e->id)->exists(),'Pending excluded');
 check151(ReviewPolicy151::reason($e)!==null,'Unreviewed directory cannot be bulk published without confirmation');
 check151(ReviewPolicy151::reason($e,true)===null,'Explicit manual review allowed');
 $e->update(['status'=>'published','verified_at'=>now()]);
 check151(MediaDirectory::query($group)->whereKey($e->id)->exists(),'Published Probashi entry visible');
 $e->update(['link_status'=>'http_403']);
 check151(ReviewPolicy151::reason($e,true)===null,'Manually verified 403 accepted');
 $e->update(['link_status'=>'not_found']);
 check151(ReviewPolicy151::reason($e,true)!==null,'Confirmed missing destination blocked');
 $e->update(['status'=>'rejected']);
 check151(!MediaDirectory::query($group)->whereKey($e->id)->exists(),'Rejected excluded');
 check151(DirectoryRepair151::alias('india-national')==='india'&&DirectoryRepair151::alias('world')==='world-news','Legacy tab aliases');
 check151(DirectoryRepair151::categoryGroups('Probashi Media')===['probashi'],'Probashi category mapping');
 check151(DirectoryRepair151::categoryGroups('Tripura')===['tripura'],'Tripura category mapping');
 foreach(['/admin/media','/admin/users','/admin/entries-bulk','/media-directory'] as $path){$method=$path==='/admin/entries-bulk'?'POST':'GET';$route=app('router')->getRoutes()->match(Illuminate\Http\Request::create($path,$method));check151((bool)$route,'Registered '.$method.' '.$path);}
 $u=(object)['is_admin'=>true,'admin_active'=>true,'admin_role'=>'media_editor'];check151(!AdminAccess::allows($u,'/admin/users')&&AdminAccess::allows($u,'/admin/media'),'Media editor permission boundary');
}finally{DB::rollBack();}
echo "Fixture rolled back. Browser and authenticated workflow tests still required.\n";
