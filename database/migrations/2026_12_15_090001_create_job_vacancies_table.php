<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('category_id')->constrained('job_categories')->restrictOnDelete();
            $table->string('title', 180);
            $table->string('slug', 210)->unique();
            $table->string('location', 150)->index();
            $table->string('employment_type', 40)->default('full_time')->index();
            $table->string('work_mode', 40)->default('wfo')->index();
            $table->unsignedBigInteger('salary_min')->nullable();
            $table->unsignedBigInteger('salary_max')->nullable();
            $table->boolean('is_salary_visible')->default(true);
            $table->date('deadline')->nullable()->index();
            $table->text('description');
            $table->text('requirements');
            $table->string('status', 30)->default('published')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_vacancies');
    }
};
