<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_recording_share_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->string('school_name');
            $table->string('token', 64)->unique();
            $table->string('password_hash')->nullable();
            $table->date('expires_on');
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedInteger('play_count')->default(0);
            $table->timestamp('last_played_at')->nullable();
            $table->timestamps();

            $table->foreign('course_id')
                ->references('id')
                ->on('courses')
                ->cascadeOnDelete();

            $table->index('course_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_recording_share_links');
    }
};
