<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;use App\Models\Source;
class NewsController {
 public static function query(){return PortalController::active()->where('type','news')->whereNotNull('source_published_at')->where('source_published_at','<=',now())->whereIn('source_id',Source::where('type','news')->where('enabled',true)->whereNotNull('rights_note')->where('rights_note','!=','')->select('id'));}
 public function index(Request $r){$r->validate(['source'=>'nullable|integer|min:1']);$q=self::query();if($r->filled('source'))$q->where('source_id',$r->integer('source'));$items=\App\Services\Seo::page($q->orderByDesc('source_published_at')->orderByDesc('id')->paginate(30)->withQueryString());return view('live-news',['items'=>$items,'sources'=>Source::whereIn('id',self::query()->select('source_id'))->orderBy('name')->get(),'names'=>Source::pluck('name','id')]);}
}
