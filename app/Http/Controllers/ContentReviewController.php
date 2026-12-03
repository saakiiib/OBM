<?php
namespace App\Http\Controllers;
use App\Models\Entry;
use App\Services\{ContentReview,AdminActivity,PublicationGuard};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ContentReviewController {
 public function index(Request $r){$v=$r->validate(['condition'=>'nullable|in:unchecked,not_found,placeholder,redirect_review,other']);$q=Entry::query();switch($v['condition']??''){case 'unchecked':$q->whereNull('link_checked_at');break;case 'other':$q->whereNotNull('link_status')->whereNotIn('link_status',['reachable','not_found','placeholder','redirect_review']);break;case '':$q->where(fn($a)=>$a->whereNull('link_status')->orWhere('link_status','!=','reachable'));break;default:$q->where('link_status',$v['condition']);}
 return view('admin.content-health',['entries'=>$q->orderByDesc('id')->paginate(30)->withQueryString(),'counts'=>Entry::selectRaw('link_status,count(*) as total')->groupBy('link_status')->pluck('total','link_status')]);}
 public function check(Entry $entry){$status=app(ContentReview::class)->check($entry);AdminActivity::record('check_link','entry',$entry->id,['result'=>$status]);return back()->with('success','Link result: '.$status);}
 public function bulk(Request $r){return $this->applyBulk($r,false);}
 public function applyBulk(Request $r,bool $mediaOnly=false){
  $v=$r->validate(['ids'=>'required|array|min:1|max:100','ids.*'=>'required|integer|distinct|exists:entries,id','status'=>'required|in:pending,published,rejected,archived,reviewed','confirmed'=>'nullable|accepted']);
  $confirmed=$r->boolean('confirmed');$changed=0;$skipped=[];
  DB::transaction(function()use($v,$confirmed,$mediaOnly,&$changed,&$skipped){
   $query=Entry::whereIn('id',$v['ids']);if($mediaOnly)$query->where('type','directory')->whereHas('mediaGroups');
   foreach($query->lockForUpdate()->get() as $e){
    $action=$v['status'];$reason=null;
    if($action==='reviewed'&&(!$confirmed||$e->type!=='directory'))$reason='Confirm manual review of directory entries';
    if(!$reason&&in_array($action,['published','reviewed'],true))$reason=\App\Services\ReviewPolicy151::reason($e,$confirmed);
    if($reason){$skipped[]=$e->title.' (ID '.$e->id.'): '.$reason;continue;}
    $old=$e->status;$values=$action==='reviewed'?[]:['status'=>$action];
    if($confirmed&&in_array($action,['published','reviewed'],true)&&$e->type==='directory')$values['verified_at']=now();
    $e->update($values);AdminActivity::record('bulk_status','entry',$e->id,['from'=>$old,'to'=>$e->status,'manual_confirmation'=>$confirmed,'action'=>$action]);$changed++;
   }
  });return back()->with('success',"Updated $changed of ".count($v['ids'])." selected entries on this page.")->with('review_skipped',$skipped);
 }
 public function export(){return response()->streamDownload(function(){$out=fopen('php://output','w');fputcsv($out,['id','type','title','title_bn','category','country','city','url','status','link_status']);foreach(Entry::orderBy('id')->cursor() as $e){$row=[];foreach(['id','type','title','title_bn','category','country','city','url','status','link_status'] as $f){$value=(string)$e->$f;$row[]=preg_match('/^[\s]*[=+@-]/u',$value)?"'".$value:$value;}fputcsv($out,$row);}fclose($out);},'obm-directory-export.csv',['Content-Type'=>'text/csv; charset=UTF-8']);}
}
