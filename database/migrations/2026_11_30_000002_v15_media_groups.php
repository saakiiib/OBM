<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::create('media_groups',function(Blueprint $t){$t->id();$t->string('slug',80)->unique();$t->string('name',120);$t->text('description');$t->boolean('enabled')->default(true);$t->boolean('show_home')->default(true);$t->unsignedInteger('sort_order')->default(100);$t->timestamps();});
  Schema::create('entry_media_group',function(Blueprint $t){$t->foreignId('entry_id')->constrained()->cascadeOnDelete();$t->foreignId('media_group_id')->constrained()->cascadeOnDelete();$t->primary(['entry_id','media_group_id']);});
  Schema::table('submissions',function(Blueprint $t){$t->foreignId('media_entry_id')->nullable()->constrained('entries')->nullOnDelete();});
  $groups=[
   'bangla'=>['Bangla News','Bangladesh national Bengali newspapers and online news portals. Browse publisher profiles and visit their original websites.'],
   'english'=>['English News','English-language newspapers and news portals covering Bangladesh, business, politics and current affairs.'],
   'regional'=>['Regional Bangladesh','Local newspapers and news portals across the eight divisions of Bangladesh. Find district-level sources and suggest missing publications.'],
   'west-bengal'=>['West Bengal','Bengali and English news sources from Kolkata and across West Bengal, India.'],
   'tripura'=>['Tripura','Newspapers and news portals serving Tripura, including Bengali and English publications.'],
   'assam'=>['Assam','Bengali and other news sources from Assam and the Barak Valley in India.'],
   'india'=>['India National','Indian national newspapers, news agencies and television news websites.'],
   'uk'=>['United Kingdom','UK national newspapers and broadcasters covering British and international news.'],
   'international'=>['International Bangla','Bengali-language services of international news organisations.'],
   'world-news'=>['World News','International news agencies and publishers from around the world.'],
   'probashi'=>['Probashi','Bengali diaspora newspapers and media serving communities overseas.'],
   'tv-radio'=>['TV & Radio','Television news channels, broadcasters and radio stations.'],
  ];$i=0;
  foreach($groups as $slug=>$g)DB::table('media_groups')->insert(['slug'=>$slug,'name'=>$g[0],'description'=>$g[1],'sort_order'=>++$i*10,'created_at'=>now(),'updated_at'=>now()]);
  // Backfill existing records without touching their URLs, status, summaries or SEO overrides.
  $ids=DB::table('media_groups')->pluck('id','slug');
  $candidates=json_decode(file_get_contents(database_path('media-v15.json')),true,512,JSON_THROW_ON_ERROR);
  $known=[];foreach($candidates as $c)$known[$c['slug']]=$c['groups'];
  DB::table('entries')->where('type','directory')->orderBy('id')->chunkById(200,function($rows)use($ids,$known){foreach($rows as $e){
   $groups=$known[$e->slug]??[];
   if(!$groups){$details=json_decode($e->details??'{}',true)?:[];$sub=strtolower($details['subcategory']??'');$category=strtolower($e->category??'');
    $groups=match($category){'regional news'=>['regional'],'indian bengali media'=>['west-bengal'],'probashi media'=>['probashi'],'english news'=>['english'],'international news'=>['world-news'],'news & media'=>str_contains($sub,'tv')||str_contains($sub,'radio')?['tv-radio']:['bangla'],default=>[]};
   }
   foreach(array_unique($groups) as $group)if(isset($ids[$group]))DB::table('entry_media_group')->insertOrIgnore(['entry_id'=>$e->id,'media_group_id'=>$ids[$group]]);
  }});
 }
 public function down():void {Schema::table('submissions',fn(Blueprint $t)=>$t->dropConstrainedForeignId('media_entry_id'));Schema::dropIfExists('entry_media_group');Schema::dropIfExists('media_groups');}
};
