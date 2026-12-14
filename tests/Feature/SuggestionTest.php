<?php

namespace Tests\Feature;

use App\Models\EmailSuggestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuggestionTest extends TestCase
{
    use RefreshDatabase;

    private function suggestionFor(User $user, array $extra = []): EmailSuggestion
    {
        return EmailSuggestion::create(array_merge([
            'user_id' => $user->id,
            'message_id' => 'msg-' . uniqid(),
            'name' => 'Netflix',
            'amount' => 12.99,
            'next_payment' => now()->addDays(20)->toDateString(),
            'sender' => 'info@netflix.com',
            'status' => 'pending',
        ], $extra));
    }

    public function test_user_sees_only_own_pending_suggestions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->suggestionFor($user);
        $this->suggestionFor($user, ['status' => 'rejected']);
        $this->suggestionFor($other);

        Sanctum::actingAs($user);

        $this->getJson('/api/suggestions')
            ->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Netflix');
    }

    public function test_accepting_creates_subscription(): void
    {
        $user = User::factory()->create();
        $s = $this->suggestionFor($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/suggestions/{$s->id}/accept")->assertStatus(201);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'name' => 'Netflix',
            'category' => 'Cits',
        ]);
        $this->assertDatabaseHas('email_suggestions', ['id' => $s->id, 'status' => 'accepted']);
    }

    public function test_user_can_correct_values_when_accepting(): void
    {
        $user = User::factory()->create();
        $s = $this->suggestionFor($user, ['amount' => null, 'next_payment' => null]);
        Sanctum::actingAs($user);

        $this->postJson("/api/suggestions/{$s->id}/accept", [
            'amount' => 9.99,
            'next_payment' => now()->addDays(10)->toDateString(),
            'category' => 'Izklaide',
        ])->assertStatus(201);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'amount' => 9.99,
            'category' => 'Izklaide',
        ]);
    }

    public function test_accepting_requires_amount_and_date(): void
    {
        $user = User::factory()->create();
        $s = $this->suggestionFor($user, ['amount' => null, 'next_payment' => null]);
        Sanctum::actingAs($user);

        $this->postJson("/api/suggestions/{$s->id}/accept")->assertStatus(422);

        $this->assertDatabaseHas('email_suggestions', ['id' => $s->id, 'status' => 'pending']);
    }

    public function test_rejecting_hides_suggestion(): void
    {
        $user = User::factory()->create();
        $s = $this->suggestionFor($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/suggestions/{$s->id}/reject")->assertStatus(200);

        $this->getJson('/api/suggestions')->assertJsonCount(0);
        $this->assertDatabaseMissing('subscriptions', ['user_id' => $user->id]);
    }

    public function test_cannot_touch_other_users_suggestion(): void
    {
        $owner = User::factory()->create();
        $s = $this->suggestionFor($owner);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/suggestions/{$s->id}/accept")->assertStatus(404);
        $this->postJson("/api/suggestions/{$s->id}/reject")->assertStatus(404);
    }

    public function test_suggestions_require_login(): void
    {
        $this->getJson('/api/suggestions')->assertStatus(401);
    }
}