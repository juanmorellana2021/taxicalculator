<?php

namespace Tests\Feature;

use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class VehicleDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_registration_requires_complete_valid_vehicle_details(): void
    {
        $registration = [
            'name' => 'Driver',
            'email' => 'driver@example.test',
            'password' => 'SafePassword123',
            'password_confirmation' => 'SafePassword123',
        ];
        $this->post('http://driver.altoquetaxi.test/register', $registration)
            ->assertSessionHasErrors(['vehicle_type', 'vehicle_make', 'vehicle_model', 'vehicle_year', 'vehicle_color']);
        $this->assertDatabaseMissing('users', ['email' => $registration['email']]);
        $this->post('http://driver.altoquetaxi.test/register', $registration + array_merge($this->vehicleData(), ['vehicle_year' => now()->year + 2]))
            ->assertSessionHasErrors('vehicle_year');
        $this->assertDatabaseMissing('users', ['email' => $registration['email']]);
    }

    public function test_google_driver_and_existing_drivers_can_complete_and_edit_their_vehicle(): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getEmail')->andReturn('google-driver@example.test');
        $googleUser->shouldReceive('getName')->andReturn('Google Driver');
        $provider = Mockery::mock();
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('http://driver.altoquetaxi.test/auth/google/callback')->assertRedirect();
        $driver = User::where('email', 'google-driver@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($driver);
        $this->get('http://driver.altoquetaxi.test/altoque')
            ->assertOk()->assertSee('Completar vehículo');
        $this->get('http://driver.altoquetaxi.test/altoque/vehiculo')->assertOk();
        $this->put('http://driver.altoquetaxi.test/altoque/vehiculo', $this->vehicleData())->assertRedirect();
        $this->assertDatabaseHas('driver_settings', ['user_id' => $driver->id, 'vehicle_make' => 'Toyota']);
        $this->get('http://driver.altoquetaxi.test/altoque')->assertDontSee('Completar vehículo');
        $this->put('http://driver.altoquetaxi.test/altoque/vehiculo', array_merge($this->vehicleData(), ['vehicle_color' => 'Azul']))->assertRedirect();
        $this->assertSame('Azul', $driver->fresh()->driverSettings->vehicle_color);

        $passenger = User::factory()->create(['role' => 'passenger']);
        $this->actingAs($passenger)->put('/altoque/vehiculo', $this->vehicleData())->assertForbidden();
    }

    public function test_incomplete_vehicle_blocks_new_driver_work_but_not_existing_ride(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverSettings()->create([
            'is_available' => true,
            'current_latitude' => -13.517,
            'current_longitude' => -71.978,
            'location_updated_at' => now(),
        ]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $ride = $this->ride($passenger);

        $this->actingAs($driver)->getJson('/altoque/api/driver/availability')->assertJsonPath('is_available', false);
        $this->actingAs($driver)->postJson('/altoque/api/driver/availability', [
            'is_available' => true, 'latitude' => -13.517, 'longitude' => -71.978,
        ])->assertStatus(422);
        $this->getJson('/altoque/api/taxis/nearby?latitude=-13.517&longitude=-71.978')->assertJsonCount(0, 'taxis');
        $this->getJson('/altoque/api/rides/nearby')->assertJsonCount(0, 'rides');
        $this->postJson("/altoque/api/rides/{$ride->id}/accept")->assertStatus(409);
        $this->postJson("/altoque/api/rides/{$ride->id}/offers/driver", ['amount' => 20])->assertStatus(409);

        $ride->update(['driver_id' => $driver->id, 'status' => 'accepted', 'accepted_at' => now()]);
        $this->getJson('/altoque/api/driver/availability')->assertJsonPath('is_available', true);
        $this->postJson("/altoque/api/rides/{$ride->id}/start")->assertOk();
        $this->postJson("/altoque/api/rides/{$ride->id}/complete")->assertOk();
    }

    public function test_vehicle_is_visible_to_assigned_passenger_and_admin_only(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $this->submitLicense($driver);
        $driver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true, 'current_latitude' => -13.517,
            'current_longitude' => -71.978, 'location_updated_at' => now(),
        ]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $other = User::factory()->create(['role' => 'passenger']);
        $ride = $this->ride($passenger);
        $this->actingAs($passenger)->getJson('/altoque/api/rides/active')->assertJsonPath('ride.driver', null);
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$ride->id}/accept")->assertOk();
        $this->actingAs($passenger)->getJson('/altoque/api/rides/active')
            ->assertJsonPath('ride.driver.vehicle.make', 'Toyota')
            ->assertJsonPath('ride.driver.vehicle.model', 'Corolla')
            ->assertJsonPath('ride.driver.vehicle.year', 2020)
            ->assertJsonPath('ride.driver.vehicle.color', 'Blanco');
        $this->actingAs($driver)->getJson('/altoque/api/rides/active')->assertJsonPath('ride.driver.vehicle', null);
        $this->actingAs($other)->getJson('/altoque/api/rides/active')->assertJsonPath('ride', null);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get("/admin/users/{$driver->id}")->assertOk()->assertSee('Toyota')->assertSee('Corolla');
    }

    public function test_passenger_cannot_accept_an_old_offer_if_driver_vehicle_is_incomplete(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $this->submitLicense($driver);
        $driver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true, 'current_latitude' => -13.517,
            'current_longitude' => -71.978, 'location_updated_at' => now(),
        ]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $ride = $this->ride($passenger);
        $offer = $this->actingAs($driver)->postJson("/altoque/api/rides/{$ride->id}/offers/driver", ['amount' => 20])
            ->assertCreated()->json('offer.id');
        $driver->driverSettings()->update(['vehicle_color' => null]);
        $this->actingAs($passenger)->postJson("/altoque/api/rides/{$ride->id}/offers/{$offer}/accept")->assertStatus(409);
        $this->assertNull($ride->fresh()->driver_id);
    }

    private function ride(User $passenger): RideRequest
    {
        return RideRequest::create([
            'passenger_id' => $passenger->id,
            'pickup_label' => 'Plaza', 'destination_label' => 'Aeropuerto',
            'pickup_latitude' => -13.517, 'pickup_longitude' => -71.978,
            'destination_latitude' => -13.535, 'destination_longitude' => -71.938,
            'distance_km' => 5.4, 'duration_minutes' => 18, 'fare_estimate' => 20,
            'status' => 'requested',
        ]);
    }
}
