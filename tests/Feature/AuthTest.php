<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    /** Запросы как у фронта без входа: без токена */
    private function guest(): static
    {
        Auth::forgetGuards();
        $this->app['auth']->guard('sanctum')->forgetUser();

        return $this;
    }

    public function test_login_returns_token_and_camel_case_user(): void
    {
        $res = $this->guest()->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => 'password']);
        $res->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'firstName', 'lastName', 'email', 'phone', 'role']]);
        $this->assertArrayNotHasKey('password', $res->json('user'));
        $this->assertCamelCase($res->json());
    }

    public function test_login_is_case_insensitive_for_email_and_trims_spaces(): void
    {
        $this->guest()->postJson('/api/auth/login', ['email' => ' Admin@Example.com ', 'password' => 'password'])->assertOk();
    }

    public function test_login_with_wrong_password_fails_with_field_error(): void
    {
        $res = $this->guest()->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => 'nope']);
        $this->assertApiError($res, 422, ['email']);
    }

    public function test_login_requires_fields(): void
    {
        $this->assertApiError($this->guest()->postJson('/api/auth/login', []), 422, ['email', 'password']);
    }

    public function test_api_requires_token_when_auth_is_on(): void
    {
        $this->assertApiError($this->guest()->getJson('/api/me'), 401);
        $this->assertApiError($this->guest()->getJson('/api/warehouses'), 401);
    }

    public function test_api_is_open_when_auth_is_off(): void
    {
        config(['skladpro.auth_required' => false]);
        $this->guest()->getJson('/api/me')->assertOk()->assertJsonPath('email', 'admin@example.com');
    }

    public function test_real_token_works_and_logout_revokes_it(): void
    {
        $token = $this->guest()->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => 'password'])->json('token');

        $this->guest()->withToken($token)->getJson('/api/me')->assertOk();
        $this->guest()->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->assertSame(0, User::first()->tokens()->count());
        $this->assertApiError($this->guest()->withToken($token)->getJson('/api/me'), 401);
    }

    public function test_unknown_route_is_json_404(): void
    {
        $this->assertApiError($this->getJson('/api/nope'), 404);
    }
}
