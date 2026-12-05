<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class Phase2AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_as_customer_or_shopkeeper_but_not_admin(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Asha Customer',
            'email' => 'asha@example.com',
            'phone' => '+919999999901',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'customer',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['message', 'token', 'user' => ['id', 'name', 'email', 'role']]);

        $this->assertDatabaseHas('users', [
            'email' => 'asha@example.com',
            'role' => 'customer',
        ]);

        // Admin role must be rejected
        $adminAttempt = $this->postJson('/api/auth/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'admin',
        ]);

        $adminAttempt->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['role']]);
    }

    public function test_login_me_update_profile_fcm_and_logout(): void
    {
        $user = User::create([
            'name' => 'Ravi Shop',
            'email' => 'ravi@example.com',
            'password' => Hash::make('Secret123'),
            'role' => 'shopkeeper',
            'is_active' => true,
        ]);

        // Wrong password
        $this->postJson('/api/auth/login', [
            'email' => 'ravi@example.com',
            'password' => 'WrongPass',
        ])->assertStatus(422);

        // Valid login
        $login = $this->postJson('/api/auth/login', [
            'email' => 'ravi@example.com',
            'password' => 'Secret123',
        ]);
        $login->assertOk()->assertJsonPath('user.role', 'shopkeeper');
        $token = $login->json('token');

        // Me
        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'ravi@example.com');

        // Update profile
        $this->withToken($token)
            ->putJson('/api/auth/me', [
                'name' => 'Ravi Updated',
                'phone' => '+919888888888',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Ravi Updated')
            ->assertJsonPath('user.phone', '+919888888888');

        // Save FCM token
        $this->withToken($token)
            ->postJson('/api/auth/fcm-token', [
                'token' => 'fcm_device_token_abc123',
                'device_type' => 'android',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('fcm_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm_device_token_abc123',
        ]);

        // Logout
        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        // Token revoked: clear guard cache and verify 401
        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_forgot_and_reset_password(): void
    {
        $user = User::create([
            'name' => 'Reset User',
            'email' => 'reset@example.com',
            'password' => Hash::make('OldPass123'),
            'role' => 'customer',
        ]);

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'reset@example.com',
        ])->assertOk();

        $token = Password::createToken($user);

        $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'reset@example.com',
            'password' => 'NewPass123',
        ])->assertOk();
    }

    public function test_role_middleware_returns_json_403_for_wrong_role(): void
    {
        $customer = User::create([
            'name' => 'Cust',
            'email' => 'cust@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $middleware = new RoleMiddleware();
        $request = Request::create('/api/admin/dashboard', 'GET');
        $request->setUserResolver(fn () => $customer);

        $response = $middleware->handle($request, fn () => response()->json(['ok' => true]), 'admin');

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertArrayHasKey('message', json_decode($response->getContent(), true));
    }
}
