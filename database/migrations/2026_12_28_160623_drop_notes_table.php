<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Class notes were replaced by Study Resources. The old table is kept as `notes_backup`
 * (its rows stay readable) and can be dropped by hand once nobody needs it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notes') && ! Schema::hasTable('notes_backup')) {
            Schema::rename('notes', 'notes_backup');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notes_backup') && ! Schema::hasTable('notes')) {
            Schema::rename('notes_backup', 'notes');

            return;
        }

        if (! Schema::hasTable('notes')) {
            Schema::create('notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->text('body')->nullable();
                $table->string('attachment')->nullable();
                $table->timestamps();
            });
        }
    }
};
