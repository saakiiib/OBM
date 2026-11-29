<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
 Schema::create('website_settings',function(Blueprint $t){$t->string('key')->primary();$t->text('value');});
 Schema::create('missions',function(Blueprint $t){$t->id();$t->string('code')->unique();foreach(['country','city','region','kind'] as $f)$t->string($f);$t->string('url',2048);$t->string('source_url',2048);$t->text('notes')->nullable();$t->boolean('enabled')->default(true);$t->timestamps();});
 Schema::table('sources',function(Blueprint $t){$t->boolean('auto_publish')->default(false);$t->string('keywords')->nullable();$t->unsignedTinyInteger('pages')->default(1);});
 foreach(json_decode(file_get_contents(database_path('missions-v13.json')),true,512,JSON_THROW_ON_ERROR) as $row)DB::table('missions')->insert($row+['created_at'=>now(),'updated_at'=>now()]);
 }
 public function down():void {Schema::table('sources',fn(Blueprint $t)=>$t->dropColumn(['auto_publish','keywords','pages']));Schema::dropIfExists('missions');Schema::dropIfExists('website_settings');}
};