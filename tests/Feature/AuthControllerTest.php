<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;
    public function test_user_can_register_successfully(): void
    {
        $payload = [
            'name' => 'Ahmad Ali',
            'email' => 'ahmad@example.com',
            'password' => 'Password123!',
            'role' => 'candidate',
        ];

        $response = $this->postJson('/api/V1/register', $payload);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'message',
                    'data' => ['user', 'token']
                ]);

        $this->assertDatabaseHas('users', [
            'email' => 'ahmad@example.com',
        ]);
    }

    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'ahmad@example.com']);

        $response = $this->postJson('/api/V1/register', [
            'name' => 'Ahmad',
            'email' => 'ahmad@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['email']);
        $response->assertJsonFragment([
            'email' => ["Unable to complete registration with the provided details. Please check your information or try logging in"]
        ]);
    }


    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'ahmad@example.com',
            'password' => bcrypt('Password123!'),
        ]);

        $response = $this->postJson('/api/V1/login', [
            'email' => 'ahmad@example.com',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'data' => ['user', 'token']
                ]);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'ahmad@example.com',
            'password' => bcrypt('Password123!'),
        ]);

        $response = $this->postJson('/api/V1/login', [
            'email' => 'ahmad@example.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertStatus(401);
        $response->assertJsonFragment([
            'message' => 'Invalid credentials'
        ]);
    }
    public function test_login_is_rate_limited_after_too_many_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'ahmad@example.com',
            'password' => bcrypt('CorrectPassword123!'),
        ]);

        $payload = [
            'email' => 'ahmad@example.com',
            'password' => 'WrongPassword!',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/V1/login', $payload)
                ->assertStatus(401);
        }

        $response = $this->postJson('/api/V1/login', $payload);

        $response->assertStatus(429)
                ->assertJsonPath('message', 'Too many requests. You have exceeded the allowed limit, please try again later.')
                ->assertJsonStructure([
                    'message',
                    'errors' => ['retry_after'],
                ]);
}


    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
                        ->deleteJson('/api/V1/logout');

        $response->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unauthenticated_user_cannot_logout(): void
    {
        $response = $this->deleteJson('/api/V1/logout');

        $response->assertStatus(401);
    }
}
