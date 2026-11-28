<?php
namespace App\Http\Controllers;
use App\Models\CommercialCampaign;
use App\Services\AdminActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class AdvertisingController {
 public function index(){return view('admin.advertising',['campaigns'=>CommercialCampaign::all()->keyBy('slot')]);}
 public function save(Request $r,int $slot){abort_unless($slot>=1&&$slot<=3,404);$v=$r->validate(['title'=>'required|string|max:100','description'=>'required|string|max:300','url'=>'required|url:https|max:2048','enabled'=>'nullable|boolean','starts_at'=>'nullable|date','ends_at'=>'nullable|date'.($r->filled('starts_at')?'|after:starts_at':''),'image'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:1024|dimensions:max_width=1600,max_height=1000']);$v['enabled']=$r->boolean('enabled');unset($v['image']);if($r->hasFile('image')){$file=$r->file('image');$ext=$file->guessExtension();abort_unless(in_array($ext,['jpg','jpeg','png','webp'],true),422);$name=Str::uuid().'.'.$ext;$file->move(public_path('assets/commercial'),$name);$v['image_path']='assets/commercial/'.$name;}$c=CommercialCampaign::updateOrCreate(['slot'=>$slot],$v);AdminActivity::record('save','commercial_campaign',$c->id);return back()->with('success','Campaign saved.');}
 public static function slots():array {$slots=config('advertising.commercial_slots',[]);foreach(CommercialCampaign::where('enabled',true)->where(fn($q)=>$q->whereNull('starts_at')->orWhere('starts_at','<=',now()))->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>',now()))->get() as $c){$slots[$c->slot-1]=['badge'=>'Advertisement','title'=>$c->title,'description'=>$c->description,'url'=>$c->url,'cta'=>'Learn more','image'=>$c->image_path];}return $slots;}
}
