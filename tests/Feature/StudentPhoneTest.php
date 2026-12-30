<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class StudentPhoneTest extends TestCase
{
    use DatabaseTransactions;

    private function studentWithLogin(): Student
    {
        return Student::active()->whereNotNull('user_id')->with('user')->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function formData(Student $student, array $extra = []): array
    {
        return array_merge([
            'name' => $student->name,
            'school_class_id' => $student->school_class_id,
            'gender' => $student->gender ?: 'male',
            'status' => 'active',
        ], $extra);
    }

    public function test_admin_can_change_the_phone_of_a_student_login(): void
    {
        $student = $this->studentWithLogin();
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->get(route('app.students.edit', $student))->assertOk()->assertSee('student_phone');
        $this->put(route('app.students.update', $student), $this->formData($student, ['student_phone' => '01711223344']))->assertRedirect();

        $this->assertSame('01711223344', $student->user->fresh()->phone);
    }

    public function test_the_phone_must_be_unique(): void
    {
        $student = $this->studentWithLogin();
        $other = User::where('role', 'teacher')->whereNotNull('phone')->firstOrFail();
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)->put(route('app.students.update', $student), $this->formData($student, ['student_phone' => $other->phone]))
            ->assertSessionHasErrors('student_phone');
    }
}
