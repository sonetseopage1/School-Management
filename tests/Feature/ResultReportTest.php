<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Mark;
use App\Models\Student;
use App\Models\User;
use App\Services\ResultService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class ResultReportTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * An exam with one subject for the demo student's class. Marks go to the class in roll order: 90, 90, 70, 20, ...
     */
    private function examWithMarks(): array
    {
        $studentUser = User::where('email', 'student@school.test')->firstOrFail();
        $own = Student::where('user_id', $studentUser->id)->firstOrFail();
        $exam = Exam::create(['school_class_id' => $own->school_class_id, 'name' => 'Report Test']);
        $subject = $own->schoolClass->subjects()->firstOrFail();
        ExamSubject::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'full_marks' => 100, 'pass_marks' => 33]);

        $classmates = Student::active()->where('school_class_id', $own->school_class_id)->orderBy('id')->get();
        foreach ($classmates as $i => $mate) {
            Mark::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'student_id' => $mate->id, 'marks' => [90, 90, 70, 20][$i] ?? 50]);
        }

        return [$exam, $classmates, $studentUser, $own];
    }

    public function test_students_with_equal_points_share_a_position_and_failures_rank_last(): void
    {
        [$exam, $classmates] = $this->examWithMarks();

        $rows = ResultService::compile($exam)['rows']->keyBy(fn ($r) => $r['student']->id);

        $this->assertSame(1, $rows[$classmates[0]->id]['rank']);
        $this->assertSame(1, $rows[$classmates[1]->id]['rank']);
        $this->assertSame(3, $rows[$classmates[2]->id]['rank']);
        $this->assertSame($classmates->count(), $rows[$classmates[3]->id]['rank']);
        $this->assertNull($rows[$classmates[3]->id]['position']);
    }

    public function test_the_result_report_shows_pass_rate_subjects_and_merit_list(): void
    {
        [$exam] = $this->examWithMarks();
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->get(route('app.exams.report', $exam))
            ->assertOk()
            ->assertSeeText('Merit list')
            ->assertSeeText('Subject analysis')
            ->assertSeeText('Grade distribution')
            ->assertViewHas('report', fn ($report) => $report['failed'] === 1 && $report['students'] === 6 && $report['highest']['total'] === 90.0);

        $guardian = User::where('role', 'guardian')->firstOrFail();
        $this->actingAs($guardian)->get(route('app.exams.report', $exam))->assertForbidden();
    }

    public function test_the_sms_link_asks_for_login_then_opens_the_right_results_page(): void
    {
        [$exam, , $studentUser, $own] = $this->examWithMarks();
        $other = Student::where('id', '!=', $own->id)->firstOrFail();

        $this->get(route('result.link', [$exam, $own]))->assertRedirect(route('login'));

        $this->actingAs($studentUser)->get(route('result.link', [$exam, $own]))
            ->assertRedirect(route('app.my.results', ['student' => $own->id, 'exam' => $exam->id]));
        $this->get(route('result.link', [$exam, $other]))->assertForbidden();

        $admin = User::where('email', 'admin@school.test')->firstOrFail();
        $this->actingAs($admin)->get(route('result.link', [$exam, $own]))->assertRedirect(route('app.exams.results', $exam));
    }

    public function test_the_sms_carries_the_link_only_once_the_result_is_published(): void
    {
        config(['services.sms.key' => 'test-key']);
        Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 0])]);
        [$exam, , $studentUser, $own] = $this->examWithMarks();
        $own->user->update(['phone' => '01711000001']);
        $admin = User::where('email', 'admin@school.test')->firstOrFail();
        $link = route('result.link', [$exam, $own]);

        $this->actingAs($admin)->post(route('app.exams.sms.send', $exam));
        Http::assertSent(fn (Request $r) => $r['to'] === '8801711000001' && ! str_contains($r['msg'], '/r/'));

        $exam->update(['is_published' => true, 'published_at' => now()]);
        $this->post(route('app.exams.sms.send', $exam), ['resend' => 1]);
        Http::assertSent(fn (Request $r) => $r['to'] === '8801711000001' && str_contains($r['msg'], $link));
    }
}
