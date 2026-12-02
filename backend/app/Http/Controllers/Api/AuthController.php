<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $user->refresh();

        return $this->createTokenResponse($user, 201, 'Registration successful.');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        return $this->createTokenResponse($user, 200, 'Login successful.');
    }

    public function refresh(Request $request)
    {
        $validated = $request->validate([
            'refresh_token' => 'required|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $refreshToken = RefreshToken::where(
                'token_hash',
                hash('sha256', $validated['refresh_token'])
            )->lockForUpdate()->first();

            if (
                !$refreshToken ||
                $refreshToken->revoked_at !== null ||
                $refreshToken->expires_at->isPast()
            ) {
                return response()->json([
                    'message' => 'Invalid or expired refresh token.',
                ], 401);
            }

            $user = $refreshToken->user;

            // Atšaukiame panaudotą refresh token.
            $refreshToken->update([
                'revoked_at' => now(),
            ]);

            // Išduodame naują access token.
            $accessToken =auth('api')
                ->setTTL(15)
                ->login($user);

            // SUgeneruojame naują refresh token.
            $newRefreshToken = Str::random(128);

            RefreshToken::create([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $newRefreshToken),
                'expires_at' => now()->addDays(7),
            ]);

            return response()->json([
                'message' => 'Token refreshed successfully.',
                'access_token' => $accessToken,
                'token_type' => 'bearer',
                'expires_in' => 15 * 60,
                'refresh_token' => $newRefreshToken,
            ]);
        });
    }

    public function logout(Request $request)
    {
        $validated = $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $user = auth('api')->user();

        DB::transaction(function () use ($validated, $user) {
            RefreshToken::where('user_id', $user->id)
                ->where('token_hash', hash('sha256', $validated['refresh_token']))
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);
        });

        auth('api')->logout();

        return response()->json([
            'message' => 'Successfully logged out.'
        ]);
    }

    private function createTokenResponse(
        User $user,
        int $status = 200,
        string $message = 'Authentication successful.'
    )
    {
        $accessToken = auth('api')
            ->setTTL(15)
            ->login($user);

        $refreshToken = Str::random(128);

        RefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $refreshToken),
            'expires_at' => now()->addDays(7),
        ]);

        return response()->json([
            'message' => $message,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'access_token' => $accessToken,
            'token_type' => 'bearer',
            'expires_in' => 15 * 60,
            'refresh_token' => $refreshToken,
        ], $status);
    }
}
