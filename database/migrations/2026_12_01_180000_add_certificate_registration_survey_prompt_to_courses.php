<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'certificate_registration_survey_prompt')) {
                $table->boolean('certificate_registration_survey_prompt')
                    ->default(false)
                    ->after('certificate_registration_birth_data_required');
            }
            if (! Schema::hasColumn('courses', 'certificate_registration_survey_mode')) {
                $table->string('certificate_registration_survey_mode', 16)
                    ->default('button')
                    ->after('certificate_registration_survey_prompt');
            }
            if (! Schema::hasColumn('courses', 'certificate_registration_survey_link_id')) {
                $table->unsignedBigInteger('certificate_registration_survey_link_id')
                    ->nullable()
                    ->after('certificate_registration_survey_mode');
                $table->foreign('certificate_registration_survey_link_id')
                    ->references('id')
                    ->on('course_survey_links')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'certificate_registration_survey_link_id')) {
                $table->dropForeign(['certificate_registration_survey_link_id']);
                $table->dropColumn('certificate_registration_survey_link_id');
            }
            if (Schema::hasColumn('courses', 'certificate_registration_survey_mode')) {
                $table->dropColumn('certificate_registration_survey_mode');
            }
            if (Schema::hasColumn('courses', 'certificate_registration_survey_prompt')) {
                $table->dropColumn('certificate_registration_survey_prompt');
            }
        });
    }
};
