<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('message', 'Registration successful.')
            ->assertJsonPath('user.name', 'Test User')
            ->assertJsonPath('user.email', 'test@example.com')
            ->assertJsonPath('user.role', 'client')
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'refresh_token',
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
        ]);

        $this->assertDatabaseHas('refresh_tokens', [
            'user_id' => User::where('email', 'test@example.com')->first()->id,
        ]);
    }

    public function test_user_can_login(): void
    {
        $user = User::create([
            'name' => 'Login User',
            'email' => 'login@example.com',
            'password' => 'Password123!',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'Password123!',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', 'client')
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'refresh_token',
            ]);

        $this->assertDatabaseHas('refresh_tokens', [
            'user_id' => $user->id,
        ]);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        User::create([
            'name' => 'Login User',
            'email' => 'login@example.com',
            'password' => 'Password123!',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'WrongPassword123!',
        ]);

        $response
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email or password.');
    }

    public function test_user_can_refresh_access_token(): void
    {
        $user = User::create([
            'name' => 'Refresh User',
            'email' => 'refresh@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'refresh@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertOk();

        $oldRefreshToken = $loginResponse->json('refresh_token');

        $oldTokenHash = hash('sha256', $oldRefreshToken);

        $response = $this->postJson('/api/refresh', [
            'refresh_token' => $oldRefreshToken,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('message', 'Token refreshed successfully.')
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'refresh_token',
            ]);

        $newRefreshToken = $response->json('refresh_token');

        $this->assertNotEquals($oldRefreshToken, $newRefreshToken);

        $this->assertDatabaseHas('refresh_tokens', [
            'user_id' => $user->id,
            'token_hash' => $oldTokenHash,
        ]);

        $this->assertDatabaseHas('refresh_tokens', [
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $newRefreshToken),
            'revoked_at' => null,
        ]);

        $this->assertNotNull(
            \App\Models\RefreshToken::where('token_hash', $oldTokenHash)
                ->first()
                ->revoked_at
        );
    }

    public function test_revoked_refresh_token_cannot_be_reused(): void
    {
        User::create([
            'name' => 'Refresh User',
            'email' => 'reuse@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'reuse@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertOk();

        $oldRefreshToken = $loginResponse->json('refresh_token');

        // First refresh should succeed.
        $this->postJson('/api/refresh', [
            'refresh_token' => $oldRefreshToken,
        ])->assertOk();

        // Reusing the old refresh token should fail.
        $response = $this->postJson('/api/refresh', [
            'refresh_token' => $oldRefreshToken,
        ]);

        $response
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Invalid or expired refresh token.'
            );
    }

    public function test_user_can_logout_and_tokens_are_invalidated(): void
    {
        User::create([
            'name' => 'Logout User',
            'email' => 'logout@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'logout@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertOk();

        $accessToken = $loginResponse->json('access_token');
        $refreshToken = $loginResponse->json('refresh_token');

        $logoutResponse = $this
            ->withToken($accessToken)
            ->postJson('/api/logout', [
                'refresh_token' => $refreshToken,
            ]);

        $logoutResponse
            ->assertOk()
            ->assertJsonPath('message', 'Successfully logged out.');

        $this->assertDatabaseHas('refresh_tokens', [
            'token_hash' => hash('sha256', $refreshToken),
        ]);

        $this->assertNotNull(
            \App\Models\RefreshToken::where(
                'token_hash',
                hash('sha256', $refreshToken)
            )->first()->revoked_at
        );

        // The logged-out access token must no longer work.
        $this->withToken($accessToken)
            ->getJson('/api/salons')
            ->assertUnauthorized();
    }

    public function test_expired_refresh_token_cannot_be_used(): void
    {
        $user = User::create([
            'name' => 'Expired Token User',
            'email' => 'expired@example.com',
            'password' => 'Password123!',
        ]);

        $refreshToken = 'expired-test-refresh-token';

        \App\Models\RefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $refreshToken),
            'expires_at' => now()->subDay(),
        ]);

        $response = $this->postJson('/api/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $response
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Invalid or expired refresh token.'
            );
    }

    public function test_protected_endpoints_reject_unauthenticated_users(): void
    {
        $this->getJson('/api/salons')
            ->assertUnauthorized();

        $this->getJson('/api/services')
            ->assertUnauthorized();

        $this->getJson('/api/reservations')
            ->assertUnauthorized();

        $this->postJson('/api/logout', [
            'refresh_token' => 'some-refresh-token',
        ])->assertUnauthorized();
    }
    public function test_access_token_contains_user_id_and_role(): void
    {
        $user = User::create([
            'name' => 'Claims User',
            'email' => 'claims@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'claims@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertOk();

        $accessToken = $loginResponse->json('access_token');

        $payload = JWTAuth::setToken($accessToken)->getPayload();

        $this->assertEquals($user->id, $payload->get('sub'));
        $this->assertEquals('client', $payload->get('role'));

        $this->assertEquals(
            900,
            $payload->get('exp') - $payload->get('iat')
        );
    }

    public function test_refresh_token_expires_after_seven_days(): void
    {
        $user = User::create([
            'name' => 'Lifetime User',
            'email' => 'lifetime@example.com',
            'password' => 'Password123!',
        ]);

        $beforeLogin = now();

        $response = $this->postJson('/api/login', [
            'email' => 'lifetime@example.com',
            'password' => 'Password123!',
        ]);

        $response->assertOk();

        $refreshToken = $response->json('refresh_token');

        $storedToken = \App\Models\RefreshToken::where(
            'token_hash',
            hash('sha256', $refreshToken)
        )->firstOrFail();

        $expectedExpiration = $beforeLogin->copy()->addDays(7);

        $this->assertEquals(
            $expectedExpiration->timestamp,
            $storedToken->expires_at->timestamp
        );

        $this->assertEquals($user->id, $storedToken->user_id);
    }
}
