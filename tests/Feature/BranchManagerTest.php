<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudyResource;
use App\Models\StudyResourceShare;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class BranchManagerTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;

    private Branch $main;

    private Branch $other;

    private User $manager;

    private SchoolClass $otherClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superAdmin = User::where('email', 'admin@school.test')->firstOrFail();
        $this->main = Branch::findOrFail(Branch::mainId());
        $this->other = Branch::create(['name' => 'Test Branch', 'code' => 'TST', 'is_active' => true]);
        $this->manager = User::create([
            'name' => 'Test Manager', 'email' => 'tm@branch.test', 'password' => 'password',
            'role' => 'branch_manager', 'branch_id' => $this->other->id, 'is_active' => true,
        ]);
        $this->otherClass = SchoolClass::create(['name' => 'Branch Class', 'level' => 40, 'branch_id' => $this->other->id]);
    }

    public function test_branch_manager_only_sees_their_own_branch(): void
    {
        $this->actingAs($this->manager)->get(route('app.classes.index'))
            ->assertOk()->assertSee('Branch Class')->assertDontSee('Class Eight');

        $mainClass = SchoolClass::withoutGlobalScopes()->where('name', 'Class Six')->firstOrFail();
        $this->get(route('app.classes.show', $mainClass))->assertNotFound();
    }

    public function test_branch_manager_gets_the_management_dashboard_for_their_branch(): void
    {
        $this->actingAs($this->manager)->get(route('app.dashboard'))
            ->assertOk()->assertSee('Branch Class')->assertDontSee('No student is linked')->assertDontSee('Opinions awaiting approval');
    }

    public function test_public_teachers_page_shows_branch_names_and_filters_by_branch(): void
    {
        $teacher = User::create(['name' => 'Branch Teacher', 'email' => 'bt@branch.test', 'password' => 'password', 'role' => 'teacher', 'branch_id' => $this->other->id, 'is_active' => true]);
        TeacherProfile::create(['user_id' => $teacher->id, 'designation' => 'Tester', 'show_public' => true]);

        $this->get(route('teachers'))->assertOk()->assertSee('Branch Teacher')->assertSee('Test Branch')->assertSee('Sarah Ahmed');
        $this->get(route('teachers', ['branch' => $this->other->id]))->assertSee('Branch Teacher')->assertDontSee('Sarah Ahmed');
    }

    public function test_branch_manager_creates_data_inside_their_branch(): void
    {
        $this->actingAs($this->manager)->post(route('app.classes.store'), ['name' => 'Made By Manager', 'level' => 41])->assertRedirect();

        $this->assertSame($this->other->id, SchoolClass::withoutGlobalScopes()->where('name', 'Made By Manager')->value('branch_id'));
    }

    public function test_branch_manager_cannot_open_head_office_pages(): void
    {
        $this->actingAs($this->manager)->get(route('app.branches.index'))->assertForbidden();
        $this->get(route('app.site.settings'))->assertForbidden();
    }

    public function test_super_admin_adds_a_branch_with_its_first_manager(): void
    {
        $this->actingAs($this->superAdmin)->post(route('app.branches.store'), [
            'name' => 'Sylhet Branch', 'code' => 'SYL',
            'manager_name' => 'Sylhet Boss', 'manager_email' => 'syl@branch.test', 'manager_password' => 'secret12',
        ])->assertRedirect();

        $branch = Branch::where('code', 'SYL')->firstOrFail();
        $this->assertDatabaseHas('users', ['email' => 'syl@branch.test', 'role' => 'branch_manager', 'branch_id' => $branch->id]);
    }

    public function test_super_admin_must_pick_a_branch_for_a_new_class_and_can_filter_by_branch(): void
    {
        $this->actingAs($this->superAdmin)->post(route('app.classes.store'), ['name' => 'No Branch', 'level' => 42])->assertSessionHasErrors('branch_id');

        $this->post(route('app.branches.switch'), ['branch' => $this->other->id])->assertRedirect();
        $this->get(route('app.classes.index'))->assertSee('Branch Class')->assertDontSee('Class Eight');

        $this->post(route('app.branches.switch'), ['branch' => ''])->assertRedirect();
        $this->get(route('app.classes.index'))->assertSee('Branch Class')->assertSee('Class Eight');
    }

    public function test_branch_manager_manages_only_their_branch_staff_and_never_admins(): void
    {
        $this->actingAs($this->manager)->post(route('app.users.store'), [
            'role' => 'teacher', 'name' => 'New Teacher', 'email' => 'nt@branch.test', 'password' => 'secret12', 'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'nt@branch.test', 'branch_id' => $this->other->id]);

        $this->post(route('app.users.store'), ['role' => 'admin', 'name' => 'Sneaky', 'email' => 'sneak@branch.test', 'password' => 'secret12'])
            ->assertSessionHasErrors('role');

        $mainTeacher = User::where('email', 'teacher@school.test')->firstOrFail();
        $this->get(route('app.users.edit', $mainTeacher))->assertNotFound();
    }

    public function test_head_office_resource_reaches_a_branch_and_the_manager_shares_it_onward(): void
    {
        $resource = StudyResource::create(['title' => 'Head Office Notes', 'is_active' => true, 'created_by' => $this->superAdmin->id]);
        $student = Student::create(['name' => 'Branch Kid', 'student_code' => 'TST-1', 'school_class_id' => $this->otherClass->id, 'gender' => 'male', 'status' => 'active']);
        $this->assertSame($this->other->id, $student->branch_id);

        // not available yet
        $this->actingAs($this->manager)->get(route('app.resources.share', $resource))->assertNotFound();

        $this->actingAs($this->superAdmin)->post(route('app.resources.share.store', $resource), ['scope' => 'branch', 'branch_ids' => [$this->other->id]])->assertRedirect();

        $this->actingAs($this->manager)->get(route('app.resources.manage'))->assertSee('Head Office Notes');
        $this->get(route('app.resources.edit', $resource))->assertForbidden();

        $this->post(route('app.resources.share.store', $resource), ['scope' => 'class', 'class_targets' => [$this->otherClass->id.':0']])->assertRedirect();
        $this->assertDatabaseHas('study_resource_shares', ['study_resource_id' => $resource->id, 'scope' => 'class', 'school_class_id' => $this->otherClass->id, 'branch_id' => $this->other->id]);

        // a class of another branch cannot be targeted
        $mainClass = SchoolClass::withoutGlobalScopes()->where('name', 'Class Six')->firstOrFail();
        $this->post(route('app.resources.share.store', $resource), ['scope' => 'class', 'class_targets' => [$mainClass->id.':0']])->assertRedirect();
        $this->assertDatabaseMissing('study_resource_shares', ['study_resource_id' => $resource->id, 'school_class_id' => $mainClass->id]);

        $reaching = StudyResourceShare::query()->reaching(new User(['role' => 'student']), collect([$student]))->where('study_resource_id', $resource->id)->count();
        $this->assertSame(1, $reaching);
    }

    public function test_branch_manager_cannot_see_another_branchs_resource(): void
    {
        $resource = StudyResource::create(['title' => 'Main Only', 'is_active' => true, 'branch_id' => $this->main->id, 'created_by' => $this->superAdmin->id]);

        $this->actingAs($this->manager)->get(route('app.resources.manage'))->assertDontSee('Main Only');
        $this->get(route('app.resources.share', $resource))->assertNotFound();
    }

    public function test_branch_manager_adds_their_own_resource_category_and_it_stays_in_their_branch(): void
    {
        $this->actingAs($this->manager)->post(route('app.resources.categories.store'), ['name' => 'Branch Cat', 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('study_resource_categories', ['name' => 'Branch Cat', 'branch_id' => $this->other->id]);

        $this->actingAs($this->superAdmin)->get(route('app.resources.categories'))->assertSee('Branch Cat');
    }
}
