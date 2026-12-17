<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            if (! Schema::hasColumn('participants', 'roster_only')) {
                $table->boolean('roster_only')
                    ->default(false)
                    ->after('notes')
                    ->comment('1 = tylko lista uczestników szkolenia, bez dostępu PNEDU z zamówienia');
            }
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            if (Schema::hasColumn('participants', 'roster_only')) {
                $table->dropColumn('roster_only');
            }
        });
    }
};
