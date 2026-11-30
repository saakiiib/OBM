<?php
use Illuminate\Support\Facades\{Artisan,Schedule,Hash};use App\Models\{User,Source,ImportRun};use App\Services\Importer;
Artisan::command('obm:admin {email}',function(){ $password=$this->secret('Enter a strong password (minimum 12 characters)');if(strlen((string)$password)<12||!filter_var($this->argument('email'),FILTER_VALIDATE_EMAIL)){$this->error('Invalid credentials');return 1;}User::updateOrCreate(['email'=>$this->argument('email')],['name'=>'OBM Administrator','password'=>Hash::make($password),'is_admin'=>true]);$this->info('Administrator saved');});
Artisan::command('obm:import',function(){foreach(Source::where('enabled',true)->cursor() as $s){if($s->last_attempt&&\Illuminate\Support\Carbon::parse($s->last_attempt)->addMinutes($s->interval_minutes)->isFuture())continue;try{app(\App\Services\ImportRunner::class)->run($s);}catch(\Throwable $e){$this->error('Source '.$s->id.' failed');}}});
Schedule::command('obm:import')->everyFiveMinutes()->withoutOverlapping(30);
Artisan::command('obm:check-links {--limit=20}',function(){ $limit=max(1,min(50,(int)$this->option('limit')));$rows=\App\Models\Entry::whereIn('status',['published','pending'])->where(fn($q)=>$q->whereNull('link_checked_at')->orWhere('link_checked_at','<',now()->subDay()))->orderBy('link_checked_at')->limit($limit)->get();foreach($rows as $e){$status=app(\App\Services\ContentReview::class)->check($e);$this->line($e->id.' '.$status);}});
Schedule::command('obm:check-links --limit=20')->hourly()->withoutOverlapping(30);

Artisan::command('obm:expand-directory {--publish : Publish new unreviewed resource links after operator review}',function(){ $n=app(\App\Services\DirectoryExpansion::class)->run((bool)$this->option('publish'));$this->info("Added $n new directory candidates. Existing records unchanged. Provider sources disabled by default.");});

Artisan::command('obm:seo-audit',function(){
 $published=\App\Models\Entry::where('status','published');
 $sample=$published->clone()->get()->filter(fn($e)=>\App\Services\PublicationGuard::looksLikeSample((string)$e->title,(string)$e->slug));
 $missing=$published->clone()->where(fn($q)=>$q->whereNull('summary')->orWhereRaw("TRIM(summary) = ''"))->count();
 $expired=$published->clone()->where(fn($q)=>$q->where('expires_at','<=',now())->orWhere('deadline','<=',now())->orWhere('event_start','<=',now()))->count();
 $noindex=$published->clone()->get()->filter(fn($e)=>!\App\Services\Seo::entryIndexable($e))->count();
 $this->line('Published entries: '.$published->clone()->count());
 $this->line('Indexable entries: '.$published->clone()->get()->filter(fn($e)=>\App\Services\Seo::entryIndexable($e))->count());
 $this->line('Published but noindex (news/thin/sample): '.$noindex);
 $this->line('Missing summaries: '.$missing);
 $this->line('Expired still published: '.$expired);
 $this->line('Sample-like published: '.$sample->count());
 foreach($sample as $e)$this->error(' SAMPLE '.$e->type.' '.$e->slug.' | '.$e->title);
 $this->line('Canonical base used: '.\App\Services\Seo::url('/'));
 if(!\App\Services\Seo::configuredCorrectly())$this->warn('APP_URL is '.config('app.url').'; Seo::url() forces https://onlinebanglamedia.com on the production host.');
 return ($sample->count()+$missing+$expired)>0?1:0;
});
Artisan::command('obm:opportunity-sources',function(){
 $sources=[
 ['name'=>'Adzuna UK jobs','driver'=>'adzuna','type'=>'job','url'=>'https://api.adzuna.com/v1/api/jobs/gb/search/1','country'=>'gb'],
 ['name'=>'University of Sussex masters scholarships','driver'=>'rss','type'=>'scholarship','url'=>'https://www.sussex.ac.uk/study/fees-funding/masters-scholarships/rss/?all=','country'=>'United Kingdom'],
 ['name'=>'University of Sussex undergraduate scholarships','driver'=>'rss','type'=>'scholarship','url'=>'https://www.sussex.ac.uk/study/fees-funding/undergraduate-scholarships/rss/?all=','country'=>'United Kingdom']];
 foreach($sources as $s)if(!Source::where('url',$s['url'])->exists())Source::create($s+['enabled'=>false,'auto_publish'=>false,'interval_minutes'=>360]);$this->info('Source templates added, disabled by default. Existing sources retained.');
});
