<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function addSubscription(User $user): void
    {
        $user->subscriptions()->create([
            'name' => 'Gym',
            'amount' => 25,
            'next_payment' => now()->addDays(5)->toDateString(),
            'rarely_used' => false,
            'category' => 'Veselība',
            'remind_days_before' => 3,
        ]);
    }

    public function test_user_can_export_own_data(): void
    {
        $user = User::factory()->create(['email' => 'dati@piemers.lv']);
        $this->addSubscription($user);
        Sanctum::actingAs($user);

        $this->getJson('/api/account/export')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'dati@piemers.lv')
            ->assertJsonCount(1, 'subscriptions');
    }

    public function test_export_requires_login(): void
    {
        $this->getJson('/api/account/export')->assertStatus(401);
    }

    public function test_user_can_delete_account_with_all_data(): void
    {
        $user = User::factory()->create();
        $this->addSubscription($user);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/account')->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $user->id]);
    }
}