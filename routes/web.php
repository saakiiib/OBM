<?php
use Illuminate\Support\Facades\Route; use App\Http\Controllers\{PortalController as P,AdminController as A};
Route::get('/',[P::class,'home']);Route::redirect('/index.html','/',301);Route::redirect('/submit.html','/submit',301);Route::view('/submit','submit');Route::post('/submit',[P::class,'submit'])->middleware('throttle:5,10');Route::get('/opportunities/{type}',[P::class,'index']);Route::get('/entry/{slug}',[P::class,'show']);Route::get('/sitemap.xml',[\App\Http\Controllers\SeoController::class,'sitemap']);Route::get('/robots.txt',fn()=>response("User-agent: *\nDisallow: /admin\nSitemap: ".\App\Services\Seo::url('/sitemap.xml')."\n",200,['Content-Type'=>'text/plain']));
Route::view('/admin/login','login')->name('login');Route::post('/admin/login',[A::class,'login'])->middleware('throttle:5,1');
Route::middleware(['auth',\App\Http\Middleware\AdminOnly::class])->prefix('admin')->group(function(){Route::get('/',[A::class,'dashboard']);Route::get('/content/{type}',[A::class,'content']);Route::get('/sources',[A::class,'sources']);Route::get('/submissions',[A::class,'submissions']);Route::get('/imports',[A::class,'imports']);Route::get('/categories',[\App\Http\Controllers\NavigationController::class,'categories']);Route::post('/categories/{category?}',[\App\Http\Controllers\NavigationController::class,'category']);Route::get('/menus',[\App\Http\Controllers\NavigationController::class,'menus']);Route::post('/menus/{menu?}',[\App\Http\Controllers\NavigationController::class,'menu']);Route::delete('/menus/{menu}',[\App\Http\Controllers\NavigationController::class,'remove']);Route::post('/logout',[A::class,'logout']);Route::post('/entries',[A::class,'entry']);Route::get('/entries/{entry}',fn(\App\Models\Entry $entry)=>view('edit',['entry'=>$entry]));Route::post('/entries/{entry}',[A::class,'entry']);Route::get('/activity',[A::class,'activity']);Route::post('/entries/{entry}/status',[A::class,'status']);Route::post('/entries/{entry}/verify',[A::class,'verify']);Route::post('/sources',[A::class,'source']);Route::post('/sources/{source}',[A::class,'source']);Route::post('/submissions/{submission}',[A::class,'submission']);});
Route::get('/scholarship-sources',fn()=>redirect('/categories/scholarship-providers',301));
Route::get('/directory.html',fn(\Illuminate\Http\Request $r)=>redirect('/opportunities/directory'.($r->filled('q')?'?'.http_build_query(['q'=>(string)$r->input('q')]):''),301));
Route::get('/ads.txt',function(){ $id=config('advertising.publisher');abort_unless(preg_match('/^pub-[0-9]{16}$/D',$id),404);return response('google.com, '.$id.', DIRECT, f08c47fec0942fa0'.PHP_EOL,200,['Content-Type'=>'text/plain']);});
Route::get('/profile-{slug}.html',fn(string $slug)=>redirect('/entry/'.$slug,301))->where('slug','[a-z0-9-]+');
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
