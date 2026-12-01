<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FriendFlowTest extends TestCase
{
    use RefreshDatabase;

    private function completedRide(User $passenger, User $driver, array $overrides = []): RideRequest
    {
        return RideRequest::create(array_merge([
            'passenger_id' => $passenger->id,
            'driver_id' => $driver->id,
            'pickup_label' => 'Plaza de Armas',
            'destination_label' => 'Aeropuerto',
            'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5357,
            'destination_longitude' => -71.9388,
            'distance_km' => 5.4,
            'duration_minutes' => 18,
            'fare_estimate' => 27.5,
            'status' => 'completed',
            'completed_at' => now(),
        ], $overrides));
    }

    public function test_any_account_can_receive_a_friend_request_regardless_of_role(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $otherPassenger = User::factory()->create(['role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);
        $otherDriver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => $otherPassenger->id])
            ->assertCreated()
            ->assertJsonPath('status', 'pending');
        $this->actingAs($driver)->postJson('/altoque/api/friends', ['user_id' => $otherDriver->id])
            ->assertCreated();
        $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => $driver->id])
            ->assertCreated();
        $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => $passenger->id])
            ->assertForbidden();
        $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => 999999])
            ->assertForbidden();
    }

    public function test_invite_code_adds_a_friend_and_rejects_forged_or_self_codes(): void
    {
        $owner = User::factory()->create(['role' => 'driver']);
        $scanner = User::factory()->create(['role' => 'passenger']);
        $code = $this->actingAs($owner)->getJson('/altoque/api/friends/invite')->assertOk()->json('code');

        $this->actingAs($owner)->postJson('/altoque/api/friends/invite', ['code' => $code])
            ->assertForbidden();

        $forged = substr($code, 0, -1).(substr($code, -1) === '0' ? '1' : '0');
        $this->actingAs($scanner)->postJson('/altoque/api/friends/invite', ['code' => $forged])
            ->assertUnprocessable();

        $this->actingAs($scanner)->postJson('/altoque/api/friends/invite', ['code' => $code])
            ->assertCreated()
            ->assertJsonPath('status', 'accepted');

        $this->assertSame('accepted', Friendship::query()->where('pair_key', Friendship::pairKey($owner->id, $scanner->id))->value('status'));
    }

    public function test_search_finds_other_users_by_name_and_skips_blocked_users(): void
    {
        $me = User::factory()->create(['name' => 'Ana Searcher', 'role' => 'passenger']);
        $visible = User::factory()->create(['name' => 'Ana Visible', 'role' => 'driver']);
        $blocked = User::factory()->create(['name' => 'Ana Blocked', 'role' => 'driver']);
        Friendship::create([
            'requester_id' => $blocked->id,
            'addressee_id' => $me->id,
            'pair_key' => Friendship::pairKey($me->id, $blocked->id),
            'status' => 'blocked',
            'blocked_by_id' => $me->id,
        ]);

        $this->actingAs($me)->getJson('/altoque/api/friends/search?q=Ana')
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.id', $visible->id)
            ->assertJsonMissingPath('users.0.email');
        $this->actingAs($me)->getJson('/altoque/api/friends/search?q=A')
            ->assertUnprocessable();
    }

    public function test_declined_request_cannot_be_resent_within_cooldown(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);
        $request = $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => $driver->id])
            ->assertCreated();
        $this->actingAs($driver)->postJson("/altoque/api/friends/{$request->json('friendship_id')}/decline")
            ->assertOk();

        $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => $driver->id])
            ->assertForbidden();

        Friendship::query()->whereKey($request->json('friendship_id'))->update(['responded_at' => now()->subDays(8)]);

        $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => $driver->id])
            ->assertCreated();
    }

    public function test_friend_chat_requires_acceptance_and_is_limited_to_the_pair(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);
        $outsider = User::factory()->create(['role' => 'passenger']);
        $ride = $this->completedRide($passenger, $driver);

        $request = $this->actingAs($passenger)->postJson('/altoque/api/friends', ['user_id' => $driver->id])
            ->assertCreated();
        $friendshipId = $request->json('friendship_id');

        $this->actingAs($passenger)->postJson("/altoque/api/friends/{$friendshipId}/messages", ['body' => 'Hola'])
            ->assertNotFound();
        $this->actingAs($driver)->postJson("/altoque/api/friends/{$friendshipId}/accept")
            ->assertOk();
        $this->actingAs($passenger)->postJson("/altoque/api/friends/{$friendshipId}/messages", ['body' => 'Hola'])
            ->assertCreated();
        $this->actingAs($driver)->getJson("/altoque/api/friends/{$friendshipId}/messages")
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'Hola');
        $this->actingAs($outsider)->getJson("/altoque/api/friends/{$friendshipId}/messages")
            ->assertNotFound();
    }

    public function test_block_closes_chat_but_retains_reportable_message_evidence(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);
        $ride = $this->completedRide($passenger, $driver);
        $friendship = Friendship::create([
            'requester_id' => $passenger->id,
            'addressee_id' => $driver->id,
            'pair_key' => Friendship::pairKey($passenger->id, $driver->id),
            'status' => 'accepted',
        ]);
        $message = $friendship->messages()->create(['sender_id' => $passenger->id, 'body' => 'Reported message']);

        $this->actingAs($driver)->postJson("/altoque/api/friends/messages/{$message->id}/report")
            ->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/friends/{$friendship->id}/block")
            ->assertOk();
        $this->assertDatabaseHas('friend_messages', ['id' => $message->id]);
        $this->assertDatabaseHas('friend_message_reports', ['friend_message_id' => $message->id, 'reporter_id' => $driver->id]);
        $this->actingAs($passenger)->getJson("/altoque/api/friends/{$friendship->id}/messages")
            ->assertNotFound();
    }
}