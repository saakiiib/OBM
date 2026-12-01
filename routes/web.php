<?php
use Illuminate\Support\Facades\Route; use App\Http\Controllers\{PortalController as P,AdminController as A,SeoAuditController};
Route::get('/',[P::class,'home']);Route::redirect('/index.html','/',301);Route::redirect('/submit.html','/submit',301);Route::view('/submit','submit');Route::post('/submit',[P::class,'submit'])->middleware('throttle:5,10');Route::get('/opportunities/{type}',[P::class,'index']);Route::get('/entry/{slug}',[P::class,'show']);Route::get('/sitemap.xml',[\App\Http\Controllers\SeoController::class,'sitemap']);Route::get('/robots.txt',fn()=>response("User-agent: *\nDisallow: /admin\nSitemap: ".\App\Services\Seo::url('/sitemap.xml')."\n",200,['Content-Type'=>'text/plain']));
Route::view('/admin/login','login')->name('login');Route::post('/admin/login',[A::class,'login'])->middleware('throttle:5,1');
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){Route::get('/',[A::class,'dashboard']);Route::get('/content/{type}',[A::class,'content']);Route::get('/sources',[A::class,'sources']);Route::get('/submissions',[A::class,'submissions']);Route::get('/imports',[A::class,'imports']);Route::get('/categories',[\App\Http\Controllers\NavigationController::class,'categories']);Route::post('/categories/{category?}',[\App\Http\Controllers\NavigationController::class,'category']);Route::get('/menus',[\App\Http\Controllers\NavigationController::class,'menus']);Route::post('/menus/{menu?}',[\App\Http\Controllers\NavigationController::class,'menu']);Route::delete('/menus/{menu}',[\App\Http\Controllers\NavigationController::class,'remove']);Route::post('/logout',[A::class,'logout']);Route::post('/entries',[A::class,'entry']);Route::get('/entries/{entry}',fn(\App\Models\Entry $entry)=>view('edit',['entry'=>$entry]));Route::post('/entries/{entry}',[A::class,'entry']);Route::get('/activity',[A::class,'activity']);Route::post('/entries/{entry}/status',[A::class,'status']);Route::post('/entries/{entry}/verify',[A::class,'verify']);Route::post('/sources',[A::class,'source']);Route::post('/sources/{source}',[A::class,'source']);Route::post('/submissions/{submission}',[A::class,'submission']);});
Route::get('/scholarship-sources',fn()=>redirect('/categories/scholarship-providers',301));
Route::get('/directory.html',fn(\Illuminate\Http\Request $r)=>redirect('/opportunities/directory'.($r->filled('q')?'?'.http_build_query(['q'=>(string)$r->input('q')]):''),301));
Route::get('/ads.txt',function(){ $id=config('advertising.publisher');abort_unless(preg_match('/^pub-[0-9]{16}$/D',$id),404);return response('google.com, '.$id.', DIRECT, f08c47fec0942fa0'.PHP_EOL,200,['Content-Type'=>'text/plain']);});
Route::get('/profile-{slug}.html',function(string $slug){if(\App\Http\Controllers\PortalController::active()->where('slug',$slug)->exists())return redirect('/entry/'.$slug,301);abort(410);})->where('slug','[a-z0-9-]+');
Route::get('/listing.html',function(\Illuminate\Http\Request $r){$id=$r->input('id');$entry=is_string($id)&&preg_match('/^[a-z0-9-]+$/D',$id)?\App\Http\Controllers\PortalController::active()->where('slug',$id)->first():null;return redirect($entry?'/entry/'.$entry->slug:'/opportunities/directory',301);});
Route::permanentRedirect('/english-news-paper/thedailystar.html','/entry/resource-the-daily-star');
// Verified historical newspaper/job paths from the legacy audit. Each destination is a live entry.
Route::permanentRedirect('/bangla-news-paper/prothom-alo.html','/entry/resource-prothom-alo');
Route::permanentRedirect('/bangla-news-paper/jugantor.html','/entry/resource-jugantor');
Route::permanentRedirect('/english-news-paper/daily-sun.html','/entry/resource-daily-sun');
Route::permanentRedirect('/jobs/bdjobs.html','/entry/resource-bdjobs');
// Genuine old section pages with a relevant current hub (from the indexed legacy inventory).
Route::permanentRedirect('/regional/dailykaratoa.html','/categories/news-media');
Route::permanentRedirect('/jobs/totaljobs.html','/opportunities/job');
// Retire obsolete Joomla/K2 paths explicitly. They are not content and must not fall through to a 200.
Route::any('/component/k2/{path?}',fn()=>abort(410))->where('path','.*');
Route::any('/index.php/{path?}',fn()=>abort(410))->where('path','.*');
// Old multi-level Joomla/K2 article URLs: map the final slug to an existing entry, otherwise retire with 410.
Route::get('/{path}.html',function(string $path){
  $base=basename($path);
  $slug=preg_replace('/^\d+-/','',$base);
  if(\App\Http\Controllers\PortalController::active()->where('slug',$slug)->exists())return redirect('/entry/'.$slug,301);
  abort(410);
})->where('path','.+/[^/]+');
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
Route::get('/website',[\App\Http\Controllers\WebsiteController::class,'index']);Route::post('/website',[\App\Http\Controllers\WebsiteController::class,'save']);Route::get('/health',[\App\Http\Controllers\WebsiteController::class,'health']);Route::get('/seo-audit',[SeoAuditController::class,'index']);Route::post('/seo-audit/run',[SeoAuditController::class,'run'])->middleware('throttle:6,1');Route::get('/missions',[\App\Http\Controllers\MissionController::class,'admin']);Route::post('/missions/{id?}',[\App\Http\Controllers\MissionController::class,'save'])->whereNumber('id');
Route::post('/sources/{source}/run',[\App\Http\Controllers\ImportController::class,'run'])->middleware('throttle:3,1');});

Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){Route::get('/guides',[\App\Http\Controllers\WebsiteController::class,'guides']);Route::post('/guides/{slug}/{lang}',[\App\Http\Controllers\WebsiteController::class,'saveGuide'])->where('lang','en|bn');});

Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){
 Route::get('/content-health',[\App\Http\Controllers\ContentReviewController::class,'index']);
 Route::post('/entries/{entry}/check-link',[\App\Http\Controllers\ContentReviewController::class,'check'])->middleware('throttle:6,1');
 Route::post('/entries-bulk',[\App\Http\Controllers\ContentReviewController::class,'bulk']);
 Route::get('/entries-export',[\App\Http\Controllers\ContentReviewController::class,'export']);
});

