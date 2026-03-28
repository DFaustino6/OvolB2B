<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_login(): void
    {
        User::factory()->create([
            'email'    => 'customer@test.com',
            'password' => 'password',
            'role'     => 'customer',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'customer@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['token', 'user']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email'    => 'customer@test.com',
            'password' => 'password',
            'role'     => 'customer',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'customer@test.com',
            'password' => 'wrongpassword',
        ])->assertStatus(401);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/v1/auth/login', [])
             ->assertStatus(422)
             ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_authenticated_user_can_get_their_profile(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $this->actingAs($user)->getJson('/api/v1/me')
             ->assertStatus(200)
             ->assertJsonFragment(['email' => $user->email]);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_user_can_logout(): void
    {
        $user  = User::factory()->create(['role' => 'customer']);
        $token = $user->createToken('api-token')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer ' . $token])
             ->postJson('/api/v1/auth/logout')
             ->assertStatus(200);
    }
}
