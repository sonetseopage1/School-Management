<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_resource_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('name_bn', 120)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('study_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_resource_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->boolean('is_package')->default(false);
            $table->unsignedTinyInteger('preview_pages')->default(3);
            $table->string('cover_path')->nullable();
            $table->string('demo_path')->nullable();
            $table->boolean('demo_is_custom')->default(false);
            $table->unsignedInteger('total_pages')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('downloads')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('study_resource_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_resource_id')->constrained()->cascadeOnDelete();
            $table->string('title', 191);
            $table->string('group_name', 191)->nullable();
            $table->string('file_type', 10);
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('total_pages')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('study_resource_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('study_resources')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('study_resources')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['package_id', 'item_id']);
        });

        Schema::create('study_resource_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_resource_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 20); // class | student | teacher | all_students | all_teachers
            $table->foreignId('school_class_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->index(['scope', 'school_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_resource_shares');
        Schema::dropIfExists('study_resource_items');
        Schema::dropIfExists('study_resource_files');
        Schema::dropIfExists('study_resources');
        Schema::dropIfExists('study_resource_categories');
    }
};
