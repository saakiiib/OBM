<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {public function up():void {Schema::create('seo_pages',function(Blueprint $t){$t->id();$t->string('path',190)->unique();$t->string('title',180)->nullable();$t->string('description',320)->nullable();$t->boolean('noindex')->default(false);$t->timestamps();});} public function down():void {Schema::dropIfExists('seo_pages');}};
