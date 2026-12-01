<?php
namespace App\Http\Controllers;
use App\Models\{Entry,MediaGroup,Category,Submission};
use App\Services\{MediaDirectory,PublicationGuard,AdminActivity,ContentReview,MediaCsv};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class MediaController {
 public function show(Request $r,?string $slug=null){
  $group=$slug?MediaGroup::where('slug',$slug)->where('enabled',true)->firstOrFail():null;
  $v=$r->validate(['q'=>'nullable|string|max:100','page'=>'nullable|integer|min:1']);$query=MediaDirectory::query($group);
  if(!empty($v['q']))$query->where(fn($x)=>$x->where('title','like','%'.$v['q'].'%')->orWhere('title_bn','like','%'.$v['q'].'%')->orWhere('city','like','%'.$v['q'].'%'));
  $entries=MediaDirectory::order($query)->paginate(36)->withQueryString();if($entries->isEmpty()&&$r->integer('page',1)>1)abort(404);
  return view('media.index',['group'=>$group,'groups'=>MediaDirectory::groups(),'entries'=>$entries,'indexable'=>MediaDirectory::eligible($group)]);
 }
 public function admin(Request $r){
  $v=$r->validate(['q'=>'nullable|string|max:100','group'=>'nullable|integer|exists:media_groups,id','status'=>'nullable|in:published,pending,archived,rejected']);
  $q=Entry::where('type','directory')->whereHas('mediaGroups');
  if(!empty($v['q']))$q->where(fn($x)=>$x->where('title','like','%'.$v['q'].'%')->orWhere('title_bn','like','%'.$v['q'].'%')->orWhere('url','like','%'.$v['q'].'%'));
  if(!empty($v['group']))$q->whereHas('mediaGroups',fn($g)=>$g->where('media_groups.id',$v['group']));if(!empty($v['status']))$q->where('status',$v['status']);
  return view('admin.media.index',['entries'=>$q->with('mediaGroups')->latest()->paginate(30)->withQueryString(),'groups'=>MediaGroup::orderBy('sort_order')->get()]);
 }
 private function form(?Entry $entry=null,?Submission $submission=null){return view('admin.media.form',['entry'=>$entry,'submission'=>$submission,'groups'=>MediaGroup::orderBy('sort_order')->get(),'districts'=>RegionalController::districts(),'categories'=>Category::where('enabled',true)->orderBy('name')->get()]);}
 public function create(){return $this->form();}
 public function edit(Entry $entry){abort_unless($entry->type==='directory'&&$entry->mediaGroups()->exists(),404);return $this->form($entry);}
 public function submission(Submission $submission){abort_unless($submission->type==='newspaper'&&$submission->status==='pending'&&!$submission->media_entry_id,404);return $this->form(null,$submission);}
 public function inbox(){return view('admin.media.inbox',['submissions'=>Submission::where('type','newspaper')->latest()->paginate(25)]);}
 public function reject(Submission $submission){abort_unless($submission->type==='newspaper'&&$submission->status==='pending'&&!$submission->media_entry_id,404);DB::transaction(function()use($submission){$s=Submission::lockForUpdate()->findOrFail($submission->id);abort_unless($s->status==='pending'&&!$s->media_entry_id,409);$s->update(['status'=>'rejected']);AdminActivity::record('reject','submission',$s->id);});return back()->with('success','Submission rejected.');}
 public function save(Request $r,?Entry $entry=null){
  if($entry)abort_unless($entry->type==='directory'&&$entry->mediaGroups()->exists(),404);
  $v=$r->validate(['title'=>'required|string|max:255','title_bn'=>'nullable|string|max:255','summary'=>'required|string|min:20|max:10000','url'=>'required|url:http,https|max:2048','country'=>'required|string|max:100','city'=>'nullable|string|max:100','district'=>'nullable|string|max:80','region'=>'nullable|string|max:100','language'=>'required|in:bn,en,both,other','kind'=>'required|in:Newspaper,Online news,TV,Radio,News agency,Other','groups'=>'required|array|min:1|max:50','groups.*'=>'required|integer|distinct|exists:media_groups,id','category'=>'required|exists:categories,name','status'=>'required|in:pending,published,archived,rejected','featured'=>'nullable|boolean','sort_order'=>'required|integer|min:0|max:10000','reviewed'=>'nullable|boolean','submission_id'=>'nullable|integer|exists:submissions,id']);
  if(PublicationGuard::invalid($v['url'],$v['title']))return back()->withInput()->withErrors(['url'=>'Provide a genuine official publisher URL.']);
  if(!Category::where('name',$v['category'])->where('enabled',true)->exists())return back()->withInput()->withErrors(['category'=>'Choose an enabled directory category.']);
  if($dup=MediaDirectory::duplicate($v['url'],$entry?->id))return back()->withInput()->withErrors(['url'=>'An existing directory record uses this URL: '.$dup->title.' (ID '.$dup->id.'). Assign groups to the existing record instead.']);
  if($v['status']==='published'&&!$r->boolean('reviewed'))return back()->withInput()->withErrors(['reviewed'=>'Review the official website and description before publishing.']);
  $district=$v['district']??null;if($district){$d=RegionalController::districts()[$district]??null;if(!$d||$v['country']!=='Bangladesh')return back()->withInput()->withErrors(['district'=>'Select a valid Bangladesh district.']);$v['city']=$d['name'];$v['region']=$d['division'];}
  DB::transaction(function()use($v,$r,$entry){
   MediaDirectory::lockWrites();
   if($entry){$entry=Entry::lockForUpdate()->findOrFail($entry->id);abort_unless($entry->type==='directory'&&$entry->mediaGroups()->exists(),404);}
   if(MediaDirectory::duplicate($v['url'],$entry?->id))throw \Illuminate\Validation\ValidationException::withMessages(['url'=>'An existing listing has the same website URL.']);
   $submission=null;if(!empty($v['submission_id'])){$submission=Submission::lockForUpdate()->findOrFail($v['submission_id']);abort_unless($submission->type==='newspaper'&&$submission->status==='pending'&&!$submission->media_entry_id,409);}
   $details=$entry?->details??[];$details=array_merge($details,['subcategory'=>$v['kind'],'media_language'=>$v['language'],'media_region'=>$v['region']??null,'media_district'=>$v['district']??null,'media_featured'=>$r->boolean('featured'),'media_sort'=>$v['sort_order']]);
   $data=collect($v)->only(['title','summary','url','country','category','status'])->all()+['title_bn'=>$v['title_bn']??null,'city'=>$v['city']??null]+['details'=>$details,'verified_at'=>$r->boolean('reviewed')?now():null];
   if($v['status']==='published'&&$entry&&($entry->expires_at?->isPast()||$entry->deadline?->isPast()||$entry->event_start?->isPast()))abort(422,'Remove or update expired dates using the content editor before publishing.');
   if($entry&&$entry->url!==$v['url'])$data+=['link_checked_at'=>null,'link_status'=>null,'link_failures'=>0];
   if($entry)$entry->update($data);else $entry=Entry::create($data+['type'=>'directory','slug'=>'media-'.(Str::limit(Str::slug($v['title']),120,'')?:'publisher').'-'.Str::lower(Str::random(8)),'fingerprint'=>hash('sha256','v15-media:'.Str::uuid())]);
   $entry->mediaGroups()->sync($v['groups']);
   if($submission)$submission->update(['media_entry_id'=>$entry->id,'status'=>'reviewed']);
   AdminActivity::record('save','media',$entry->id,['groups'=>$v['groups'],'status'=>$v['status'],'submission_id'=>$submission?->id]);
  });return redirect('/admin/media')->with('success','Media listing saved.');
 }
 public function attach(Request $r){$v=$r->validate(['entry_id'=>'required|integer|exists:entries,id','groups'=>'required|array|min:1','groups.*'=>'integer|distinct|exists:media_groups,id']);$e=Entry::where('type','directory')->findOrFail($v['entry_id']);abort_unless($e->mediaGroups()->exists()||\App\Services\AdminAccess::allows($r->user(),'/admin/content/all'),403);DB::transaction(function()use($e,$v){$e->mediaGroups()->syncWithoutDetaching($v['groups']);AdminActivity::record('assign','media',$e->id,['groups'=>$v['groups']]);});return back()->with('success','Existing entry assigned; original URL and content preserved.');}
 public function check(Entry $entry){abort_unless($entry->type==='directory'&&$entry->mediaGroups()->exists(),404);$status=app(ContentReview::class)->check($entry);AdminActivity::record('check_link','media',$entry->id,['result'=>$status]);return back()->with('success','Link result: '.$status);}
 public function groups(){return view('admin.media.groups',['groups'=>MediaGroup::orderBy('sort_order')->get()]);}
 public function saveGroup(Request $r,?MediaGroup $group=null){$v=$r->validate(['name'=>'required|string|max:120','slug'=>['required','string','max:80','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',Rule::unique('media_groups','slug')->ignore($group?->id),Rule::notIn(['all'])],'description'=>'required|string|min:30|max:3000','sort_order'=>'required|integer|min:0|max:10000','enabled'=>'nullable|boolean','show_home'=>'nullable|boolean']);if($group)$v['slug']=$group->slug;$v['enabled']=$r->boolean('enabled');$v['show_home']=$r->boolean('show_home');DB::transaction(function()use($v,$group){if($group)$group->update($v);else $group=MediaGroup::create($v);AdminActivity::record('save','media_group',$group->id);});return back()->with('success','Media category saved.');}
 public function import(){ $counts=MediaDirectory::importCandidates();AdminActivity::record('import','media',0,$counts);return back()->with('success','Candidate import: '.$counts['created'].' pending added, '.$counts['matched'].' existing matched, '.$counts['skipped'].' skipped.'); }
 public function linkExisting(Request $r, Submission $submission){
  $v=$r->validate(['entry_id'=>'required|integer|exists:entries,id']);
  DB::transaction(function()use($submission,$v){$s=Submission::lockForUpdate()->findOrFail($submission->id);abort_unless($s->type==='newspaper'&&$s->status==='pending'&&!$s->media_entry_id,409);$e=Entry::where('type','directory')->whereHas('mediaGroups')->findOrFail($v['entry_id']);if(MediaDirectory::normalizeUrl($e->url)!==MediaDirectory::normalizeUrl((string)$s->website))throw \Illuminate\Validation\ValidationException::withMessages(['entry_id'=>'The existing media listing website must match the suggestion.']);$s->update(['media_entry_id'=>$e->id,'status'=>'reviewed']);AdminActivity::record('link_existing','submission',$s->id,['entry_id'=>$e->id]);});return back()->with('success','Suggestion linked to existing media listing. No duplicate created.');
 }
 public function csv(Request $r){$r->validate(['csv'=>'required|file|max:1024']);try{$result=MediaCsv::import($r->file('csv')->getRealPath());}catch(\InvalidArgumentException $e){return back()->withErrors(['csv'=>$e->getMessage()]);}AdminActivity::record('csv_import','media',0,['created'=>$result['created'],'duplicates'=>$result['duplicates'],'invalid'=>count($result['errors'])]);return back()->with('success','CSV import: '.$result['created'].' pending added, '.$result['duplicates'].' duplicates skipped, '.count($result['errors']).' invalid rows.')->with('media_csv_errors',array_slice($result['errors'],0,50));}
 public function template(){return response()->streamDownload(function(){$out=fopen('php://output','w');MediaCsv::write($out,MediaCsv::HEADERS);fclose($out);},'obm-media-import-template.csv',['Content-Type'=>'text/csv; charset=UTF-8']);}
 public function export(){return response()->streamDownload(function(){$out=fopen('php://output','w');MediaCsv::write($out,array_merge(MediaCsv::HEADERS,['status','link_status','id','profile_slug']));foreach(Entry::where('type','directory')->whereHas('mediaGroups')->with('mediaGroups')->orderBy('id')->lazyById(100) as $e){$d=$e->details??[];MediaCsv::write($out,[$e->title,$e->title_bn,$e->url,$e->mediaGroups->pluck('slug')->join('|'),$e->country,$d['media_district']??'',$d['media_region']??'',$e->city,$d['media_language']??'other',$d['subcategory']??'Other',$e->summary,$e->status,$e->link_status,$e->id,$e->slug]);}fclose($out);},'obm-media-export.csv',['Content-Type'=>'text/csv; charset=UTF-8']);}
 public function bulk(Request $r){$v=$r->validate(['ids'=>'required|array|min:1|max:100','ids.*'=>'required|integer|distinct|exists:entries,id','status'=>'required|in:pending,published,archived,rejected']);$changed=$skipped=0;DB::transaction(function()use($v,&$changed,&$skipped){MediaDirectory::lockWrites();foreach(Entry::where('type','directory')->whereHas('mediaGroups')->whereIn('id',$v['ids'])->lockForUpdate()->get() as $e){if($v['status']==='published'&&(!$e->verified_at||$e->link_status!=='reachable'||PublicationGuard::invalid($e->url,$e->title)||mb_strlen(trim((string)$e->summary))<20||$e->expires_at?->isPast()||$e->deadline?->isPast()||$e->event_start?->isPast())){$skipped++;continue;}$old=$e->status;$e->update(['status'=>$v['status']]);AdminActivity::record('bulk_status','media',$e->id,['from'=>$old,'to'=>$v['status']]);$changed++;}});return back()->with('success',"Updated $changed media records; skipped $skipped that require editorial and link review.");}
}
