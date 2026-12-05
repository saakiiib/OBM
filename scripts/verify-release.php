<?php
// Run only on a staging instance with a separate database and APP_ENV=staging/local.
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment(['local','staging'])){fwrite(STDERR,"Use staging/local only.\n");exit(2);}
$errors=0;
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $file){
 if(!$file->isFile()||!str_ends_with($file->getFilename(),'.blade.php'))continue;
 try{ $compiled=app('blade.compiler')->compileString(file_get_contents($file->getPathname()));$tmp=tempnam(sys_get_temp_dir(),'obm-blade-');file_put_contents($tmp,$compiled);exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1',$out,$code);unlink($tmp);if($code!==0){echo "FAIL Blade {$file->getPathname()}: ".implode("\n",$out)."\n";$errors++;}else echo "OK Blade {$file->getFilename()}\n";$out=[]; }catch(Throwable $e){echo "FAIL Blade {$file->getFilename()}: {$e->getMessage()}\n";$errors++;}
}
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
$base=rtrim(config('app.url'),'/');
$checks=['/'=>200,'/categories'=>200,'/categories/government'=>200,'/government.html'=>301,'/opportunities/directory'=>200,'/opportunities/job'=>200,'/opportunities/scholarship'=>200,'/opportunities/event'=>200,'/opportunities/news'=>200,'/submit'=>200,'/sitemap.xml'=>200,'/sitemap-pages.xml'=>200,'/sitemap-categories.xml'=>200,'/sitemap-directory.xml'=>200,'/sitemap-jobs.xml'=>200,'/sitemap-scholarships.xml'=>200,'/sitemap-events.xml'=>200,'/admin/seo'=>302,'/robots.txt'=>200,'/admin/login'=>200,'/admin'=>302,'/categories/nonexistent-obm-check'=>404];
foreach(App\Http\Controllers\GuideController::paths() as $path)$checks[$path]=200;
foreach(['/media-directory','/districts','/districts/dhaka','/probashi','/categories/education','/categories/jobs','/categories/scholarship-providers','/opportunities/job?region=uk','/opportunities/scholarship?region=europe','/saved-resources','/live-news'] as $path)$checks[$path]=200;
$checks['/admin/seo-audit']=302;$checks['/opportunities/directory?page=999999']=404;
$checks['/admin/content-health']=302;$checks['/admin/entries-export']=302;$checks['/guides/nonexistent-obm-check']=404;foreach(['/embassies','/embassies?q=London'] as $p)$checks[$p]=200;foreach(['/admin/website','/admin/missions','/admin/health','/admin/guides'] as $p)$checks[$p]=302;
$entry=App\Http\Controllers\PortalController::active()->where('type','directory')->first();if($entry)$checks['/entry/'.$entry->slug]=200;
foreach($checks as $path=>$expected){try{$req=Illuminate\Http\Request::create($base.$path,'GET');$res=$kernel->handle($req);$actual=$res->getStatusCode();$kernel->terminate($req,$res);echo ($actual===$expected?'OK':'FAIL')." HTTP $path $actual (expected $expected)\n";if($actual!==$expected)$errors++;}catch(Throwable $e){echo "FAIL HTTP $path: {$e->getMessage()}\n";$errors++;}}
exit($errors?1:0);
