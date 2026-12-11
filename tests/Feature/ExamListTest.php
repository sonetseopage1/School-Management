<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class ExamListTest extends TestCase
{
    use DatabaseTransactions;

    public function test_exams_are_listed_under_their_class_in_class_order(): void
    {
        $admin = User::where('email', 'admin@school.test')->firstOrFail();
        Exam::query()->delete();
        $six = SchoolClass::where('name', 'Class Six')->firstOrFail();
        $seven = SchoolClass::where('name', 'Class Seven')->firstOrFail();
        Exam::create(['school_class_id' => $seven->id, 'name' => 'Seven Test']);
        Exam::create(['school_class_id' => $six->id, 'name' => 'Six Test A']);
        Exam::create(['school_class_id' => $six->id, 'name' => 'Six Test B']);

        $this->actingAs($admin)->get(route('app.exams.index'))
            ->assertOk()
            ->assertSeeInOrder(['Class Six', 'Six Test B', 'Six Test A', 'Class Seven', 'Seven Test'], false)
            ->assertViewHas('groups', fn ($groups) => $groups->pluck('name')->all() === ['Class Six', 'Class Seven']);

        $this->get(route('app.exams.index', ['class' => $seven->id]))
            ->assertViewHas('groups', fn ($groups) => $groups->pluck('name')->all() === ['Class Seven'])
            ->assertDontSee('Six Test A');
    }
}
