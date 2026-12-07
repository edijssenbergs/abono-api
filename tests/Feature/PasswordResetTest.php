<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function giveCode(string $email, string $code, $createdAt): void
    {
        DB::table('password_reset_tokens')->insert([
            'email' => $email,
            'token' => Hash::make($code),
            'created_at' => $createdAt,
        ]);
    }

    private function resetBody(string $code): array
    {
        return [
            'email' => 'reset@piemers.lv',
            'code' => $code,
            'password' => 'jaunaparole1',
            'password_confirmation' => 'jaunaparole1',
        ];
    }

    public function test_forgot_password_creates_code_for_existing_user(): void
    {
        User::factory()->create(['email' => 'reset@piemers.lv']);

        $this->postJson('/api/forgot-password', ['email' => 'reset@piemers.lv'])
            ->assertStatus(200);

        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'reset@piemers.lv']);
    }

    public function test_forgot_password_hides_unknown_email(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'nav@piemers.lv'])
            ->assertStatus(200);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nav@piemers.lv']);
    }

    public function test_correct_code_changes_password(): void
    {
        User::factory()->create(['email' => 'reset@piemers.lv', 'password' => 'vecaparole1']);
        $this->giveCode('reset@piemers.lv', '123456', now());

        $this->postJson('/api/reset-password', $this->resetBody('123456'))
            ->assertStatus(200);

        $this->postJson('/api/login', [
            'email' => 'reset@piemers.lv',
            'password' => 'jaunaparole1',
        ])->assertStatus(200);
    }

    public function test_wrong_code_is_rejected(): void
    {
        User::factory()->create(['email' => 'reset@piemers.lv']);
        $this->giveCode('reset@piemers.lv', '123456', now());

        $this->postJson('/api/reset-password', $this->resetBody('999999'))
            ->assertStatus(422);
    }

    public function test_expired_code_is_rejected(): void
    {
        User::factory()->create(['email' => 'reset@piemers.lv']);
        $this->giveCode('reset@piemers.lv', '123456', now()->subMinutes(31));

        $this->postJson('/api/reset-password', $this->resetBody('123456'))
            ->assertStatus(422);
    }
}