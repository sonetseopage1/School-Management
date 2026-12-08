<?php

namespace Tests\Feature;

use App\Models\HomeHero;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class HomeHeroTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_replaces_the_hero_photo_and_restores_the_default(): void
    {
        HomeHero::query()->delete();
        $admin = User::where('email', 'admin@school.test')->firstOrFail();

        $this->get(route('home'))->assertSee(HomeHero::DEFAULT_IMAGE);

        $this->actingAs($admin)->put(route('app.site.hero.update'), [
            'image' => UploadedFile::fake()->image('hero.jpg', 1920, 1080),
        ])->assertSessionHasNoErrors();

        $image = HomeHero::sole()->image;
        $this->assertFileExists(public_path($image));
        $this->get(route('home'))->assertSee($image);

        $this->put(route('app.site.hero.update'), ['remove_image' => '1'])->assertSessionHasNoErrors();
        $this->assertNull(HomeHero::sole()->image);
        $this->assertFileDoesNotExist(public_path($image));
    }

    public function test_non_images_and_non_admins_are_rejected(): void
    {
        $admin = User::where('email', 'admin@school.test')->firstOrFail();
        $this->actingAs($admin)->put(route('app.site.hero.update'), [
            'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');

        $teacher = User::where('email', 'teacher@school.test')->firstOrFail();
        $this->actingAs($teacher)->get(route('app.site.hero'))->assertForbidden();
    }
}
