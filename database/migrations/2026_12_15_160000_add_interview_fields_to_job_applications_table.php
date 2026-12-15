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
        Schema::table('job_applications', function (Blueprint $table) {
            $table->timestamp('interview_scheduled_at')->nullable()->after('company_notes');
            $table->string('interview_type', 20)->nullable()->after('interview_scheduled_at');
            $table->string('interview_location', 255)->nullable()->after('interview_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn([
                'interview_scheduled_at',
                'interview_type',
                'interview_location',
            ]);
        });
    }
};
