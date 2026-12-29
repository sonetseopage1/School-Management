<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends push notifications through Firebase Cloud Messaging (HTTP v1).
 * It signs its own Google access token from the service-account JSON, so no extra package is needed.
 * Without that JSON file every call quietly does nothing.
 */
class FcmService
{
    /** @return array<string, mixed>|null */
    private function credentials(): ?array
    {
        $path = config('services.fcm.credentials');
        if (! $path || ! is_file($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        return is_array($json) && isset($json['project_id'], $json['client_email'], $json['private_key']) ? $json : null;
    }

    public function configured(): bool
    {
        return $this->credentials() !== null;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function accessToken(array $credentials): ?string
    {
        return Cache::remember('fcm.access_token', now()->addMinutes(50), function () use ($credentials): ?string {
            $now = time();
            $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64Url(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            if (! openssl_sign("$header.$claims", $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                return null;
            }

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => "$header.$claims.".$this->base64Url($signature),
            ]);

            return $response->successful() ? $response->json('access_token') : null;
        });
    }

    /**
     * @param  iterable<string>  $tokens
     * @param  array<string, scalar>  $data
     */
    public function send(iterable $tokens, string $title, string $body, array $data = []): void
    {
        $credentials = $this->credentials();
        $tokens = collect($tokens)->filter()->unique()->values();
        if (! $credentials || $tokens->isEmpty()) {
            return;
        }

        $access = $this->accessToken($credentials);
        if (! $access) {
            Log::warning('FCM: could not get an access token.');

            return;
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send";
        $payload = array_map('strval', $data);

        foreach ($tokens->chunk(50) as $chunk) {
            $responses = Http::pool(fn ($pool) => $chunk->map(fn (string $token) => $pool->as($token)->withToken($access)->post($endpoint, [
                'message' => [
                    'token' => $token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => (object) $payload,
                    'android' => ['priority' => 'HIGH'],
                ],
            ]))->all());

            foreach ($responses as $token => $response) {
                if ($response instanceof Response && in_array($response->status(), [400, 404], true)
                    && in_array($response->json('error.status'), ['NOT_FOUND', 'INVALID_ARGUMENT', 'UNREGISTERED'], true)) {
                    DeviceToken::where('token', $token)->delete();
                }
            }
        }
    }
}
