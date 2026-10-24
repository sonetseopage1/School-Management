<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('email')->nullable()->unique();
            $t->string('phone', 30)->nullable()->unique();
            $t->string('password');
            $t->enum('role', ['admin', 'accounts', 'teacher', 'guardian', 'student'])->index();
            $t->string('avatar')->nullable();
            $t->boolean('is_active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('teacher_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('designation')->nullable();
            $t->string('designation_bn')->nullable();
            $t->string('qualification')->nullable();
            $t->string('qualification_bn')->nullable();
            $t->string('specialty')->nullable();
            $t->string('specialty_bn')->nullable();
            $t->unsignedTinyInteger('experience_years')->default(0);
            $t->text('bio')->nullable();
            $t->text('bio_bn')->nullable();
            $t->boolean('show_public')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('school_classes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->unsignedSmallInteger('level')->default(0)->index();
            $t->timestamps();
        });

        Schema::create('sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->unsignedSmallInteger('capacity')->default(40);
            $t->foreignId('class_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('code', 20)->nullable();
            $t->unsignedSmallInteger('full_marks')->default(100);
            $t->unsignedSmallInteger('pass_marks')->default(33);
            $t->timestamps();
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('guardian_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $t->string('student_code')->unique();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->unsignedInteger('roll')->nullable();
            $t->date('dob')->nullable();
            $t->enum('gender', ['male', 'female', 'other'])->default('male');
            $t->string('blood_group', 5)->nullable();
            $t->string('address')->nullable();
            $t->string('photo')->nullable();
            $t->date('admission_date')->nullable();
            $t->enum('status', ['active', 'passed', 'left'])->default('active')->index();
            $t->timestamps();
        });

        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('from_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $t->foreignId('from_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $t->foreignId('to_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $t->foreignId('to_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $t->string('academic_year', 20)->nullable();
            $t->foreignId('promoted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date')->index();
            $t->enum('status', ['present', 'absent', 'late', 'leave']);
            $t->string('note')->nullable();
            $t->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['student_id', 'date']);
        });

        Schema::create('exams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('academic_year', 20)->nullable();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->boolean('is_published')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('exam_subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('full_marks')->default(100);
            $t->unsignedSmallInteger('pass_marks')->default(33);
            $t->date('exam_date')->nullable();
            $t->time('start_time')->nullable();
            $t->unsignedSmallInteger('duration')->default(120);
            $t->string('room')->nullable();
            $t->timestamps();
            $t->unique(['exam_id', 'subject_id']);
        });

        Schema::create('marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->decimal('marks', 6, 2)->nullable();
            $t->boolean('absent')->default(false);
            $t->timestamps();
            $t->unique(['exam_id', 'subject_id', 'student_id']);
        });

        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['mcq', 'short', 'broad', 'fill'])->index();
            $t->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $t->unsignedSmallInteger('marks')->default(1);
            $t->string('chapter')->nullable();
            $t->text('text');
            $t->string('option_a')->nullable();
            $t->string('option_b')->nullable();
            $t->string('option_c')->nullable();
            $t->string('option_d')->nullable();
            $t->string('answer')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('question_papers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->unsignedSmallInteger('duration')->default(120);
            $t->unsignedSmallInteger('total_marks')->default(0);
            $t->text('instructions')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('question_paper_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_paper_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('attachment')->nullable();
            $t->timestamps();
        });

        Schema::create('notices', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->text('body')->nullable();
            $t->text('body_bn')->nullable();
            $t->string('category')->default('general');
            $t->enum('audience', ['all', 'teachers', 'guardians', 'class'])->default('all');
            $t->foreignId('school_class_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_public')->default(false);
            $t->boolean('is_important')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['recipient_id', 'read_at']);
        });

        Schema::create('remarks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $t->enum('type', ['praise', 'general', 'concern'])->default('general');
            $t->unsignedTinyInteger('rating')->nullable();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('opinions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->boolean('is_approved')->default(false);
            $t->timestamps();
        });

        Schema::create('gallery_items', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('title_bn')->nullable();
            $t->string('image');
            $t->string('category')->default('school-life');
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question');
            $t->string('question_bn')->nullable();
            $t->text('answer');
            $t->text('answer_bn')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('type')->default('contact');
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('subject')->nullable();
            $t->text('message');
            $t->boolean('is_handled')->default(false);
            $t->timestamps();
        });

        Schema::create('fees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->decimal('amount', 10, 2);
            $t->decimal('paid', 10, 2)->default(0);
            $t->date('due_date')->nullable();
            $t->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid')->index();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('fee_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('method')->default('cash');
            $t->string('note')->nullable();
            $t->date('paid_on');
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('category')->default('general');
            $t->decimal('amount', 10, 2);
            $t->date('spent_on');
            $t->string('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['expenses', 'payments', 'fees', 'inquiries', 'faqs', 'gallery_items', 'opinions', 'remarks', 'messages', 'notices', 'notes', 'question_paper_items', 'question_papers', 'questions', 'marks', 'exam_subjects', 'exams', 'attendances', 'promotions', 'students', 'subjects', 'sections', 'school_classes', 'teacher_profiles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
