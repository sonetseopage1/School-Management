<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient', 10);
            $table->string('phone', 20);
            $table->text('message');
            $table->string('status', 10);
            $table->text('response')->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'student_id', 'recipient']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
