<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/register', [
            'email' => 'jauns@piemers.lv',
            'password' => 'parole123',
            'password_confirmation' => 'parole123',
        ]);

        $response->assertStatus(201)->assertJsonStructure(['token']);
        $this->assertDatabaseHas('users', ['email' => 'jauns@piemers.lv']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'jau@piemers.lv']);

        $this->postJson('/api/register', [
            'email' => 'jau@piemers.lv',
            'password' => 'parole123',
            'password_confirmation' => 'parole123',
        ])->assertStatus(422);
    }

    public function test_register_rejects_short_password(): void
    {
        $this->postJson('/api/register', [
            'email' => 'isa@piemers.lv',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertStatus(422);
    }

    public function test_user_can_login_with_correct_password(): void
    {
        User::factory()->create([
            'email' => 'tests@piemers.lv',
            'password' => 'parole123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'tests@piemers.lv',
            'password' => 'parole123',
        ])->assertStatus(200)->assertJsonStructure(['token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'tests@piemers.lv',
            'password' => 'parole123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'tests@piemers.lv',
            'password' => 'nepareiza',
        ])->assertStatus(422);
    }

    public function test_subscriptions_require_login(): void
    {
        $this->getJson('/api/subscriptions')->assertStatus(401);
    }
}