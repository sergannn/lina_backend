<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MobileAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = DB::table('auth.users')
            ->select('id', 'email', 'encrypted_password')
            ->where('email', $credentials['email'])
            ->whereNull('deleted_at')
            ->first();

        $passwordHash = is_string($user?->encrypted_password ?? null) ? $user->encrypted_password : '';
        if (!$user || $passwordHash === '' || !password_verify($credentials['password'], $passwordHash)) {
            return response()->json(['message' => 'Invalid email or password.'], 422);
        }

        [$plainToken, $tokenId] = $this->issueToken($user->id);

        return response()->json([
            'token' => $plainToken,
            'user' => $this->loadUserPayload($user->id),
            'token_id' => $tokenId,
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
            'username' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $emailExists = DB::table('auth.users')
            ->where('email', $payload['email'])
            ->exists();

        if ($emailExists) {
            return response()->json(['message' => 'Email already exists.'], 422);
        }

        $userId = (string) Str::uuid();

        DB::transaction(function () use ($payload, $userId): void {
            DB::table('auth.users')->insert([
                'instance_id' => '00000000-0000-0000-0000-000000000000',
                'id' => $userId,
                'aud' => 'authenticated',
                'role' => 'authenticated',
                'email' => $payload['email'],
                'encrypted_password' => password_hash($payload['password'], PASSWORD_BCRYPT),
                'email_confirmed_at' => now(),
                'raw_app_meta_data' => json_encode([
                    'provider' => 'email',
                    'providers' => ['email'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'raw_user_meta_data' => json_encode([
                    'sub' => $userId,
                    'email' => $payload['email'],
                    'email_verified' => true,
                    'phone_verified' => false,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => now(),
                'updated_at' => now(),
                'is_sso_user' => false,
                'is_anonymous' => false,
            ]);

            DB::table('profiles')->insert([
                'id' => $userId,
                'username' => $payload['username'],
                'bio' => '',
                'avatar_url' => null,
                'city' => null,
                'latitude' => null,
                'longitude' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        [$plainToken, $tokenId] = $this->issueToken($userId);

        return response()->json([
            'token' => $plainToken,
            'user' => $this->loadUserPayload($userId),
            'token_id' => $tokenId,
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        if (!is_array($user) || empty($user['id'])) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'user' => $this->loadUserPayload($user['id']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $tokenId = $request->attributes->get('mobile_token_id');
        if ($tokenId) {
            DB::table('mobile_api_tokens')->where('id', $tokenId)->delete();
        }

        return response()->json(['ok' => true]);
    }

    private function issueToken(string $userId): array
    {
        $plainToken = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $plainToken);
        $tokenId = (string) Str::uuid();

        DB::table('mobile_api_tokens')->insert([
            'id' => $tokenId,
            'user_id' => $userId,
            'token' => $hashedToken,
            'created_at' => now(),
            'last_used_at' => now(),
        ]);

        return [$plainToken, $tokenId];
    }

    private function loadUserPayload(string $userId): array
    {
        $row = DB::table('auth.users as u')
            ->leftJoin('profiles as p', 'p.id', '=', 'u.id')
            ->select(
                'u.id',
                'u.email',
                'p.username',
                'p.avatar_url',
                'p.bio',
                'p.city',
                'p.latitude',
                'p.longitude',
                'p.created_at',
                'p.updated_at'
            )
            ->where('u.id', $userId)
            ->first();

        if (!$row) {
            return ['id' => $userId];
        }

        $payload = (array) $row;
        $payload['avatar_url'] = $this->normalizeMediaUrl($payload['avatar_url'] ?? null);

        return $payload;
    }

    private function normalizeMediaUrl(?string $url): ?string
    {
        if (!$url) {
            return $url;
        }

        return str_replace('https://lina.panfilius.ru', '', $url);
    }
}
