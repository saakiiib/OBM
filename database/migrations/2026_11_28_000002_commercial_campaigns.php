<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('commercial_campaigns',function(Blueprint $t){$t->id();$t->unsignedTinyInteger('slot')->unique();$t->string('title');$t->text('description');$t->string('url',2048);$t->string('image_path')->nullable();$t->boolean('enabled')->default(false);$t->timestamp('starts_at')->nullable();$t->timestamp('ends_at')->nullable();$t->timestamps();});}
 public function down():void {Schema::dropIfExists('commercial_campaigns');}
};
