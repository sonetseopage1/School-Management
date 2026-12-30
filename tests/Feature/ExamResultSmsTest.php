<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\SmsLog;
use App\Models\Student;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class ExamResultSmsTest extends TestCase
{
    use DatabaseTransactions;

    private function classTestFor(Student $student): Exam
    {
        $exam = Exam::create(['school_class_id' => $student->school_class_id, 'name' => 'Class Test 1']);
        $subject = $student->schoolClass->subjects()->firstOrFail();
        ExamSubject::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'full_marks' => 20, 'pass_marks' => 7]);
        Mark::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'student_id' => $student->id, 'marks' => 18]);

        return $exam;
    }

    private function studentWithPhones(string $studentPhone, string $guardianPhone): Student
    {
        $student = Student::active()->whereNotNull('user_id')->whereNotNull('guardian_id')->firstOrFail();
        $student->user->update(['phone' => $studentPhone]);
        $student->guardian->update(['phone' => $guardianPhone]);

        return $student;
    }

    public function test_result_goes_to_student_and_guardian_once(): void
    {
        config(['services.sms.key' => 'test-key']);
        Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 0, 'msg' => 'Request successfully submitted'])]);
        $student = $this->studentWithPhones('01711000001', '+8801811000002');
        $exam = $this->classTestFor($student);
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->get(route('app.exams.sms', $exam))->assertOk()->assertSee('01711000001');

        $this->post(route('app.exams.sms.send', $exam))->assertSessionHas('ok');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['to'] === '8801711000001' && $r['api_key'] === 'test-key' && str_contains($r['msg'], '18/20') && str_contains($r['msg'], $student->name));
        Http::assertSent(fn (Request $r) => $r['to'] === '8801811000002');
        $this->assertSame(2, SmsLog::where('exam_id', $exam->id)->where('status', SmsLog::SENT)->count());

        $this->post(route('app.exams.sms.send', $exam));
        Http::assertSentCount(2);

        $this->post(route('app.exams.sms.send', $exam), ['resend' => 1]);
        Http::assertSentCount(4);
    }

    public function test_every_student_and_guardian_of_the_class_gets_a_message(): void
    {
        config(['services.sms.key' => 'test-key']);
        Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 0, 'msg' => 'ok'])]);
        $first = $this->studentWithPhones('01711000001', '01811000002');
        $second = Student::active()->where('school_class_id', $first->school_class_id)->whereNotNull('guardian_id')->whereKeyNot($first->id)->firstOrFail();
        $second->guardian->update(['phone' => '01811000003']);
        $exam = $this->classTestFor($first);
        $subject = $first->schoolClass->subjects()->firstOrFail();
        Mark::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'student_id' => $second->id, 'marks' => 12]);
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->post(route('app.exams.sms.send', $exam))->assertSessionHas('ok');

        Http::assertSent(fn (Request $r) => $r['to'] === '8801811000002');
        Http::assertSent(fn (Request $r) => $r['to'] === '8801811000003');
        $this->assertGreaterThanOrEqual(3, SmsLog::where('exam_id', $exam->id)->count());
    }

    public function test_only_the_selected_rows_are_sent(): void
    {
        config(['services.sms.key' => 'test-key']);
        Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 0, 'msg' => 'ok'])]);
        $student = $this->studentWithPhones('01711000001', '01811000002');
        $exam = $this->classTestFor($student);
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->post(route('app.exams.sms.send', $exam), ['selection' => 1, 'pick' => [$student->id.'|guardian']]);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['to'] === '8801811000002');

        $this->post(route('app.exams.sms.send', $exam), ['selection' => 1]);
        Http::assertSentCount(1);
    }

    public function test_failed_messages_are_logged_and_retried(): void
    {
        config(['services.sms.key' => 'test-key']);
        Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 405, 'msg' => 'Insufficient balance'])]);
        $student = $this->studentWithPhones('01711000001', '01711000009');
        $exam = $this->classTestFor($student);
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->post(route('app.exams.sms.send', $exam));

        $this->assertSame(2, SmsLog::where('exam_id', $exam->id)->where('status', SmsLog::FAILED)->count());
        $this->post(route('app.exams.sms.send', $exam));
        $this->assertSame(4, SmsLog::where('exam_id', $exam->id)->count());
    }

    public function test_sending_needs_an_api_key_and_an_admin(): void
    {
        config(['services.sms.key' => null]);
        Http::fake();
        $student = $this->studentWithPhones('01711000001', '01811000002');
        $exam = $this->classTestFor($student);

        $teacher = User::where('email', 'teacher@school.test')->firstOrFail();
        $this->actingAs($teacher)->post(route('app.exams.sms.send', $exam))->assertForbidden();

        $admin = User::where('email', 'admin@school.test')->firstOrFail();
        $this->actingAs($admin)->post(route('app.exams.sms.send', $exam))->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_phone_numbers_are_normalised(): void
    {
        $this->assertSame('8801711000001', SmsService::normalizePhone('01711-000001'));
        $this->assertSame('8801711000001', SmsService::normalizePhone('+880 1711 000001'));
        $this->assertNull(SmsService::normalizePhone('12345'));
        $this->assertNull(SmsService::normalizePhone(null));
    }

    public function test_a_single_test_has_its_own_sms_run_separate_from_the_full_result(): void
    {
        config(['services.sms.key' => 'test-key']);
        Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 0])]);
        $student = $this->studentWithPhones('01711000001', '01811000002');
        $exam = $this->classTestFor($student);
        $examSubject = $exam->examSubjects()->firstOrFail();
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->get(route('app.exams.sms', [$exam, 'subject' => $examSubject->id]))->assertOk();
        $this->post(route('app.exams.sms.send', $exam), ['subject' => $examSubject->id])->assertSessionHas('ok');
        Http::assertSentCount(2);
        $this->assertSame(2, SmsLog::where('exam_id', $exam->id)->where('subject_id', $examSubject->subject_id)->count());

        $this->post(route('app.exams.sms.send', $exam), ['subject' => $examSubject->id]);
        Http::assertSentCount(2);

        $this->post(route('app.exams.sms.send', $exam));
        Http::assertSentCount(4);
        $this->assertSame(2, SmsLog::where('exam_id', $exam->id)->whereNull('subject_id')->count());

        $this->post(route('app.exams.sms.send', $exam), ['subject' => 999999])->assertNotFound();
    }
}
