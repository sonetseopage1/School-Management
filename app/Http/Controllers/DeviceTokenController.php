<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phones register (or drop) their push token for the logged-in user. */
class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => 'required|string|max:300',
            'app_version' => 'nullable|string|max:30',
        ]);

        DeviceToken::updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => 'android', 'app_version' => $data['app_version'] ?? null, 'last_seen_at' => now()],
        );

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        DeviceToken::where('user_id', $request->user()->id)->where('token', $request->input('token'))->delete();

        return response()->json(['ok' => true]);
    }
}
