<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
use App\Services\PublicationGuard;
return new class extends Migration {
 public function up():void {
  Schema::table('entries',function(Blueprint $t){$t->text('editorial_note')->nullable();$t->unsignedInteger('link_failures')->default(0);$t->index(['status','link_checked_at'],'entries_review_queue');});
  DB::table('entries')->select('id','url','title','status')->chunkById(200,function($rows){foreach($rows as $e)if(PublicationGuard::invalid($e->url,$e->title)){DB::table('entries')->where('id',$e->id)->update(['status'=>$e->status==='archived'?'archived':'rejected','link_status'=>'placeholder','editorial_note'=>'V14: invalid or demonstration source; review before publishing.','updated_at'=>now()]);}});
 }
 public function down():void {Schema::table('entries',function(Blueprint $t){$t->dropIndex('entries_review_queue');$t->dropColumn(['editorial_note','link_failures']);});}
};
