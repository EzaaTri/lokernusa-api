<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('verification_document_type', 60)->nullable()->after('logo_path');
            $table->string('verification_document_number', 120)->nullable()->after('verification_document_type');
            $table->string('verification_document_path', 255)->nullable()->after('verification_document_number');
            $table->string('verification_document_original_name', 255)->nullable()->after('verification_document_path');
            $table->timestamp('verification_submitted_at')->nullable()->after('verification_document_original_name');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'verification_document_type',
                'verification_document_number',
                'verification_document_path',
                'verification_document_original_name',
                'verification_submitted_at',
            ]);
        });
    }
};
