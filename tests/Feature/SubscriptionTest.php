<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Netflix',
            'amount' => 12.99,
            'next_payment' => now()->addDays(10)->toDateString(),
            'rarely_used' => false,
            'category' => 'Izklaide',
            'remind_days_before' => 3,
        ], $extra);
    }

    public function test_user_can_create_and_list_subscription(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/subscriptions', $this->payload())
            ->assertSuccessful();

        $this->getJson('/api/subscriptions')
            ->assertStatus(200)
            ->assertJsonCount(1);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Netflix',
        ]);
    }

    public function test_user_can_update_subscription(): void
    {
        $user = User::factory()->create();
        $sub = $user->subscriptions()->create($this->payload());
        Sanctum::actingAs($user);

        $this->putJson('/api/subscriptions/' . $sub->id, $this->payload(['name' => 'Spotify']))
            ->assertSuccessful();

        $this->assertDatabaseHas('subscriptions', ['id' => $sub->id, 'name' => 'Spotify']);
    }

    public function test_user_can_delete_subscription(): void
    {
        $user = User::factory()->create();
        $sub = $user->subscriptions()->create($this->payload());
        Sanctum::actingAs($user);

        $this->deleteJson('/api/subscriptions/' . $sub->id)->assertSuccessful();

        $this->assertDatabaseMissing('subscriptions', ['id' => $sub->id]);
    }

    public function test_user_cannot_see_or_change_other_users_subscription(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $sub = $owner->subscriptions()->create($this->payload());

        Sanctum::actingAs($other);

        $this->getJson('/api/subscriptions')->assertJsonCount(0);
        $this->getJson('/api/subscriptions/' . $sub->id)->assertStatus(404);
        $this->deleteJson('/api/subscriptions/' . $sub->id)->assertStatus(404);

        $this->assertDatabaseHas('subscriptions', ['id' => $sub->id]);
    }

    public function test_subscription_requires_name(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/subscriptions', $this->payload(['name' => '']))
            ->assertStatus(422);
    }

    public function test_subscription_rejects_unknown_category(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/subscriptions', $this->payload(['category' => 'Nepareiza']))
            ->assertStatus(422);
    }
}