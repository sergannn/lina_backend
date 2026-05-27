<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MobileApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return response()->json(['message' => 'Missing bearer token.'], 401);
        }

        $plainToken = trim($matches[1]);
        if ($plainToken === '') {
            return response()->json(['message' => 'Empty bearer token.'], 401);
        }

        $hashedToken = hash('sha256', $plainToken);

        $token = DB::table('mobile_api_tokens')
            ->where('token', $hashedToken)
            ->first();

        if (!$token) {
            return response()->json(['message' => 'Invalid token.'], 401);
        }

        $user = DB::table('auth.users')
            ->select('id', 'email')
            ->where('id', $token->user_id)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'User not found.'], 401);
        }

        DB::table('mobile_api_tokens')
            ->where('id', $token->id)
            ->update(['last_used_at' => now()]);

        $request->attributes->set('mobile_user', (array) $user);
        $request->attributes->set('mobile_token_id', $token->id);

        return $next($request);
    }
}