// V15: account administration and role-gated media workflows.
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){
 Route::get('/users',[\App\Http\Controllers\AdminAccountController::class,'index']);
 Route::post('/users/{user?}',[\App\Http\Controllers\AdminAccountController::class,'save'])->whereNumber('user');
 Route::get('/account',[\App\Http\Controllers\AdminAccountController::class,'account']);
 Route::post('/account/password',[\App\Http\Controllers\AdminAccountController::class,'password'])->middleware('throttle:5,1');
});

Route::get('/media',[\App\Http\Controllers\MediaController::class,'show']);
Route::redirect('/media/all','/media',301);
Route::get('/media/{slug}',[\App\Http\Controllers\MediaController::class,'show'])->where('slug','[a-z0-9-]+');
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin/media')->group(function(){
 $controller=\App\Http\Controllers\MediaController::class;
 Route::get('/',$controller.'@admin');
 Route::get('/create',$controller.'@create');
 Route::get('/groups',$controller.'@groups');
 Route::post('/groups/{group?}',$controller.'@saveGroup')->whereNumber('group');
 Route::get('/submissions',$controller.'@inbox');
 Route::get('/submissions/{submission}',$controller.'@submission')->whereNumber('submission');
 Route::post('/submissions/{submission}/reject',$controller.'@reject')->whereNumber('submission');
 Route::post('/submissions/{submission}/link',$controller.'@linkExisting')->whereNumber('submission');
 Route::post('/csv',$controller.'@csv')->middleware('throttle:2,1');
 Route::get('/template',$controller.'@template');
 Route::get('/export',$controller.'@export');
 Route::post('/bulk',$controller.'@bulk');
 Route::post('/import',$controller.'@import')->middleware('throttle:2,1');
 Route::post('/attach',$controller.'@attach');
 Route::get('/{entry}',$controller.'@edit')->whereNumber('entry');
 Route::post('/{entry?}',$controller.'@save')->whereNumber('entry');
 Route::post('/{entry}/check',$controller.'@check')->whereNumber('entry')->middleware('throttle:6,1');
});
