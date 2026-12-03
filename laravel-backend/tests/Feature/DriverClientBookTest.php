<?php

namespace Tests\Feature;

use App\Models\DriverClient;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverClientBookTest extends TestCase
{
    use RefreshDatabase;

    private function completedRide(User $driver, User $passenger): RideRequest
    {
        return RideRequest::create([
            'pickup_label' => 'Plaza de Armas', 'destination_label' => 'Aeropuerto', 'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786, 'destination_latitude' => -13.5357, 'destination_longitude' => -71.9388,
            'distance_km' => '5.40', 'duration_minutes' => 18, 'fare_estimate' => '48.72', 'fare_version' => 1,
            'driver_id' => $driver->id, 'passenger_id' => $passenger->id, 'status' => 'completed', 'completed_at' => now(),
        ]);
    }

    public function test_driver_invites_a_past_passenger_and_nothing_is_added_until_they_accept(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $passenger = User::factory()->create(['role' => 'passenger', 'name' => 'Rosa Pasajera']);
        $ride = $this->completedRide($driver, $passenger);

        $this->actingAs($driver)->get('/altoque/libro')->assertOk()->assertSee('Rosa Pasajera');
        $this->post('/altoque/libro', ['ride_request_id' => $ride->id])->assertSessionHas('status');
        $this->post('/altoque/libro', ['ride_request_id' => $ride->id]);
        $this->assertDatabaseCount('driver_clients', 1);
        $link = DriverClient::firstOrFail();
        $this->assertSame('pending', $link->status);
        $this->get('/altoque/libro')->assertSee('Esperando respuesta');

        $this->actingAs($passenger)->get('/altoque')->assertSee('solicitud(es) de conductores');
        $this->get('/altoque/mis-conductores')->assertOk()->assertSee($driver->name);
        $this->post("/altoque/mis-conductores/{$link->id}/accept")->assertRedirect();
        $this->assertSame('active', $link->fresh()->status);

        $this->actingAs($driver)->get('/altoque/libro')->assertSee('Clientes (1)');
        $this->patch("/altoque/libro/{$link->id}", ['note' => 'Aeropuerto'])->assertRedirect();
        $this->assertSame('Aeropuerto', $link->fresh()->note);

        $this->actingAs($passenger)->post("/altoque/mis-conductores/{$link->id}/leave")->assertRedirect();
        $this->assertSame('removed', $link->fresh()->status);
    }

    public function test_owner_sends_a_client_ride_to_the_network_and_earns_a_commission(): void
    {
        $owner = User::factory()->create(['role' => 'driver']);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $link = DriverClient::create(['driver_id' => $owner->id, 'passenger_id' => $passenger->id, 'status' => 'active']);
        \App\Models\FareRecommendation::query()->firstOrCreate(['id' => 1]);

        $payload = ['pickup_label' => 'A', 'destination_label' => 'B', 'pickup_latitude' => -13.5167, 'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5357, 'destination_longitude' => -71.9388];
        $this->actingAs($owner)->post("/altoque/libro/{$link->id}/viaje", $payload)->assertSessionHas('status');
        $ride = RideRequest::firstOrFail();
        $this->assertSame($owner->id, $ride->referrer_id);
        $this->assertSame($passenger->id, $ride->passenger_id);
        $this->assertSame('requested', $ride->status);

        $this->post("/altoque/libro/{$link->id}/viaje", $payload)->assertSessionHasErrors('ride');
        $this->assertDatabaseCount('ride_requests', 1);

        $this->post("/altoque/api/rides/{$ride->id}/accept")->assertForbidden();

        $other = User::factory()->create(['role' => 'driver']);
        $ride->update(['driver_id' => $other->id, 'status' => 'in_progress', 'fare_estimate' => 100]);
        $this->actingAs($other)->post("/altoque/api/rides/{$ride->id}/complete")->assertOk();
        $ride->refresh();
        $this->assertSame('10.00', $ride->referral_commission_amount);
        $this->assertEquals(100 - (float) $ride->commission_amount - 10, (float) $ride->driver_net_amount);
    }

    public function test_only_other_roles_and_inactive_links_cannot_send_rides(): void
    {
        $owner = User::factory()->create(['role' => 'driver']);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $link = DriverClient::create(['driver_id' => $owner->id, 'passenger_id' => $passenger->id]);
        $payload = ['pickup_label' => 'A', 'destination_label' => 'B', 'pickup_latitude' => 1, 'pickup_longitude' => 1,
            'destination_latitude' => 1.1, 'destination_longitude' => 1.1];

        $this->actingAs($owner)->post("/altoque/libro/{$link->id}/viaje", $payload)->assertSessionHasErrors('ride');
        $this->actingAs($passenger)->post("/altoque/libro/{$link->id}/viaje", $payload)->assertNotFound();
        $this->assertDatabaseCount('ride_requests', 0);
    }

    public function test_driver_transfers_one_client_and_the_whole_book_to_another_driver(): void
    {
        $a = User::factory()->create(['role' => 'driver']);
        $b = User::factory()->create(['role' => 'driver']);
        $p1 = User::factory()->create(['role' => 'passenger']);
        $p2 = User::factory()->create(['role' => 'passenger']);
        $l1 = DriverClient::create(['driver_id' => $a->id, 'passenger_id' => $p1->id, 'status' => 'active']);
        $l2 = DriverClient::create(['driver_id' => $a->id, 'passenger_id' => $p2->id, 'status' => 'active']);

        $this->actingAs($a)->post('/altoque/libro/transferir', ['email' => 'nobody@example.com'])->assertSessionHasErrors('email');
        $this->post('/altoque/libro/transferir', ['email' => $b->email, 'client_id' => $l1->id, 'price' => 50])->assertSessionHas('status');
        $this->post('/altoque/libro/transferir', ['email' => $b->email])->assertSessionHas('status');
        $this->assertDatabaseCount('client_transfers', 2);

        $t1 = \App\Models\ClientTransfer::where('driver_client_id', $l1->id)->firstOrFail();
        $t2 = \App\Models\ClientTransfer::where('driver_client_id', $l2->id)->firstOrFail();
        $this->post("/altoque/libro/transferencias/{$t1->id}/accept")->assertNotFound();

        $this->actingAs($b)->get('/altoque/libro')->assertSee('te ofrece');
        $this->post("/altoque/libro/transferencias/{$t1->id}/accept")->assertRedirect();
        $this->post("/altoque/libro/transferencias/{$t2->id}/decline")->assertRedirect();
        $this->assertSame($b->id, $l1->fresh()->driver_id);
        $this->assertSame($a->id, $l2->fresh()->driver_id);
        $this->assertSame('declined', $t2->fresh()->status);
    }

    public function test_guests_can_still_open_the_home_page(): void
    {
        $this->get('/altoque')->assertOk();
    }

    public function test_only_completed_rides_with_this_driver_can_be_added(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $other = User::factory()->create(['role' => 'driver']);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $ride = $this->completedRide($other, $passenger);

        $this->actingAs($driver)->post('/altoque/libro', ['ride_request_id' => $ride->id])->assertSessionHasErrors('ride_request_id');
        $this->assertDatabaseCount('driver_clients', 0);
    }

    public function test_other_users_cannot_touch_a_link_and_roles_are_enforced(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $stranger = User::factory()->create(['role' => 'passenger']);
        $link = DriverClient::create(['driver_id' => $driver->id, 'passenger_id' => $passenger->id]);

        $this->actingAs($stranger)->post("/altoque/mis-conductores/{$link->id}/accept")->assertNotFound();
        $this->get('/altoque/libro')->assertForbidden();
        $this->actingAs($driver)->get('/altoque/mis-conductores')->assertForbidden();
        $this->delete("/altoque/libro/{$link->id}")->assertRedirect();
        $this->assertSame('removed', $link->fresh()->status);
        $this->actingAs($passenger)->post("/altoque/mis-conductores/{$link->id}/accept")->assertRedirect();
        $this->assertSame('removed', $link->fresh()->status);
    }
}
