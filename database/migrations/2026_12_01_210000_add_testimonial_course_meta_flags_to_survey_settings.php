<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Przełączniki: temat szkolenia i prowadzący przy opiniach na homepage pnedu.pl.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('survey_settings')) {
            return;
        }

        if (! Schema::hasColumn('survey_settings', 'show_testimonial_course_topic_on_homepage')) {
            Schema::table('survey_settings', function (Blueprint $table) {
                $table->boolean('show_testimonial_course_topic_on_homepage')
                    ->default(false)
                    ->after('show_testimonial_date_on_homepage');
            });
        }

        if (! Schema::hasColumn('survey_settings', 'show_testimonial_instructor_on_homepage')) {
            Schema::table('survey_settings', function (Blueprint $table) {
                $table->boolean('show_testimonial_instructor_on_homepage')
                    ->default(false)
                    ->after('show_testimonial_course_topic_on_homepage');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('survey_settings')) {
            return;
        }

        foreach ([
            'show_testimonial_instructor_on_homepage',
            'show_testimonial_course_topic_on_homepage',
        ] as $column) {
            if (Schema::hasColumn('survey_settings', $column)) {
                Schema::table('survey_settings', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
