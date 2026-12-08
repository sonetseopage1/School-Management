<?php

namespace Tests\Feature;

use App\Models\CampusFacility;
use App\Models\CampusSection;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class CampusSectionTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'admin@school.test')->firstOrFail();
    }

    #[DataProvider('youtubeLinks')]
    public function test_video_id_is_read_from_youtube_links(string $url, ?string $expected): void
    {
        $this->assertSame($expected, CampusSection::youtubeIdFrom($url));
    }

    public static function youtubeLinks(): array
    {
        return [
            'watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'short link' => ['https://youtu.be/dQw4w9WgXcQ?t=5', 'dQw4w9WgXcQ'],
            'shorts' => ['https://youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'other site' => ['https://example.com/watch?v=dQw4w9WgXcQ', null],
            'lookalike host' => ['https://notyoutube.com/watch?v=dQw4w9WgXcQ', null],
        ];
    }

    public function test_admin_saves_video_and_photo_which_show_on_the_home_page(): void
    {
        $this->actingAs($this->admin())->put(route('app.site.campus.update'), [
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'title' => 'Our campus heading',
            'image' => UploadedFile::fake()->image('campus.jpg', 1200, 600),
        ])->assertSessionHasNoErrors();

        $image = CampusSection::sole()->image;
        $this->assertFileExists(public_path($image));

        $this->withSession(['locale' => 'en'])->get(route('home'))
            ->assertSee('Our campus heading')
            ->assertSee('data-video="dQw4w9WgXcQ"', false)
            ->assertSee($image);

        $this->put(route('app.site.campus.update'), ['remove_image' => '1'])->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist(public_path($image));
    }

    public function test_admin_adds_and_deletes_a_facility_photo(): void
    {
        $this->actingAs($this->admin())->post(route('app.site.facilities.store'), [
            'facility_title' => 'Auditorium',
            'facility_image' => UploadedFile::fake()->image('hall.jpg'),
        ])->assertSessionHasNoErrors();

        $facility = CampusFacility::where('title', 'Auditorium')->sole();
        $this->assertFileExists(public_path($facility->image));

        $this->delete(route('app.site.facilities.destroy', $facility))->assertRedirect();
        $this->assertModelMissing($facility);
        $this->assertFileDoesNotExist(public_path($facility->image));
    }

    public function test_invalid_input_and_non_admins_are_rejected(): void
    {
        $this->actingAs($this->admin())->put(route('app.site.campus.update'), [
            'youtube_url' => 'https://example.com/video',
            'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['youtube_url', 'image']);

        $teacher = User::where('email', 'teacher@school.test')->firstOrFail();
        $this->actingAs($teacher)->get(route('app.site.campus'))->assertForbidden();
    }
}
