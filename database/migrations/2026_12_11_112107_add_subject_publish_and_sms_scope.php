<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_subjects', function (Blueprint $table) {
            $table->boolean('is_published')->default(false)->after('room');
            $table->timestamp('published_at')->nullable()->after('is_published');
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('subject_id')->nullable()->after('student_id');
        });
    }

    public function down(): void
    {
        Schema::table('exam_subjects', function (Blueprint $table) {
            $table->dropColumn(['is_published', 'published_at']);
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropColumn('subject_id');
        });
    }
};
