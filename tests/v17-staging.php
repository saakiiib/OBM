<?php
// Staging/local only; creates temporary fixtures and rolls them back. No network calls.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Entry,Category,MediaGroup};use App\Services\{ResourceCounts,SeoAudit};use Illuminate\Support\Facades\DB;use Illuminate\Support\Str;
if(!app()->environment(['local','staging','testing'])){fwrite(STDERR,"Refusing non-staging environment.\n");exit(1);}
function ck17($condition,$label){if(!$condition)throw new RuntimeException($label);echo "PASS $label\n";}
function counts17(){request()->attributes->remove('obm.v17.counts');return ResourceCounts::snapshot();}
DB::beginTransaction();try{
 $before=counts17();$edu=Category::where('slug','education')->where('enabled',true)->firstOrFail();$media=Category::where('slug','news-media')->where('enabled',true)->firstOrFail();$groups=MediaGroup::where('enabled',true)->whereIn('slug',['uk','probashi'])->get();ck17($groups->count()===2,'media groups enabled');$token=Str::lower(Str::random(20));
 $make=function($suffix,$data)use($token,$edu){return Entry::create(array_replace(['type'=>'directory','slug'=>'v17-fixture-'.$token.'-'.$suffix,'fingerprint'=>hash('sha256',$token.$suffix),'title'=>'Temporary V17 staging fixture '.$suffix,'summary'=>'Temporary test fixture only.','url'=>'https://www.buet.ac.bd/v17-fixture/'.$token.'/'.$suffix,'category'=>$edu->name,'country'=>'Bangladesh','city'=>'Dhaka','status'=>'published','details'=>['subcategory'=>'Public University']],$data));};
 $university=$make('uni',[]);$duplicate=$make('dupe',['url'=>str_replace('https://www.','http://',$university->url).'/']);
 $pending=$make('pending',['status'=>'pending']);$rejected=$make('rejected',['status'=>'rejected']);$archived=$make('archived',['status'=>'archived']);$expired=$make('expired',['expires_at'=>now()->subDay()]);
 $paper=$make('media',['category'=>$media->name,'country'=>'United Kingdom','city'=>'London','details'=>[]]);$paper->mediaGroups()->sync($groups->pluck('id')->all());
 $after=counts17();ck17($after['total']===$before['total']+2,'only unique publicly eligible URLs counted');ck17($after['public']===$before['public']+1,'public university count');ck17(($after['districts']['dhaka']??0)===($before['districts']['dhaka']??0)+1,'district count');ck17($after['media']===$before['media']+1,'publisher counted once across two groups');foreach(['uk','probashi'] as $g)ck17(($after['groups'][$g]??0)===($before['groups'][$g]??0)+1,'group '.$g);ck17(($after['countries']['uk']??0)===($before['countries']['uk']??0)+1,'Probashi country count');
 $paper->update(['status'=>'archived']);$university->update(['status'=>'archived']);$duplicate->update(['status'=>'archived']);ck17(counts17()['total']===$before['total'],'archive reduces counts without stale cache');
 $report=(new SeoAudit)->run();ck17(is_array($report)&&isset($report['published'],$report['indexable'],$report['sample_like']),'SEO audit executes');
}finally{DB::rollBack();request()->attributes->remove('obm.v17.counts');}
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);$base=rtrim(config('app.url'),'/');
foreach(['/' =>200,'/categories'=>200,'/categories/education'=>200,'/categories/jobs'=>200,'/categories/scholarship-providers'=>200,'/media-directory'=>200,'/media-directory?group=probashi'=>200,'/districts'=>200,'/districts/dhaka'=>200,'/probashi'=>200,'/opportunities/job?region=uk'=>200,'/opportunities/scholarship?region=europe'=>200,'/guides/bangladesh-universities'=>200,'/bn/guides/bangladesh-universities'=>200,'/guides/bangladesh-healthcare'=>200,'/bn/guides/bangladesh-healthcare'=>200,'/saved-resources'=>200,'/sitemap.xml'=>200,'/sitemap-pages.xml'=>200,'/opportunities/directory?page=999999'=>404,'/admin/seo-audit'=>302] as $path=>$expected){$req=Illuminate\Http\Request::create($base.$path,'GET');$res=$kernel->handle($req);try{ck17($res->getStatusCode()===$expected,'HTTP '.$path.' '.$expected);}finally{$kernel->terminate($req,$res);}}
echo "Staging fixtures rolled back. Check authenticated controls and mobile layouts in browser.\n";
