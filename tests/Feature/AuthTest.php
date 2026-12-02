<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_a_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.role', UserRole::Employee->value);

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    public function test_register_validation_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Another',
            'email' => 'taken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('secret-password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'secret-password',
        ])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('secret-password'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_authenticated_user_can_fetch_profile_and_logout(): void
    {
        User::factory()->create([
            'email' => 'me@example.com',
            'password' => bcrypt('secret-password'),
        ]);

        $token = $this->postJson('/api/login', [
            'email' => 'me@example.com',
            'password' => 'secret-password',
        ])->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'me@example.com');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Forget cached guards so the next request re-checks the (now deleted) token,
        // instead of reusing the authenticated user from the previous test request.
        $this->app['auth']->forgetGuards();

        // The revoked token must no longer authenticate.
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/departments')->assertUnauthorized();
        $this->getJson('/api/employees')->assertUnauthorized();
    }
}
