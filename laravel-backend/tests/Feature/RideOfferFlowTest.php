<?php

namespace Tests\Feature;

use App\Models\DriverDocument;
use App\Models\RideOffer;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RideOfferFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createRide(User $passenger, float $fare = 20.00): RideRequest
    {
        return RideRequest::create([
            'passenger_id' => $passenger->id,
            'pickup_label' => 'Plaza de Armas',
            'destination_label' => 'Aeropuerto Velasco Astete',
            'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5357,
            'destination_longitude' => -71.9388,
            'distance_km' => '5.40',
            'duration_minutes' => 18,
            'fare_estimate' => $fare,
            'status' => 'requested',
        ]);
    }

    private function onlineDriver(): User
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true,
            'current_latitude' => -13.5170,
            'current_longitude' => -71.9780,
            'location_updated_at' => now(),
        ]);
        $this->submitLicense($driver);

        return $driver;
    }

    private function driverOffer(User $driver, RideRequest $ride, float $amount): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($driver)->postJson("/altoque/api/rides/{$ride->id}/offers/driver", ['amount' => $amount]);
    }

    public function test_passenger_sees_driver_offers_and_accepts_one(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $firstDriver = $this->onlineDriver();
        $secondDriver = $this->onlineDriver();
        $ride = $this->createRide($passenger, 20);

        $firstOffer = $this->driverOffer($firstDriver, $ride, 18)->assertCreated()->json('offer.id');
        $this->driverOffer($secondDriver, $ride, 22)->assertCreated();

        $this->actingAs($passenger)->getJson("/altoque/api/rides/{$ride->id}/offers")
            ->assertOk()
            ->assertJsonCount(2, 'driver_offers')
            ->assertJsonPath('queued_count', 0);

        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/{$firstOffer}/accept")
            ->assertOk()
            ->assertJsonPath('ride.status', 'accepted');

        $this->assertDatabaseHas('ride_requests', [
            'id' => $ride->id,
            'driver_id' => $firstDriver->id,
            'status' => 'accepted',
        ]);
        $this->assertSame(18.0, (float) $ride->fresh()->fare_estimate);
        $this->assertDatabaseHas('ride_offers', ['id' => $firstOffer, 'status' => 'accepted']);
        $this->assertSame(0, RideOffer::where('ride_request_id', $ride->id)->where('status', 'pending')->count());
    }

    public function test_driver_accepts_passenger_offer_at_passenger_price(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $ride = $this->createRide($passenger, 20);

        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/passenger", ['amount' => 24])
            ->assertCreated();

        $this->actingAs($driver)->postJson("/altoque/api/rides/{$ride->id}/accept")
            ->assertOk()
            ->assertJsonPath('ride.status', 'accepted');

        $this->assertDatabaseHas('ride_requests', [
            'id' => $ride->id,
            'driver_id' => $driver->id,
            'fare_estimate' => 24,
        ]);
    }

    public function test_passenger_cannot_accept_an_offer_after_driver_license_is_rejected(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $ride = $this->createRide($passenger);
        $offer = $this->driverOffer($driver, $ride, 20)->assertCreated()->json('offer.id');
        $driver->driverDocuments()->where('type', 'license')->update(['status' => DriverDocument::STATUS_REJECTED]);

        $this->actingAs($passenger)
            ->postJson("/altoque/api/rides/{$ride->id}/offers/{$offer}/accept")
            ->assertStatus(409);
        $this->assertNull($ride->fresh()->driver_id);
    }

    public function test_driver_incoming_list_includes_the_live_passenger_offer(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $ride = $this->createRide($passenger, 20);

        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/passenger", ['amount' => 22])
            ->assertCreated();

        $rides = $this->actingAs($driver)->getJson('/altoque/api/rides/nearby')
            ->assertOk()
            ->json('rides');

        $this->assertSame(22.0, (float) $rides[0]['passenger_offer']);
    }

    public function test_driver_offers_outside_the_allowed_range_are_rejected(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $ride = $this->createRide($passenger, 20);

        // Driver range is 80% to 150% of the suggested fare: 16.00 to 30.00.
        $this->driverOffer($driver, $ride, 15)->assertStatus(422);
        $this->driverOffer($driver, $ride, 31)->assertStatus(422);
    }

    public function test_passenger_offer_is_not_limited_to_the_fare_range(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $ride = $this->createRide($passenger, 20);

        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/passenger", ['amount' => 35])
            ->assertCreated();
        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/passenger", ['amount' => 5])
            ->assertCreated();
        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/passenger", ['amount' => 0])
            ->assertStatus(422);
    }

    public function test_only_three_driver_offers_are_visible_and_the_rest_queue(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $ride = $this->createRide($passenger, 20);

        $offerIds = [];
        foreach (range(0, 3) as $i) {
            $offerIds[] = $this->driverOffer($this->onlineDriver(), $ride, 17 + $i)
                ->assertCreated()
                ->json('offer.id');
        }

        $this->actingAs($passenger)->getJson("/altoque/api/rides/{$ride->id}/offers")
            ->assertOk()
            ->assertJsonCount(3, 'driver_offers')
            ->assertJsonPath('queued_count', 1);

        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/{$offerIds[3]}/accept")
            ->assertStatus(409);
    }

    public function test_driver_has_one_active_offer_and_limited_rounds(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $ride = $this->createRide($passenger, 20);

        $this->driverOffer($driver, $ride, 18)->assertCreated();
        $this->driverOffer($driver, $ride, 19)->assertCreated();

        $this->assertSame(1, RideOffer::where('ride_request_id', $ride->id)->where('status', 'pending')->count());

        $this->driverOffer($driver, $ride, 20)->assertCreated();
        $this->driverOffer($driver, $ride, 21)->assertStatus(409);
    }

    public function test_expired_offers_cannot_be_accepted(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $ride = $this->createRide($passenger, 20);

        $offerId = $this->driverOffer($driver, $ride, 18)->assertCreated()->json('offer.id');

        $this->travel(3)->minutes();

        $this->actingAs($passenger)->getJson("/altoque/api/rides/{$ride->id}/offers")
            ->assertOk()
            ->assertJsonCount(0, 'driver_offers');
        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/{$offerId}/accept")
            ->assertStatus(409);
    }
}
