<?php
use Illuminate\Support\Facades\{Artisan,Schedule,Hash};use App\Models\{User,Source,ImportRun};use App\Services\Importer;
Artisan::command('obm:admin {email}',function(){ $password=$this->secret('Enter a strong password (minimum 12 characters)');if(strlen((string)$password)<12||!filter_var($this->argument('email'),FILTER_VALIDATE_EMAIL)){$this->error('Invalid credentials');return 1;}if(User::where('email',$this->argument('email'))->exists()){$this->error('Existing user: use account management rather than resetting roles.');return 1;}User::create(['email'=>$this->argument('email'),'name'=>'OBM Administrator','password'=>Hash::make($password),'is_admin'=>true,'admin_role'=>'super_admin','admin_active'=>true]);$this->info('Administrator saved');});
Artisan::command('obm:import',function(){foreach(Source::where('enabled',true)->cursor() as $s){if($s->last_attempt&&\Illuminate\Support\Carbon::parse($s->last_attempt)->addMinutes($s->interval_minutes)->isFuture())continue;try{app(\App\Services\ImportRunner::class)->run($s);}catch(\Throwable $e){$this->error('Source '.$s->id.' failed');}}});
Schedule::command('obm:import')->everyFiveMinutes()->withoutOverlapping(30);
Artisan::command('obm:check-links {--limit=20}',function(){ $limit=max(1,min(50,(int)$this->option('limit')));$rows=\App\Models\Entry::whereIn('status',['published','pending'])->where(fn($q)=>$q->whereNull('link_checked_at')->orWhere('link_checked_at','<',now()->subDay()))->orderBy('link_checked_at')->limit($limit)->get();foreach($rows as $e){$status=app(\App\Services\ContentReview::class)->check($e);$this->line($e->id.' '.$status);}});
Schedule::command('obm:check-links --limit=20')->hourly()->withoutOverlapping(30);

Artisan::command('obm:expand-directory {--publish : Publish new unreviewed resource links after operator review}',function(){ $n=app(\App\Services\DirectoryExpansion::class)->run((bool)$this->option('publish'));$this->info("Added $n new directory candidates. Existing records unchanged. Provider sources disabled by default.");});

Artisan::command('obm:opportunity-sources',function(){
 $sources=[
 ['name'=>'Adzuna UK jobs','driver'=>'adzuna','type'=>'job','url'=>'https://api.adzuna.com/v1/api/jobs/gb/search/1','country'=>'gb'],
 ['name'=>'University of Sussex masters scholarships','driver'=>'rss','type'=>'scholarship','url'=>'https://www.sussex.ac.uk/study/fees-funding/masters-scholarships/rss/?all=','country'=>'United Kingdom'],
 ['name'=>'University of Sussex undergraduate scholarships','driver'=>'rss','type'=>'scholarship','url'=>'https://www.sussex.ac.uk/study/fees-funding/undergraduate-scholarships/rss/?all=','country'=>'United Kingdom']];
 foreach($sources as $s)if(!Source::where('url',$s['url'])->exists())Source::create($s+['enabled'=>false,'auto_publish'=>false,'interval_minutes'=>360]);$this->info('Source templates added, disabled by default. Existing sources retained.');
});

Artisan::command('obm:repair-directory {--apply}',function(){ $result=app(\App\Services\DirectoryRepair151::class)->run((bool)$this->option('apply'));$this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));$this->info($this->option('apply')?'Committed. New listings remain pending.':'Dry run rolled back. Counts are projected.');});

Artisan::command('obm:install-catalogue {--apply} {--publish-links}',function(){ $result=app(\App\Services\CataloguePublish152::class)->run((bool)$this->option('apply'),(bool)$this->option('publish-links'));$this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));$this->info($this->option('apply')?'Committed. Publication does not imply editorial verification.':'Dry run rolled back. Counts are projected.');});

Artisan::command('obm:install-v16 {--apply} {--publish-links}',function(){ $r=app(\App\Services\DirectoryImport16::class)->run(\App\Services\DirectoryImport16::catalogue(),(bool)$this->option('apply'),(bool)$this->option('publish-links'));$this->line(json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));$this->info($this->option('apply')?'Committed V16 batch.':'Dry run rolled back.');});

// Read-only V17 coverage report; request-local counts refresh each run.
Artisan::command('obm:resource-counts',function(){request()->attributes->remove('obm.v17.counts');$this->line(json_encode(\App\Services\ResourceCounts::snapshot(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));});
Artisan::command('obm:source-readiness',function(){$this->line(json_encode(\App\Services\SourceReadiness::report(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));});
Artisan::command('obm:install-v17 {--apply} {--publish-links}',function(){ $rows=json_decode(file_get_contents(database_path('directory-v17.json')),true,512,JSON_THROW_ON_ERROR);$result=app(\App\Services\DirectoryImport16::class)->run($rows,(bool)$this->option('apply'),(bool)$this->option('publish-links'),'V17 education expansion');$this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));$this->info($this->option('apply')?'Committed optional V17 catalogue.':'Dry run rolled back.');});

Artisan::command('obm:seo-audit',function(){$report=app(\App\Services\SeoAudit::class)->record('scheduled');$this->info('Saved SEO audit report #'.$report->id);});
Schedule::command('obm:seo-audit')->weeklyOn(1,'08:00')->timezone('Asia/Dhaka')->withoutOverlapping(30);
