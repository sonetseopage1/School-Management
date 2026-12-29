<?php

namespace Tests\Feature;

use App\Models\AppRelease;
use App\Models\Branch;
use App\Models\DeviceToken;
use App\Models\Notice;
use App\Models\User;
use App\Services\FcmService;
use App\Services\PushNotifier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Requires the seeded demo database (php artisan migrate:fresh --seed). */
class AndroidAppTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'admin@school.test')->firstOrFail();
        AppRelease::query()->delete();
    }

    private function release(int $code, bool $mandatory = false): AppRelease
    {
        return AppRelease::create(['version_name' => "1.0.$code", 'version_code' => $code, 'apk_url' => "https://example.com/app-$code.apk", 'is_mandatory' => $mandatory]);
    }

    public function test_version_endpoint_says_nothing_until_a_release_exists(): void
    {
        $this->getJson(route('mobile.version', ['code' => 1]))->assertOk()->assertJson(['update' => false, 'force' => false, 'latest_code' => null]);
    }

    public function test_old_app_is_asked_to_update_and_forced_only_below_the_mandatory_version(): void
    {
        $this->release(2);
        $this->release(3, mandatory: true);
        $this->release(4);

        $this->getJson(route('mobile.version', ['code' => 2]))->assertJson(['update' => true, 'force' => true, 'minimum_code' => 3, 'latest_code' => 4]);
        $this->getJson(route('mobile.version', ['code' => 3]))->assertJson(['update' => true, 'force' => false]);
        $this->getJson(route('mobile.version', ['code' => 4]))->assertJson(['update' => false, 'force' => false]);
    }

    public function test_download_goes_to_the_newest_apk(): void
    {
        $this->release(2);
        $this->release(5);

        $this->get(route('mobile.download'))->assertRedirect('https://example.com/app-5.apk');
    }

    public function test_only_the_super_admin_publishes_releases(): void
    {
        $this->actingAs($this->admin)->post(route('app.releases.store'), ['version_name' => '1.2.0', 'version_code' => 7, 'apk_url' => 'https://example.com/a.apk', 'is_mandatory' => 1])->assertRedirect();
        $this->assertDatabaseHas('app_releases', ['version_code' => 7, 'is_mandatory' => 1]);

        $manager = User::create(['name' => 'M', 'email' => 'm@app.test', 'password' => 'password', 'role' => 'branch_manager', 'branch_id' => Branch::mainId(), 'is_active' => true]);
        $this->actingAs($manager)->get(route('app.releases.index'))->assertForbidden();
        $this->post(route('app.releases.store'), ['version_name' => '9', 'version_code' => 9, 'apk_url' => 'https://example.com/b.apk'])->assertForbidden();
    }

    public function test_a_release_needs_an_apk_or_a_link(): void
    {
        $this->actingAs($this->admin)->post(route('app.releases.store'), ['version_name' => '1.0.0', 'version_code' => 8])->assertSessionHasErrors(['apk', 'apk_url']);
    }

    public function test_phone_registers_and_logout_drops_its_token(): void
    {
        $this->actingAs($this->admin)->postJson(route('app.device-token.store'), ['token' => 'tok-123', 'app_version' => '1.0.0'])->assertOk();
        $this->assertDatabaseHas('device_tokens', ['token' => 'tok-123', 'user_id' => $this->admin->id]);

        $this->post(route('logout'), ['device_token' => 'tok-123'])->assertRedirect();
        $this->assertDatabaseMissing('device_tokens', ['token' => 'tok-123']);
    }

    public function test_push_does_nothing_without_firebase_credentials(): void
    {
        Http::fake();
        config(['services.fcm.credentials' => storage_path('app/missing.json')]);
        DeviceToken::create(['user_id' => $this->admin->id, 'token' => 'tok-1']);

        app(PushNotifier::class)->toUsers([$this->admin->id], 'Hi', 'Body', 'https://example.com');

        Http::assertNothingSent();
        $this->assertFalse(app(FcmService::class)->configured());
    }

    public function test_notice_push_reaches_only_the_audience_with_a_registered_phone(): void
    {
        $path = storage_path('framework/testing/fcm.json');
        File::ensureDirectoryExists(dirname($path));
        $options = ['private_key_bits' => 2048];
        $key = @openssl_pkey_new($options);
        if (! $key && is_file($cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf')) {
            $options['config'] = $cnf;
            $key = openssl_pkey_new($options);
        }
        $key || $this->markTestSkipped('OpenSSL cannot generate a key here.');
        openssl_pkey_export($key, $pem, null, $options);
        File::put($path, json_encode(['project_id' => 'demo', 'client_email' => 'svc@demo.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['services.fcm.credentials' => $path]);
        Cache::forget('fcm.access_token');
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['access_token' => 'abc']), 'fcm.googleapis.com/*' => Http::response(['name' => 'ok'])]);

        $teacher = User::where('email', 'teacher@school.test')->firstOrFail();
        $guardian = User::where('role', 'guardian')->firstOrFail();
        DeviceToken::create(['user_id' => $teacher->id, 'token' => 'teacher-phone']);
        DeviceToken::create(['user_id' => $guardian->id, 'token' => 'guardian-phone']);

        $notice = Notice::create(['title' => 'Staff meeting', 'audience' => 'teachers', 'category' => 'general', 'published_at' => now(), 'created_by' => $this->admin->id]);
        app(PushNotifier::class)->notice($notice);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'messages:send') && $r['message']['token'] === 'teacher-phone' && $r['message']['notification']['title'] === 'Staff meeting');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'messages:send') && $r['message']['token'] === 'guardian-phone');

        File::delete($path);
        Cache::forget('fcm.access_token');
    }
}
