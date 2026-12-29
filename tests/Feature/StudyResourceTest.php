<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudyResource;
use App\Models\StudyResourceCategory;
use App\Models\StudyResourceShare;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class StudyResourceTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('study');
        $this->admin = User::where('email', 'admin@school.test')->firstOrFail();
        $this->student = Student::where('user_id', User::where('email', 'student@school.test')->value('id'))->firstOrFail();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('uploads/study'));
        parent::tearDown();
    }

    private function pdf(int $pages = 4): UploadedFile
    {
        $mpdf = new Mpdf(['tempDir' => storage_path('app/mpdf')]);
        for ($i = 1; $i <= $pages; $i++) {
            $mpdf->AddPage();
            $mpdf->WriteHTML('<h1>Page '.$i.'</h1>');
        }

        return UploadedFile::fake()->createWithContent('chapter.pdf', $mpdf->Output('', 'S'));
    }

    private function makeResource(array $attributes = [], bool $withFile = true): StudyResource
    {
        $resource = StudyResource::create($attributes + ['title' => 'Physics Suggestion', 'is_active' => true]);
        if ($withFile) {
            Storage::disk('study')->put('files/'.$resource->id.'.pdf', 'pdf-bytes');
            $resource->files()->create([
                'title' => 'Chapter 1', 'file_type' => 'pdf', 'file_path' => 'files/'.$resource->id.'.pdf',
                'file_name' => 'chapter.pdf', 'file_size' => 9,
            ]);
        }

        return $resource;
    }

    private function share(StudyResource $resource, array $attributes): StudyResourceShare
    {
        return $resource->shares()->create($attributes);
    }

    public function test_admin_creates_a_pdf_resource_with_an_automatic_watermarked_demo(): void
    {
        $category = StudyResourceCategory::create(['name' => 'Suggestions']);

        $response = $this->actingAs($this->admin)->post(route('app.resources.store'), [
            'title' => 'Physics Suggestion',
            'study_resource_category_id' => $category->id,
            'is_active' => 1,
            'preview_pages' => 2,
            'files' => [$this->pdf(4)],
        ])->assertSessionHasNoErrors();

        $resource = StudyResource::where('title', 'Physics Suggestion')->firstOrFail();
        $response->assertRedirect(route('app.resources.share', $resource));
        $this->assertSame(1, $resource->files()->count());
        $this->assertSame(4, (int) $resource->files()->first()->total_pages);
        $this->assertNotNull($resource->demo_path);
        $this->assertFileExists(public_path($resource->demo_path));
        $this->assertSame(2, (new Mpdf(['tempDir' => storage_path('app/mpdf')]))->setSourceFile(public_path($resource->demo_path)));
    }

    public function test_image_demo_is_generated_for_an_image_upload(): void
    {
        $this->actingAs($this->admin)->post(route('app.resources.store'), [
            'title' => 'Diagram', 'is_active' => 1, 'files' => [UploadedFile::fake()->image('diagram.png', 600, 400)],
        ])->assertSessionHasNoErrors();

        $resource = StudyResource::where('title', 'Diagram')->firstOrFail();
        $this->assertNotNull($resource->demo_path);
        $this->assertFileExists(public_path($resource->demo_path));
    }

    public function test_a_file_is_required_unless_the_resource_is_a_package(): void
    {
        $this->actingAs($this->admin)->post(route('app.resources.store'), ['title' => 'Empty'])->assertSessionHasErrors('files');

        $this->post(route('app.resources.store'), ['title' => 'Bundle', 'is_package' => 1, 'items' => [$this->makeResource()->id]])
            ->assertSessionHasErrors('items');
    }

    public function test_phone_app_gets_a_short_lived_signed_link_for_a_shared_file(): void
    {
        $resource = $this->makeResource();
        $this->share($resource, ['scope' => 'class', 'school_class_id' => $this->student->school_class_id]);
        $file = $resource->files()->first();

        $url = $this->actingAs($this->student->user)
            ->getJson(route('app.resources.file.link', [$resource, $file, 'mode' => 'download']))
            ->assertOk()->json('url');

        auth()->logout();
        $this->get($url)->assertOk()->assertDownload('chapter.pdf');
        $this->assertSame(1, $resource->fresh()->downloads);
        $this->get($url.'x')->assertForbidden();
        $this->get(str_replace('download', 'view', $url))->assertForbidden();
    }

    public function test_signed_link_is_refused_for_someone_without_access(): void
    {
        $resource = $this->makeResource();
        $file = $resource->files()->first();

        $this->actingAs($this->student->user)->getJson(route('app.resources.file.link', [$resource, $file]))->assertForbidden();
    }

    public function test_only_admin_can_manage_resources(): void
    {
        foreach (['teacher@school.test', 'student@school.test', 'accounts@school.test'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail())
                ->get(route('app.resources.manage'))->assertForbidden();
        }
        $this->actingAs($this->admin)->get(route('app.resources.manage'))->assertOk();
    }

    public function test_class_share_reaches_students_of_that_class_only(): void
    {
        $resource = $this->makeResource();
        $this->share($resource, ['scope' => 'class', 'school_class_id' => $this->student->school_class_id]);
        $file = $resource->files()->first();
        $studentUser = $this->student->user;

        $this->actingAs($studentUser)->get(route('app.resources.index'))->assertOk()->assertSee('Physics Suggestion');
        $this->get(route('app.resources.show', $resource))->assertOk();
        $this->get(route('app.resources.file.download', [$resource, $file]))->assertOk()->assertDownload('chapter.pdf');
        $this->assertSame(1, $resource->fresh()->downloads);

        $other = SchoolClass::where('id', '!=', $this->student->school_class_id)->firstOrFail();
        $resource->shares()->delete();
        $this->share($resource, ['scope' => 'class', 'school_class_id' => $other->id]);

        $this->get(route('app.resources.index'))->assertDontSee('Physics Suggestion');
        $this->get(route('app.resources.show', $resource))->assertForbidden();
        $this->get(route('app.resources.file.download', [$resource, $file]))->assertForbidden();
    }

    public function test_section_share_is_limited_to_that_section(): void
    {
        $resource = $this->makeResource();
        $sectionId = $this->student->section_id;
        $otherSection = Section::where('school_class_id', $this->student->school_class_id)->where('id', '!=', $sectionId)->first();

        if ($otherSection) {
            $this->share($resource, ['scope' => 'class', 'school_class_id' => $this->student->school_class_id, 'section_id' => $otherSection->id]);
            $this->actingAs($this->student->user)->get(route('app.resources.show', $resource))->assertForbidden();
        }

        $this->share($resource, ['scope' => 'class', 'school_class_id' => $this->student->school_class_id, 'section_id' => $sectionId]);
        $this->actingAs($this->student->user)->get(route('app.resources.show', $resource))->assertOk();
    }

    public function test_specific_student_share_and_guardian_access(): void
    {
        $resource = $this->makeResource();
        $this->share($resource, ['scope' => 'student', 'student_id' => $this->student->id]);

        $classmate = Student::where('school_class_id', $this->student->school_class_id)->where('id', '!=', $this->student->id)->first();
        if ($classmate?->user) {
            $this->actingAs($classmate->user)->get(route('app.resources.show', $resource))->assertForbidden();
        }

        $guardian = $this->student->guardian;
        $this->assertNotNull($guardian);
        $this->actingAs($guardian)->get(route('app.resources.show', $resource))->assertOk();
        $this->get(route('app.resources.index', ['student' => $this->student->id]))->assertSee('Physics Suggestion');
    }

    public function test_teacher_shares_specific_and_all(): void
    {
        $resource = $this->makeResource();
        $teacher = User::where('email', 'teacher@school.test')->firstOrFail();

        $this->actingAs($teacher)->get(route('app.resources.show', $resource))->assertForbidden();

        $this->actingAs($this->admin)->post(route('app.resources.share.store', $resource), ['scope' => 'teacher', 'teacher_ids' => [$teacher->id]])
            ->assertSessionHasNoErrors();
        $this->actingAs($teacher)->get(route('app.resources.show', $resource))->assertOk();

        $resource->shares()->delete();
        $this->share($resource, ['scope' => 'all_teachers']);
        $this->actingAs($teacher)->get(route('app.resources.index'))->assertSee('Physics Suggestion');
        $this->actingAs($this->student->user)->get(route('app.resources.show', $resource))->assertForbidden();
    }

    public function test_sharing_a_package_opens_the_resources_inside_it(): void
    {
        $one = $this->makeResource(['title' => 'Chapter One']);
        $two = $this->makeResource(['title' => 'Chapter Two']);
        $package = $this->makeResource(['title' => 'Full Suggestion Pack', 'is_package' => true], false);
        $package->items()->sync([$one->id => ['sort_order' => 0], $two->id => ['sort_order' => 1]]);
        $this->share($package, ['scope' => 'all_students']);

        $this->actingAs($this->student->user)->get(route('app.resources.show', $package))
            ->assertOk()->assertSee('Chapter One')->assertSee('Chapter Two');
        $this->get(route('app.resources.file.download', [$one, $one->files()->first()]))->assertOk();
    }

    public function test_hidden_resources_are_not_available_to_people_but_admin_can_open_them(): void
    {
        $resource = $this->makeResource(['is_active' => false]);
        $this->share($resource, ['scope' => 'all_students']);

        $this->actingAs($this->student->user)->get(route('app.resources.show', $resource))->assertForbidden();
        $this->actingAs($this->admin)->get(route('app.resources.show', $resource))->assertOk();
    }

    public function test_file_must_belong_to_the_resource_in_the_url(): void
    {
        $a = $this->makeResource(['title' => 'A']);
        $b = $this->makeResource(['title' => 'B']);
        $this->share($a, ['scope' => 'all_students']);

        $this->actingAs($this->student->user)
            ->get(route('app.resources.file.download', [$a, $b->files()->first()]))->assertNotFound();
    }

    public function test_deleting_a_resource_removes_its_files_and_shares(): void
    {
        $resource = $this->makeResource();
        $this->share($resource, ['scope' => 'all_students']);
        $path = $resource->files()->first()->file_path;

        $this->actingAs($this->admin)->delete(route('app.resources.destroy', $resource))->assertRedirect(route('app.resources.manage'));

        $this->assertDatabaseMissing('study_resources', ['id' => $resource->id]);
        $this->assertDatabaseMissing('study_resource_shares', ['study_resource_id' => $resource->id]);
        Storage::disk('study')->assertMissing($path);
    }

    public function test_categories_can_be_added_updated_and_deleted(): void
    {
        $this->actingAs($this->admin)->post(route('app.resources.categories.store'), ['name' => 'Question Bank', 'is_active' => 1])->assertSessionHasNoErrors();
        $category = StudyResourceCategory::where('name', 'Question Bank')->firstOrFail();

        $this->put(route('app.resources.categories.update', $category), ['name' => 'Questions', 'is_active' => 0]);
        $this->assertDatabaseHas('study_resource_categories', ['id' => $category->id, 'name' => 'Questions', 'is_active' => 0]);

        $resource = $this->makeResource(['study_resource_category_id' => $category->id]);
        $this->delete(route('app.resources.categories.destroy', $category));
        $this->assertNull($resource->fresh()->study_resource_category_id);
    }

    public function test_navigation_links_to_study_resources_for_every_portal_role(): void
    {
        $this->actingAs($this->admin)->get(route('app.dashboard'))->assertSee(route('app.resources.manage'), false);
        foreach (['teacher@school.test', 'student@school.test'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail())->get(route('app.dashboard'))->assertSee(route('app.resources.index'), false);
        }
    }

    public function test_shared_resources_show_on_teacher_and_student_dashboards_and_old_notes_pages_are_gone(): void
    {
        $resource = $this->makeResource(['title' => 'Dashboard Pack']);
        $this->share($resource, ['scope' => 'all_teachers']);
        $this->share($resource, ['scope' => 'student', 'student_id' => $this->student->id]);

        $this->actingAs(User::where('email', 'teacher@school.test')->firstOrFail())->get(route('app.dashboard'))->assertOk()->assertSee('Dashboard Pack');
        $this->actingAs($this->student->user)->get(route('app.dashboard'))->assertOk()->assertSee('Dashboard Pack');
        $this->get('/app/notes')->assertNotFound();
    }
}
