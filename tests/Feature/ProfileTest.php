<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_email(): void
    {
        $user = User::factory()->create(['email' => 'vecais@piemers.lv']);
        Sanctum::actingAs($user);

        $this->putJson('/api/account/email', ['email' => 'jaunais@piemers.lv'])
            ->assertStatus(200)
            ->assertJsonPath('email', 'jaunais@piemers.lv');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'jaunais@piemers.lv',
        ]);
    }

    public function test_email_cannot_be_taken_by_another_user(): void
    {
        User::factory()->create(['email' => 'aiznemts@piemers.lv']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/account/email', ['email' => 'aiznemts@piemers.lv'])
            ->assertStatus(422);
    }

    public function test_invalid_email_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/account/email', ['email' => 'nav-epasts'])
            ->assertStatus(422);
    }

    public function test_profile_requires_login(): void
    {
        $this->putJson('/api/account/email', ['email' => 'x@piemers.lv'])
            ->assertStatus(401);
        $this->putJson('/api/account/password', [])->assertStatus(401);
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'email' => 'parole@piemers.lv',
            'password' => 'vecaparole1',
        ]);
        Sanctum::actingAs($user);

        $this->putJson('/api/account/password', [
            'current_password' => 'vecaparole1',
            'password' => 'jaunaparole1',
            'password_confirmation' => 'jaunaparole1',
        ])->assertStatus(200);

        $this->postJson('/api/login', [
            'email' => 'parole@piemers.lv',
            'password' => 'jaunaparole1',
        ])->assertStatus(200);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'vecaparole1']);
        Sanctum::actingAs($user);

        $this->putJson('/api/account/password', [
            'current_password' => 'nepareiza',
            'password' => 'jaunaparole1',
            'password_confirmation' => 'jaunaparole1',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');
    }

    public function test_short_new_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'vecaparole1']);
        Sanctum::actingAs($user);

        $this->putJson('/api/account/password', [
            'current_password' => 'vecaparole1',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertStatus(422);
    }
}