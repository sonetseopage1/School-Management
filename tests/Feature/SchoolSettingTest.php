<?php

namespace Tests\Feature;

use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class SchoolSettingTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::where('email', 'admin@school.test')->firstOrFail();
    }

    public function test_saved_name_and_logo_show_on_website_portal_and_manifest(): void
    {
        SchoolSetting::query()->delete();

        $this->actingAs($this->admin())->put(route('app.site.settings.update'), [
            'name' => 'Green Valley College',
            'name_bn' => 'গ্রিন ভ্যালি কলেজ',
            'short_name' => 'Green Valley',
            'phone' => '01711-000000',
            'facebook' => 'https://facebook.com/greenvalley',
            'logo' => UploadedFile::fake()->image('logo.png', 512, 512),
        ])->assertSessionHasNoErrors();

        $logo = SchoolSetting::sole()->logo;
        $this->assertFileExists(public_path($logo));

        $this->withSession(['locale' => 'en'])->get(route('home'))
            ->assertSee('Green Valley College')
            ->assertSee('01711-000000')
            ->assertSee('https://facebook.com/greenvalley')
            ->assertSee($logo);
        $this->get(route('app.dashboard'))->assertSee('Green Valley')->assertSee($logo);
        $this->get(route('manifest'))->assertJsonPath('name', 'Green Valley College')->assertSee('logo', false);

        $this->put(route('app.site.settings.update'), [
            'name' => 'Green Valley College', 'name_bn' => 'গ্রিন ভ্যালি কলেজ', 'short_name' => 'Green Valley', 'remove_logo' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertNull(SchoolSetting::sole()->logo);
        $this->assertFileDoesNotExist(public_path($logo));
    }

    public function test_invalid_input_and_non_admins_are_rejected(): void
    {
        $this->actingAs($this->admin())->put(route('app.site.settings.update'), [
            'facebook' => 'javascript:alert(1)',
            'logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml'),
        ])->assertSessionHasErrors(['name', 'short_name', 'facebook', 'logo']);

        $teacher = User::where('email', 'teacher@school.test')->firstOrFail();
        $this->actingAs($teacher)->get(route('app.site.settings'))->assertForbidden();
    }
}
