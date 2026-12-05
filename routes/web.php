<?php
use Illuminate\Support\Facades\Route; use App\Http\Controllers\{PortalController as P,AdminController as A};
Route::get('/',[P::class,'home']);Route::redirect('/index.html','/',301);Route::redirect('/submit.html','/submit',301);Route::view('/submit','submit');Route::post('/submit',[P::class,'submit'])->middleware('throttle:5,10');Route::get('/opportunities/{type}',[P::class,'index']);Route::get('/entry/{slug}',[P::class,'show']);Route::get('/sitemap.xml',[\App\Http\Controllers\SeoController::class,'sitemap']);Route::get('/robots.txt',fn()=>response("User-agent: *\nDisallow: /admin\nSitemap: ".\App\Services\Seo::url('/sitemap.xml')."\n",200,['Content-Type'=>'text/plain']));
Route::view('/admin/login','login')->name('login');Route::post('/admin/login',[A::class,'login'])->middleware('throttle:5,1');
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){Route::get('/',[A::class,'dashboard']);Route::get('/content/{type}',[A::class,'content']);Route::get('/sources',[A::class,'sources']);Route::get('/submissions',[A::class,'submissions']);Route::get('/imports',[A::class,'imports']);Route::get('/categories',[\App\Http\Controllers\NavigationController::class,'categories']);Route::post('/categories/{category?}',[\App\Http\Controllers\NavigationController::class,'category']);Route::get('/menus',[\App\Http\Controllers\NavigationController::class,'menus']);Route::post('/menus/{menu?}',[\App\Http\Controllers\NavigationController::class,'menu']);Route::delete('/menus/{menu}',[\App\Http\Controllers\NavigationController::class,'remove']);Route::post('/logout',[A::class,'logout']);Route::post('/entries',[A::class,'entry']);Route::get('/entries/{entry}',fn(\App\Models\Entry $entry)=>view('edit',['entry'=>$entry]));Route::post('/entries/{entry}',[A::class,'entry']);Route::get('/activity',[A::class,'activity']);Route::post('/entries/{entry}/status',[A::class,'status']);Route::post('/entries/{entry}/verify',[A::class,'verify']);Route::post('/sources',[A::class,'source']);Route::post('/sources/{source}',[A::class,'source']);Route::post('/submissions/{submission}',[A::class,'submission']);});
Route::get('/scholarship-sources',fn()=>redirect('/categories/scholarship-providers',301));
Route::get('/directory.html',fn(\Illuminate\Http\Request $r)=>redirect('/opportunities/directory'.($r->filled('q')?'?'.http_build_query(['q'=>(string)$r->input('q')]):''),301));
Route::get('/ads.txt',function(){ $id=config('advertising.publisher');abort_unless(preg_match('/^pub-[0-9]{16}$/D',$id),404);return response('google.com, '.$id.', DIRECT, f08c47fec0942fa0'.PHP_EOL,200,['Content-Type'=>'text/plain']);});
Route::get('/profile-{slug}.html',function(string $slug){abort_unless(P::active()->where('slug',$slug)->exists(),410);return redirect('/entry/'.$slug,301);})->where('slug','[a-z0-9-]+');
Route::get('/listing.html',function(\Illuminate\Http\Request $r){$id=$r->input('id');return redirect(is_string($id)&&preg_match('/^[a-z0-9-]+$/D',$id)?'/entry/'.$id:'/opportunities/directory',301);});
Route::get('/categories',[P::class,'categories']);
Route::get('/categories/{slug}',[P::class,'category']);
Route::view('/emergency.html','emergency');
Route::get('/sitemap-{section}.xml',[\App\Http\Controllers\SeoController::class,'sitemap'])->where('section','pages|categories|directory|jobs|scholarships|events');
Route::get('/{page}.html',[P::class,'legacy'])->where('page','[a-z0-9-]+');

Route::get('/districts',[\App\Http\Controllers\RegionalController::class,'districtsIndex']);
Route::get('/districts/{slug}',[\App\Http\Controllers\RegionalController::class,'district']);
Route::get('/probashi',[\App\Http\Controllers\RegionalController::class,'probashiIndex']);
Route::get('/probashi/{slug}',[\App\Http\Controllers\RegionalController::class,'probashi']);
Route::get('/live-news',[\App\Http\Controllers\NewsController::class,'index']);

Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->group(function(){Route::get('/admin/advertising',[\App\Http\Controllers\AdvertisingController::class,'index']);Route::post('/admin/advertising/{slot}',[\App\Http\Controllers\AdvertisingController::class,'save'])->whereNumber('slot');});

Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin/seo')->group(function(){Route::get('/',[\App\Http\Controllers\SeoController::class,'index']);Route::post('/',[\App\Http\Controllers\SeoController::class,'save']);Route::delete('/{id}',[\App\Http\Controllers\SeoController::class,'remove'])->whereNumber('id');});

// V12: original editorial pages, with explicit equivalent-language routes.
Route::get('/guides',[\App\Http\Controllers\GuideController::class,'index']);
Route::get('/guides/{slug}',[\App\Http\Controllers\GuideController::class,'show'])->where('slug','[a-z0-9-]+');
Route::get('/bn/guides',[\App\Http\Controllers\GuideController::class,'index']);
Route::get('/bn/guides/{slug}',[\App\Http\Controllers\GuideController::class,'show'])->where('slug','[a-z0-9-]+');
Route::get('/about',[\App\Http\Controllers\GuideController::class,'about']);
Route::get('/bn/about',[\App\Http\Controllers\GuideController::class,'about']);

