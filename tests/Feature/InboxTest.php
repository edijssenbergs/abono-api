<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_gets_personal_inbox_address(): void
    {
        config(['inbox.address' => 'ieteikumi@gmail.com']);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/inbox')->assertStatus(200);

        $token = $user->fresh()->inbox_token;
        $this->assertNotEmpty($token);
        $response->assertJsonPath('address', "ieteikumi+{$token}@gmail.com");
    }

    public function test_address_stays_the_same_on_repeated_requests(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $first = $this->getJson('/api/inbox')->json('address');
        $second = $this->getJson('/api/inbox')->json('address');

        $this->assertSame($first, $second);
    }

    public function test_different_users_get_different_addresses(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $a = $this->getJson('/api/inbox')->json('address');

        Sanctum::actingAs(User::factory()->create());
        $b = $this->getJson('/api/inbox')->json('address');

        $this->assertNotSame($a, $b);
    }

    public function test_inbox_requires_login(): void
    {
        $this->getJson('/api/inbox')->assertStatus(401);
    }
}