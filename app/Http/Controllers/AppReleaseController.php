<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use App\Models\DeviceToken;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Super admin publishes Android builds and decides whether installed apps must update. */
class AppReleaseController extends Controller
{
    public function index(): View
    {
        return view('admin.releases.index', [
            'releases' => AppRelease::query()->with('author')->orderByDesc('version_code')->get(),
            'minimumCode' => AppRelease::minimumCode(),
            'devices' => DeviceToken::query()->count(),
            'pushReady' => app(FcmService::class)->configured(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'version_name' => 'required|string|max:30',
            'version_code' => 'required|integer|min:1|unique:app_releases,version_code',
            'apk' => 'nullable|file|extensions:apk|max:204800|required_without:apk_url',
            'apk_url' => 'nullable|url|max:500|required_without:apk',
            'notes' => 'nullable|string|max:2000',
            'notes_bn' => 'nullable|string|max:2000',
        ]);

        $release = new AppRelease([
            'version_name' => $data['version_name'],
            'version_code' => $data['version_code'],
            'apk_url' => $data['apk_url'] ?? null,
            'notes' => $data['notes'] ?? null,
            'notes_bn' => $data['notes_bn'] ?? null,
            'is_mandatory' => $request->boolean('is_mandatory'),
            'created_by' => $request->user()->id,
        ]);
        if ($request->hasFile('apk')) {
            $release->apk_path = store_upload($request->file('apk'), 'app');
        }
        $release->save();

        return redirect()->route('app.releases.index')->with('ok', __('Release published.'));
    }

    public function destroy(AppRelease $release): RedirectResponse
    {
        delete_upload($release->apk_path);
        $release->delete();

        return redirect()->route('app.releases.index')->with('ok', __('Deleted.'));
    }

    /** Public: the app asks which version it should be running. */
    public function version(Request $request): JsonResponse
    {
        $current = (int) $request->query('code');
        $latest = AppRelease::latest();
        $minimum = AppRelease::minimumCode();

        return response()->json([
            'latest_code' => $latest?->version_code,
            'latest_name' => $latest?->version_name,
            'minimum_code' => $minimum,
            'force' => $latest !== null && $current < $minimum,
            'update' => $latest !== null && $current < $latest->version_code,
            'url' => $latest ? route('mobile.download') : null,
            'notes' => $latest?->notes,
            'notes_bn' => $latest?->notes_bn,
        ])->header('Cache-Control', 'no-store');
    }

    /** Public: sends the phone to the newest APK. */
    public function download(): RedirectResponse
    {
        $url = AppRelease::latest()?->downloadUrl();
        abort_unless($url, 404);

        return redirect()->away($url);
    }
}