Route::get('/embassies',[\App\Http\Controllers\MissionController::class,'index']);
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){
Route::get('/website',[\App\Http\Controllers\WebsiteController::class,'index']);Route::post('/website',[\App\Http\Controllers\WebsiteController::class,'save']);Route::get('/health',[\App\Http\Controllers\WebsiteController::class,'health']);Route::get('/missions',[\App\Http\Controllers\MissionController::class,'admin']);Route::post('/missions/{id?}',[\App\Http\Controllers\MissionController::class,'save'])->whereNumber('id');
Route::post('/sources/{source}/run',[\App\Http\Controllers\ImportController::class,'run'])->middleware('throttle:3,1');});

Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){Route::get('/guides',[\App\Http\Controllers\WebsiteController::class,'guides']);Route::post('/guides/{slug}/{lang}',[\App\Http\Controllers\WebsiteController::class,'saveGuide'])->where('lang','en|bn');});

Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){
 Route::get('/content-health',[\App\Http\Controllers\ContentReviewController::class,'index']);
 Route::post('/entries/{entry}/check-link',[\App\Http\Controllers\ContentReviewController::class,'check'])->middleware('throttle:6,1');
 Route::post('/entries-bulk',[\App\Http\Controllers\ContentReviewController::class,'bulk']);
 Route::get('/entries-export',[\App\Http\Controllers\ContentReviewController::class,'export']);
});

Route::get('/media-directory',[\App\Http\Controllers\PortalController::class,'mediaDirectory']);

// V15.1: connect the existing V15 media and account modules.
Route::get('/media',fn()=>redirect('/media-directory',301));
Route::get('/media/{slug}',fn(string $slug)=>redirect('/media-directory?'.http_build_query(['group'=>['india'=>'india-national','world-news'=>'world'][$slug]??$slug]),301))->where('slug','[a-z0-9-]+');
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){
 $m=\App\Http\Controllers\MediaController::class;$a=\App\Http\Controllers\AdminAccountController::class;
 Route::get('/media',[$m,'admin']);Route::get('/media/create',[$m,'create']);Route::post('/media',[$m,'save']);
 Route::get('/media/groups',[$m,'groups']);Route::post('/media/groups/{group?}',[$m,'saveGroup'])->whereNumber('group');
 Route::get('/media/submissions',[$m,'inbox']);Route::get('/media/submissions/{submission}',[$m,'submission'])->whereNumber('submission');
 Route::post('/media/submissions/{submission}/reject',[$m,'reject'])->whereNumber('submission');Route::post('/media/submissions/{submission}/link',[$m,'linkExisting'])->whereNumber('submission');
 Route::post('/media/install-catalogue',[$m,'installCatalogue'])->middleware('throttle:3,1');Route::get('/media/xml-template',[$m,'xmlTemplate']);
 Route::post('/media/attach',[$m,'attach']);Route::post('/media/csv',[$m,'csv']);Route::get('/media/template',[$m,'template']);Route::get('/media/export',[$m,'export']);Route::post('/media/bulk',[$m,'bulk']);
 Route::get('/media/{entry}',[$m,'edit'])->whereNumber('entry');Route::post('/media/{entry}',[$m,'save'])->whereNumber('entry');Route::post('/media/{entry}/check',[$m,'check'])->whereNumber('entry')->middleware('throttle:6,1');
 Route::get('/users',[$a,'index']);Route::post('/users/{user?}',[$a,'save'])->whereNumber('user');Route::get('/account',[$a,'account']);Route::post('/account/password',[$a,'password']);
});

// V16 universal directory imports; existing public and media routes unchanged.
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin/directory-import')->group(function(){
 Route::get('/',[\App\Http\Controllers\DirectoryImportController::class,'index']);
 Route::post('/',[\App\Http\Controllers\DirectoryImportController::class,'run'])->middleware('throttle:4,1');
 Route::get('/template',[\App\Http\Controllers\DirectoryImportController::class,'template']);
 Route::get('/xml-template',[\App\Http\Controllers\DirectoryImportController::class,'xmlTemplate']);
 Route::post('/{batch}/rollback',[\App\Http\Controllers\DirectoryImportController::class,'rollback'])->whereNumber('batch');
});

// V17: exact historical URLs matched to the equivalent seeded provider, not blanket redirects.
Route::get('/jobs/bdjobs.html',function(){ $entry=P::active()->where('slug','resource-bdjobs')->first();abort_unless($entry,404);return redirect('/entry/'.$entry->slug,301);});
Route::get('/tvradio/atnbangla.html',function(){ $entry=P::active()->where('slug','resource-atn-bangla')->first();abort_unless($entry,404);return redirect('/entry/'.$entry->slug,301);});


Route::view('/saved-resources','v17.favourites');

Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin/seo-audit')->group(function(){
 Route::get('/',[\App\Http\Controllers\SeoAuditController::class,'index']);
 Route::post('/run',[\App\Http\Controllers\SeoAuditController::class,'run'])->middleware('throttle:3,1');
});
