<?php namespace App\Http\Controllers;
use App\Models\{Entry,Submission,Category}; use Illuminate\Http\Request; use Illuminate\Support\Facades\{Mail,Log}; use Illuminate\Support\Str;
class PortalController {
 public static function active(){return Entry::where('status','published')->where(fn($q)=>$q->where('type','!=','news')->orWhereNull('source_id')->orWhereIn('source_id',\App\Models\Source::where('enabled',true)->whereNotNull('rights_note')->where('rights_note','!=','')->select('id')))->where(fn($q)=>$q->where('type','!=','directory')->orWhereNull('category')->orWhereIn('category',Category::where('enabled',true)->select('name')))->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()))->where(fn($q)=>$q->whereNull('deadline')->orWhere('deadline','>',now()))->where(fn($q)=>$q->whereNull('event_start')->orWhere('event_start','>',now()));}
 public function home(Request $request){
  $enabled=Category::where('enabled',true)->orderBy('sort_order')->get();
  $bySlug=$enabled->keyBy('slug');
  $resources=function(string $category,array $preferred=[],int $limit=6) use ($bySlug){
   $cat=$bySlug->get($category); if(!$cat)return collect();
   $query=self::active()->where('type','directory')->where('category',$cat->name)->whereNotNull('url');
   if($preferred)$query->whereIn('slug',$preferred);
   $rows=$preferred?$query->get():$query->orderBy('title')->limit($limit)->get();
   return $preferred?$rows->sortBy(fn($e)=>array_search($e->slug,$preferred,true))->take($limit)->values():$rows;
  };
  // Curated publisher groups use published directory records, never sample headlines.
  $bangla=['resource-prothom-alo','resource-bangladesh-pratidin','resource-jugantor','resource-kaler-kantho','resource-samakal','resource-ittefaq','resource-manab-zamin','resource-janakantha','resource-bangla-tribune','resource-jago-news-24'];
  $english=['resource-the-daily-star','resource-dhaka-tribune','resource-new-age','resource-bdnews24-com','resource-the-business-standard','resource-the-financial-express','resource-daily-sun'];
  $international=['resource-bbc-bangla','resource-voa','resource-dw'];
  $regional=['resource-anandabazar-patrika','resource-ei-samay','resource-sangbad-pratidin','resource-aajkaal'];
  $publisherRows=function(array $slugs){return self::active()->where('type','directory')->whereIn('slug',$slugs)->whereNotNull('url')->get()->sortBy(fn($e)=>array_search($e->slug,$slugs,true))->values();};
  $defs=\App\Services\DirectoryV15::GROUPS;
  $mediaTabs=collect($defs)->map(fn($v)=>$v[0])->all();
  $selected=$request->query('media','bangla'); if(!is_string($selected)||!isset($mediaTabs[$selected]))$selected='bangla';
  $mediaGroups=['bangla'=>$publisherRows($bangla),'english'=>$publisherRows($english),'international'=>$publisherRows($international),'west-bengal'=>$publisherRows($regional)];
  $mediaDestinations=[];
  foreach($defs as $key=>[$label,$slugs]){
   if($key==='all')continue;
   $items=$mediaGroups[$key]??collect();
   $categoriesForGroup=$bySlug->only($slugs);
   $mediaDestinations[$key]='/media-directory?group='.$key;
   foreach($categoriesForGroup as $cat){
    $rows=$resources($cat->slug,[],300);
    if($key==='bangla' && $cat->slug==='news-media')$rows=$rows->filter(fn($e)=>strtolower($e->details['subcategory']??'')==='bangla news');
    $items=$items->concat($rows);
   }
   if($key==='tv-radio')$items=$items->concat($resources('news-media',[],300)->filter(fn($e)=>preg_match('/tv|radio|television|broadcast/i',$e->details['subcategory']??'')));
   if($key==='uk')$items=$items->concat($resources('probashi-media',[],300)->filter(fn($e)=>in_array($e->country,['United Kingdom','UK','GB'],true)));
   $mediaGroups[$key]=$items->unique('id')->values();
  }
  $mediaGroups['all']=collect($mediaGroups)->flatten(1)->unique('id')->values();
  $mediaDestinations['all']='/media-directory';
  $papers=$mediaGroups[$selected]->take(48);
  $popular=$mediaGroups['bangla']->take(8);
  $tv=['resource-somoy-tv','resource-channel-i','resource-independent-tv','resource-atn-bangla','resource-bangladesh-betar','resource-radio-foorti'];
  $gov=['bangladesh-national-portal','mygov-bd','passport-bangladesh','nid-bangladesh','birth-registration','resource-e-return','resource-land-services','brta'];
  $uni=['university-of-dhaka','buet','jahangirnagar-university','rajshahi-university','chittagong-university','north-south-university'];
  return view('home',['categories'=>$enabled->where('featured',true)->values(),'availableCategories'=>$bySlug,
   'groups'=>collect(['job','scholarship','event','news'])->mapWithKeys(fn($t)=>[$t=>($t==='news'?NewsController::query()->orderByDesc('source_published_at'):self::active()->where('type',$t)->latest())->limit(6)->get()]),
   'opportunitySourceNames'=>\App\Models\Source::pluck('name','id'),
   'featured'=>self::active()->where('type','directory')->whereNotNull('verified_at')->latest()->limit(6)->get(),
   'mediaDestinations'=>$mediaDestinations,'mediaGroups'=>collect($mediaGroups)->map(fn($items)=>collect($items)->take(48)), 'papers'=>$papers,'popularPapers'=>$popular,'mediaTabs'=>$mediaTabs,'selectedMedia'=>$selected,'directoryPreview'=>self::active()->where('type','directory')->whereNotNull('url')->orderBy('title')->limit(8)->get(),'abroadResources'=>$resources('bangladesh-abroad',[],8),'overseasJobs'=>$publisherRows(['resource-uk-jobs','resource-saudi-arabia-jobs','resource-uae-jobs','resource-qatar-jobs','resource-europe-jobs','resource-nhs-jobs','resource-reed','resource-usajobs']),'broadcast'=>$resources('news-media',$tv,6),'universities'=>$resources('education',$uni,6),'government'=>$resources('government',$gov,8),
   'fallbacks'=>['job'=>$resources('jobs',[],5),'scholarship'=>$resources('scholarship-providers',[],5),'event'=>$resources('community-resources',[],5),'news'=>$popular->take(5)]]);
 }
 public function mediaDirectory(Request $r){
  $r->validate(['group'=>'nullable|string|max:40','q'=>'nullable|string|max:100','country'=>'nullable|string|max:100']);
  $defs=\App\Services\DirectoryV15::GROUPS;$group=$r->query('group','all');abort_unless(isset($defs[$group]),404);
  $slugs=$group==='all'?collect($defs)->flatMap(fn($v)=>$v[1])->unique()->all():$defs[$group][1];
  $cats=Category::where('enabled',true)->whereIn('slug',$slugs)->get();
  $national=Category::where('slug','news-media')->where('enabled',true)->value('name');
  $probashi=Category::where('slug','probashi-media')->where('enabled',true)->value('name');
  $legacy=[
   'bangla'=>['resource-prothom-alo','resource-bangladesh-pratidin','resource-jugantor','resource-kaler-kantho','resource-samakal','resource-ittefaq','resource-manab-zamin','resource-janakantha','resource-bangla-tribune','resource-jago-news-24'],
   'english'=>['resource-the-daily-star','resource-dhaka-tribune','resource-new-age','resource-bdnews24-com','resource-the-business-standard','resource-the-financial-express','resource-daily-sun'],
   'international'=>['resource-bbc-bangla','resource-voa','resource-dw'],
   'west-bengal'=>['resource-anandabazar-patrika','resource-ei-samay','resource-sangbad-pratidin','resource-aajkaal']];
  $query=self::active()->where('type','directory')->where(function($q)use($group,$cats,$national,$probashi,$legacy){
   $names=$cats->pluck('name');
   if($group==='bangla' && $national){$q->whereIn('category',$names->reject(fn($n)=>$n===$national)->values())->orWhere(fn($x)=>$x->where('category',$national)->where('details->subcategory','Bangla news'));}
   else $q->whereIn('category',$names);
   if(isset($legacy[$group]))$q->orWhereIn('slug',$legacy[$group]);
   if($group==='all')$q->orWhereIn('slug',array_merge(...array_values($legacy)));
   if($group==='tv-radio' && $national)$q->orWhere(fn($x)=>$x->where('category',$national)->where(fn($y)=>$y->where('details->subcategory','like','%TV%')->orWhere('details->subcategory','like','%radio%')->orWhere('details->subcategory','like','%television%')->orWhere('details->subcategory','like','%broadcast%')));
   if($group==='uk' && $probashi)$q->orWhere(fn($x)=>$x->where('category',$probashi)->whereIn('country',['United Kingdom','UK','GB']));
  });
  if($r->filled('q')){$term=$r->input('q');$query->where(fn($q)=>$q->where('title','like','%'.$term.'%')->orWhere('title_bn','like','%'.$term.'%'));}
  if($r->filled('country'))$query->where('country',$r->input('country'));
  return view('media-directory-v15',['defs'=>$defs,'group'=>$group,'entries'=>$query->orderBy('title')->paginate(36)->withQueryString()]);
 }
 public function categories(){return view('categories',['categories'=>Category::where('enabled',true)->orderBy('sort_order')->get(),'counts'=>self::active()->where('type','directory')->selectRaw('category,count(*) as total')->groupBy('category')->pluck('total','category')]);}
 public function category(Request $r,string $slug){$category=Category::where('slug',$slug)->where('enabled',true)->firstOrFail();return $this->index($r,'directory',$category);}
 public function index(Request $r,string $type,?Category $category=null){abort_unless(array_key_exists($type,config('obm.types')),404);$q=$this->active()->where('type',$type);if($category)$q->where('category',$category->name);$r->validate(['q'=>'nullable|string|max:100','country'=>'nullable|string|max:100','category'=>'nullable|string|max:120','institution'=>'nullable|in:public,private']);if($category?->slug==='education' && $r->filled('institution'))$q->where('details->subcategory',$r->input('institution')==='public'?'Public University':'Private University');if(!$category&&$type==='directory'&&$r->filled('category')){$selected=Category::where('slug',$r->input('category'))->where('enabled',true)->first();if($selected)$q->where('category',$selected->name);else $q->whereRaw('1=0');}if($r->filled('q')){$s=mb_substr((string)$r->input('q'),0,100);$q->where(fn($a)=>$a->where('title','like','%'.$s.'%')->orWhere('title_bn','like','%'.$s.'%')->orWhere('summary','like','%'.$s.'%'));}if($r->filled('country'))$q->where('country',mb_substr((string)$r->input('country'),0,100));return view('entries',['category'=>$category,'directoryCategories'=>Category::where('enabled',true)->orderBy('sort_order')->get(),'type'=>$type,'sourceNames'=>\App\Models\Source::pluck('name','id'),'entries'=>$q->latest()->paginate(24)->withQueryString(),'countries'=>$this->active()->where('type',$type)->whereNotNull('country')->distinct()->orderBy('country')->pluck('country')]);}
 public function show(string $slug){return view('entry',['entry'=>$this->active()->where('slug',$slug)->firstOrFail()]);}
 public function legacy(string $page='index'){ $map=['news-media'=>'news-media','education'=>'education','health'=>'health','government'=>'government','business'=>'business','travel'=>'travel','jobs'=>'jobs','abroad'=>'bangladesh-abroad','community'=>'community-resources'];if(isset($map[$page]))return redirect('/categories/'.$map[$page],301);if($page==='categories')return redirect('/categories',301);abort_unless(preg_match('/^[a-z0-9-]+$/D',$page),404);$file=resource_path('views/legacy/'.$page.'.html');abort_unless(is_file($file),404);$html=file_get_contents($file);$html=str_replace('href="styles.css"','href="/styles.css?v=4.4"',$html);$html=str_replace('https://www.onlinebanglamedia.com',rtrim(\App\Services\Seo::url(),'/'),$html);$html=preg_replace('~<nav\b[^>]*>.*?</nav>~is','',$html,1);$nav=view('public-nav')->render();$html=preg_replace_callback('~</header>~i',fn($m)=>$m[0].$nav,$html,1);$html=str_replace('</head>','<link rel="stylesheet" href="/portal-v44.css"></head>',$html);if($page==='index'){$html=preg_replace('/<main\b[^>]*>/i','$0'.view('ad-slot',['slot'=>'home_top'])->render(),$html,1);$html=str_replace('</main>',view('promotion')->render().view('ad-slot',['slot'=>'home_bottom'])->render().'</main>',$html);}elseif(in_array($page,['news-media','education','jobs','business','travel','categories','community','abroad'])){$html=str_replace('</main>',view('ad-slot',['slot'=>'category_bottom'])->render().'</main>',$html);}return response($html);}
 public function submit(Request $r){abort_if($r->filled('company_fax'),422);$data=$r->validate(['name'=>'required|string|max:150','email'=>'required|email:rfc|max:254','type'=>'required|in:new,correction,broken,job,scholarship,event,general','listing'=>'required|string|max:200','category'=>'nullable|string|max:100','region'=>'nullable|string|max:100','website'=>'nullable|url:http,https|max:2048','message'=>'required|string|max:4000','consent'=>'accepted']);unset($data['consent']);$s=Submission::create($data+['reference'=>strtoupper(Str::random(12)),'consented_at'=>now()]);try{Mail::raw("Reference: {$s->reference}\n".json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),fn($m)=>$m->to(config('obm.recipient'))->replyTo($s->email)->subject('OBM submission '.$s->reference));$s->update(['emailed_at'=>now()]);}catch(\Throwable $e){Log::warning('Submission email failed',['id'=>$s->id]);}return back()->with('success','Submission saved for review. Reference: '.$s->reference);}
 public function sitemap(){ $urls=[url('/'),url('/submit')];$urls[]=url('/categories');$urls[]=url('/districts');$urls[]=url('/probashi');foreach(RegionalController::districts() as $slug=>$d)if(self::active()->where('type','directory')->whereIn('country',['Bangladesh','BD'])->where('city',$d['name'])->exists())$urls[]=url('/districts/'.$slug);foreach(RegionalController::countries() as $slug=>$c)if(self::active()->where('type','directory')->whereIn('country',$c)->exists())$urls[]=url('/probashi/'.$slug);if(NewsController::query()->exists())$urls[]=url('/live-news');foreach(['bangla','privacy','emergency'] as $p)$urls[]=url('/'.$p.'.html');foreach(Category::where('enabled',true)->get() as $c)if(self::active()->where('type','directory')->where('category',$c->name)->exists())$urls[]=url('/categories/'.$c->slug);foreach(config('obm.types') as $t=>$label)if($this->active()->where('type',$t)->exists())$urls[]=url('/opportunities/'.$t);foreach($this->active()->where(fn($q)=>$q->where('type','!=','directory')->orWhereNotNull('verified_at'))->select('slug')->cursor() as $e)$urls[]=url('/entry/'.$e->slug);$xml='<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';foreach($urls as $u)$xml.='<url><loc>'.htmlspecialchars($u,ENT_XML1).'</loc></url>';return response($xml.'</urlset>',200,['Content-Type'=>'application/xml']);}
}
