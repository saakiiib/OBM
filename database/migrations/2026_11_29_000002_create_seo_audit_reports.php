<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('seo_audit_reports', function (Blueprint $table) {
            $table->id();
            $table->timestamp('run_at')->index();
            $table->string('run_type', 20)->default('manual');
            $table->unsignedInteger('published');
            $table->unsignedInteger('indexable');
            $table->unsignedInteger('noindex');
            $table->unsignedInteger('missing_summaries');
            $table->unsignedInteger('expired');
            $table->unsignedInteger('sample_like');
            $table->json('samples')->nullable();
            $table->string('canonical_base');
            $table->boolean('canonical_ok')->default(true);
            $table->string('app_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('seo_audit_reports');
    }
};
