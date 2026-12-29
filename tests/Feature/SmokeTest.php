<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Exam;
use App\Models\Fee;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\Opinion;
use App\Models\Payment;
use App\Models\QuestionPaper;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class SmokeTest extends TestCase
{
    use DatabaseTransactions;

    private function pages(): array
    {
        $exam = Exam::where('is_published', true)->first();
        $student = Student::where('school_class_id', $exam->school_class_id)->first();

        return [
            route('home'), route('teachers'), route('gallery'), route('public.notices'), route('faq'), route('admission'), route('contact'), route('page', 'privacy'), route('login'),
            route('public.notice', Notice::where('is_public', true)->first()),
            route('app.dashboard'), route('app.profile'), route('app.notices'), route('app.notices.show', Notice::where('audience', 'all')->first()),
            route('app.messages'), route('app.messages.new'), route('app.resources.manage'), route('app.resources.create'), route('app.resources.categories'), route('app.notices.create'),
            route('app.opinion'), route('app.my.attendance'), route('app.my.results'), route('app.my.performance'), route('app.my.fees'), route('app.my.idcard'),
            route('app.students.index'), route('app.students.show', $student), route('app.students.create'), route('app.students.edit', $student),
            route('app.attendance.index'), route('app.attendance.index', ['class' => $student->school_class_id, 'section' => $student->section_id]),
            route('app.attendance.report', ['class' => $student->school_class_id]),
            route('app.idcards.index'), route('app.idcards.index', ['class' => $student->school_class_id]), route('app.idcards.print', ['students' => [$student->id]]),
            route('app.users.index'), route('app.users.index', ['role' => 'guardian']), route('app.users.create'), route('app.users.edit', User::where('role', 'teacher')->first()),
            route('app.classes.index'), route('app.classes.show', SchoolClass::first()),
            route('app.promotions.index'), route('app.promotions.index', ['from' => $student->school_class_id]),
            route('app.exams.index'), route('app.exams.create'), route('app.exams.show', $exam), route('app.exams.edit', $exam), route('app.exams.routine', $exam),
            route('app.exams.marks', $exam), route('app.exams.results', $exam), route('app.exams.reportcards', $exam), route('app.exams.reportcard', [$exam, $student]),
            route('app.questions.index'), route('app.questions.create'), route('app.papers.index'), route('app.papers.generate'),
            route('app.fees.index'), route('app.fees.create'), route('app.fees.show', Fee::first()), route('app.receipts.show', Payment::first()), route('app.expenses.index'),
            route('app.site.settings'), route('app.site.hero'), route('app.site.campus'), route('app.site.gallery'), route('app.site.faqs'), route('app.site.opinions'), route('app.site.inquiries'),
        ];
    }

    private function expectation(string $role, string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! str_starts_with($path, '/app')) {
            return true; // public pages
        }
        $rules = [
            'admin' => '#^/app(?!/opinion|/my/)#',
            'accounts' => '#^/app(/?$|/profile|/notices|/messages|/students(?!/create|/\d+/edit)|/attendance|/id-cards|/fees|/receipts|/expenses)#',
            'teacher' => '#^/app(/?$|/profile|/notices|/messages|/notes|/opinion|/students(?!/create|/\d+/edit)|/attendance|/id-cards|/exams|/questions|/papers)#',
            'guardian' => '#^/app(/?$|/profile|/notices(?!/create)|/messages|/notes(?!/create)|/opinion|/my/(attendance|results|performance|fees|id-card))#',
            'student' => '#^/app(/?$|/profile|/notices(?!/create)|/messages|/notes(?!/create)|/my/(attendance|results|performance|fees|id-card))#',
        ];

        return (bool) preg_match($rules[$role], $path);
    }

    public function test_every_page_renders_for_every_role_in_both_languages(): void
    {
        $emails = ['admin' => 'admin@school.test', 'accounts' => 'accounts@school.test', 'teacher' => 'teacher@school.test', 'guardian' => 'guardian@school.test', 'student' => 'student@school.test'];
        $failures = [];

        foreach ($emails as $role => $email) {
            $user = User::where('email', $email)->firstOrFail();
            foreach (['bn', 'en'] as $locale) {
                foreach ($this->pages() as $url) {
                    $public = ! str_starts_with(parse_url($url, PHP_URL_PATH), '/app') && ! str_contains($url, '/login');
                    $response = $this->actingAs($user)->withSession(['locale' => $locale])->get($url);
                    $status = $response->getStatusCode();
                    if (str_contains($url, '/login')) {
                        $ok = $status === 302; // logged-in users are redirected away from login
                    } elseif ($public || $this->expectation($role, $url)) {
                        // pages that are allowed but depend on a student link (staff roles have none) are still 200
                        $ok = $status === 200;
                    } else {
                        $ok = $status === 403;
                    }
                    if (! $ok) {
                        $failures[] = "[$role/$locale] $url → $status";
                    }
                }
            }
        }

        $this->assertSame([], $failures, implode("\n", array_slice($failures, 0, 40)));
    }

    public function test_guest_is_redirected_and_login_works(): void
    {
        $this->get('/app')->assertRedirect(route('login'));
        $this->post('/login', ['login' => 'admin@school.test', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'admin@school.test', 'password' => 'password'])->assertRedirect(route('app.dashboard'));
        $this->post('/logout')->assertRedirect(route('home'));
        // phone login
        $this->post('/login', ['login' => '01900000001', 'password' => 'password'])->assertRedirect(route('app.dashboard'));
    }

    public function test_workflows(): void
    {
        $admin = User::where('email', 'admin@school.test')->first();
        $class = SchoolClass::where('name', 'Class Six')->first();

        // create class, section, subject
        $this->actingAs($admin)->post(route('app.classes.store'), ['name' => 'Test Class', 'name_bn' => 'পরীক্ষামূলক', 'level' => 13, 'group' => 'science', 'branch_id' => Branch::mainId()])->assertRedirect();
        $created = SchoolClass::where('name', 'Test Class')->first();
        $this->assertSame('science', $created->group);
        $this->post(route('app.sections.store', $created), ['name' => 'A', 'capacity' => 30])->assertRedirect();
        $this->post(route('app.subjects.store', $created), ['name' => 'Math', 'full_marks' => 100, 'pass_marks' => 33])->assertRedirect();
        $this->assertSame(1, $created->sections()->count());

        // the suggested next class stays in the same group
        $nine = SchoolClass::where('name', 'Class Nine (Business Studies)')->first();
        $this->get(route('app.promotions.index', ['from' => $nine->id]))
            ->assertViewHas('suggest', fn (SchoolClass $suggest) => $suggest->name === 'Class Ten (Business Studies)');

        // promote class six to class seven
        $seven = SchoolClass::where('name', 'Class Seven')->first();
        $ids = Student::where('school_class_id', $class->id)->pluck('id')->all();
        $this->post(route('app.promotions.store'), ['from_class_id' => $class->id, 'to_class_id' => $seven->id, 'academic_year' => '2027', 'students' => $ids])->assertSessionHasNoErrors();
        $this->assertSame(0, Student::where('school_class_id', $class->id)->count());

        // exam publish toggle
        $exam = Exam::where('is_published', false)->first();
        $this->post(route('app.exams.publish', $exam))->assertSessionHasErrors('publish');
        $subject = $exam->schoolClass->subjects()->first();
        $exam->examSubjects()->firstOrCreate(['subject_id' => $subject->id], ['full_marks' => 100, 'pass_marks' => 33]);
        foreach (Student::active()->where('school_class_id', $exam->school_class_id)->get() as $pupil) {
            foreach ($exam->examSubjects()->get() as $examSubject) {
                Mark::updateOrCreate(['exam_id' => $exam->id, 'subject_id' => $examSubject->subject_id, 'student_id' => $pupil->id], ['marks' => 0, 'absent' => false]);
            }
        }
        $this->post(route('app.exams.publish', $exam))->assertRedirect();
        $this->assertTrue($exam->fresh()->is_published);

        // question paper generation
        $c2 = SchoolClass::where('name', 'Class Seven')->first();
        $subject = $c2->subjects()->where('name', 'Mathematics')->first();
        $this->post(route('app.papers.store'), ['school_class_id' => $c2->id, 'subject_id' => $subject->id, 'title' => 'Test paper', 'duration' => 60, 'count' => ['mcq' => 5, 'fill' => 2, 'short' => 2, 'broad' => 1]])->assertSessionHasNoErrors();
        $paper = QuestionPaper::where('title', 'Test paper')->first();
        $this->assertSame(10, $paper->questions()->count());
        $this->get(route('app.papers.show', $paper))->assertOk();
        $this->get(route('app.papers.show', [$paper, 'key' => 1]))->assertOk();

        // opinion → approve
        $guardian = User::where('email', 'guardian@school.test')->first();
        $this->actingAs($guardian)->post(route('app.opinion.store'), ['body' => 'Wonderful school and teachers.', 'rating' => 5])->assertSessionHasNoErrors();
        $op = Opinion::where('body', 'Wonderful school and teachers.')->first();
        $this->actingAs($admin)->post(route('app.site.opinions.toggle', $op))->assertRedirect();
        $this->assertTrue($op->fresh()->is_approved);

        // guardian cannot open another family's report card or the admin area
        $this->actingAs($guardian)->get(route('app.users.index'))->assertForbidden();
        $other = Student::whereNotIn('guardian_id', [$guardian->id])->first();
        $this->get(route('app.my.reportcard', [Exam::where('school_class_id', $other->school_class_id)->first(), $other]))->assertForbidden();

        // payment
        $fee = Fee::where('status', 'unpaid')->first();
        $this->actingAs($admin)->post(route('app.fees.pay', $fee), ['amount' => $fee->amount, 'method' => 'cash', 'paid_on' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('paid', $fee->fresh()->status);
    }
}
