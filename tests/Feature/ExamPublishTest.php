<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class ExamPublishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_result_cannot_be_published_until_every_student_has_a_mark_or_is_absent(): void
    {
        $admin = User::where('email', 'admin@school.test')->firstOrFail();
        $student = Student::active()->firstOrFail();
        $classmates = Student::active()->where('school_class_id', $student->school_class_id)->get();
        $exam = Exam::create(['school_class_id' => $student->school_class_id, 'name' => 'Class Test 2']);

        $this->actingAs($admin)->post(route('app.exams.publish', $exam))->assertSessionHasErrors('publish');

        $subject = $student->schoolClass->subjects()->firstOrFail();
        ExamSubject::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'full_marks' => 20, 'pass_marks' => 7]);
        Mark::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'student_id' => $classmates->first()->id, 'marks' => 15]);

        if ($classmates->count() > 1) {
            $this->post(route('app.exams.publish', $exam))->assertSessionHasErrors('publish');
            $this->assertFalse($exam->fresh()->is_published);
        }

        foreach ($classmates->skip(1) as $i => $mate) {
            Mark::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'student_id' => $mate->id, 'marks' => $i % 2 ? null : 0, 'absent' => (bool) ($i % 2)]);
        }

        $this->post(route('app.exams.publish', $exam))->assertSessionHasNoErrors();
        $this->assertTrue($exam->fresh()->is_published);

        $this->post(route('app.exams.publish', $exam))->assertSessionHasNoErrors();
        $this->assertFalse($exam->fresh()->is_published);
    }
}
