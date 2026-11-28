<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('sources',function(Blueprint $t){$t->text('rights_note')->nullable();});Schema::table('entries',function(Blueprint $t){$t->timestamp('source_published_at')->nullable()->index();});}
 public function down():void {Schema::table('entries',fn(Blueprint $t)=>$t->dropColumn('source_published_at'));Schema::table('sources',fn(Blueprint $t)=>$t->dropColumn('rights_note'));}
};
