<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripApiTest extends TestCase
{
    use RefreshDatabase;

    private function tripPayload(array $overrides = []): array
    {
        return array_merge([
            'origin_label' => 'Mi ubicación actual',
            'destination_label' => 'Plaza de Armas, Cusco',
            'origin_latitude' => -13.5201,
            'origin_longitude' => -71.9675,
            'destination_latitude' => -13.5319,
            'destination_longitude' => -71.9674,
            'distance_km' => '3.21',
            'duration_minutes' => 12,
            'suggested_fare' => '24.50',
        ], $overrides);
    }

    public function test_guests_cannot_store_trips(): void
    {
        $this->postJson('/altoque/api/trips', $this->tripPayload())
            ->assertStatus(401);

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_guests_cannot_view_trip_history(): void
    {
        $this->getJson('/altoque/api/trips')->assertUnauthorized();
    }

    public function test_authenticated_users_only_see_their_own_trip_history(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownTrip = Trip::create($this->tripPayload() + [
            'user_id' => $user->id,
            'status' => 'completed',
        ]);
        Trip::create($this->tripPayload(['destination_label' => 'Private trip']) + [
            'user_id' => $otherUser->id,
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->getJson('/altoque/api/trips')
            ->assertOk()
            ->assertJsonCount(1, 'trips')
            ->assertJsonPath('trips.0.id', $ownTrip->id)
            ->assertJsonMissing(['destination_label' => 'Private trip']);
    }

    public function test_authenticated_user_can_start_a_trip(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/altoque/api/trips', $this->tripPayload())
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        $tripId = $response->json('trip.id');

        $this->assertDatabaseHas('trips', [
            'id' => $tripId,
            'user_id' => $user->id,
            'destination_label' => 'Plaza de Armas, Cusco',
            'status' => 'started',
        ]);
    }

    public function test_trip_payload_is_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/altoque/api/trips', $this->tripPayload([
                'origin_latitude' => 200,
                'distance_km' => -1,
                'destination_label' => '',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['origin_latitude', 'distance_km', 'destination_label']);

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_authenticated_user_can_complete_their_trip(): void
    {
        $user = User::factory()->create();
        $tripId = $this->actingAs($user)
            ->postJson('/altoque/api/trips', $this->tripPayload())
            ->json('trip.id');

        $this->actingAs($user)
            ->postJson("/altoque/api/trips/{$tripId}/complete")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('trips', ['id' => $tripId, 'status' => 'completed']);
    }

    public function test_users_cannot_complete_trips_of_other_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $trip = Trip::create($this->tripPayload() + ['user_id' => $owner->id, 'status' => 'started']);

        $this->actingAs($other)
            ->postJson("/altoque/api/trips/{$trip->id}/complete")
            ->assertNotFound();

        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'status' => 'started']);
    }
}
