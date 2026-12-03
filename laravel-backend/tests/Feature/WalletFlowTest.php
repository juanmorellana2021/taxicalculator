<?php

namespace Tests\Feature;

use App\Models\CircuitXpEntry;
use App\Models\DriverPayoutAccount;
use App\Models\FareRecommendation;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WalletFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['altoque_wallet.free_commission_driver_limit' => 0]);
        $recommendation = FareRecommendation::current();
        $rates = $recommendation->rates;
        $rates['baseFare'] = 27.5;
        $rates['perKmRate'] = 0;
        $rates['nightMultiplier'] = 1;
        $recommendation->update(['rates' => $rates]);
    }

    private function ridePayload(): array
    {
        return [
            'pickup_label' => 'Plaza de Armas',
            'destination_label' => 'Aeropuerto',
            'pickup_latitude' => -13.5167,
            'pickup_longitude' => -71.9786,
            'destination_latitude' => -13.5357,
            'destination_longitude' => -71.9388,
            'distance_km' => 5.4,
            'duration_minutes' => 18,
            'fare_estimate' => 27.5,
            'fare_version' => 1,
        ];
    }

    private function onlineDriver(): User
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $driver->driverSettings()->create($this->vehicleData() + [
            'is_available' => true,
            'current_latitude' => -13.517,
            'current_longitude' => -71.978,
            'location_updated_at' => now(),
        ]);
        $this->submitLicense($driver);

        return $driver;
    }

    private function completeRide(User $passenger, User $driver): int
    {
        $rideId = $this->actingAs($passenger)->postJson('/altoque/api/rides', $this->ridePayload())
            ->assertCreated()
            ->json('ride.id');

        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/accept")->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/start")->assertOk();
        $this->actingAs($driver)->postJson("/altoque/api/rides/{$rideId}/complete")->assertOk();

        return $rideId;
    }

    private function payoutPayload(array $overrides = []): array
    {
        return $overrides + [
            'holder_name' => 'Juan Orellana',
            'bank_name' => 'BCP',
            'account_number' => '19112345678',
            'cci' => '00219100123456789012',
            'yape_phone' => '987654321',
            'plin_phone' => null,
        ];
    }

    public function test_completed_ride_splits_commission_and_awards_xp_to_both_sides(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $rideId = $this->completeRide($passenger, $driver);

        $ride = RideRequest::query()->findOrFail($rideId);
        $this->assertEqualsWithDelta(2.20, (float) $ride->commission_amount, 0.001);
        $this->assertEqualsWithDelta(25.30, (float) $ride->driver_net_amount, 0.001);

        $this->assertSame(
            CircuitXpEntry::RIDE_COMPLETION_XP,
            (int) CircuitXpEntry::query()->where('user_id', $passenger->id)->sum('xp')
        );
        $this->assertSame(
            CircuitXpEntry::DRIVER_RIDE_COMPLETION_XP,
            (int) CircuitXpEntry::query()->where('user_id', $driver->id)->sum('xp')
        );
    }

    public function test_driver_wallet_shows_xp_and_earnings_after_a_ride(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $this->completeRide($passenger, $driver);

        $driverWallet = $this->actingAs($driver)->getJson('/altoque/api/wallet')
            ->assertOk()
            ->assertJsonPath('is_driver', true)
            ->json();

        $this->assertSame(1, $driverWallet['xp']);
        $this->assertSame(1, $driverWallet['earnings']['rides']);
        $this->assertEqualsWithDelta(27.5, $driverWallet['earnings']['gross'], 0.001);
        $this->assertEqualsWithDelta(2.2, $driverWallet['earnings']['commission'], 0.001);
        $this->assertEqualsWithDelta(25.3, $driverWallet['earnings']['net'], 0.001);

        $passengerWallet = $this->actingAs($passenger)->getJson('/altoque/api/wallet')
            ->assertOk()
            ->assertJsonPath('is_driver', false)
            ->assertJsonPath('rides_as_passenger', 1)
            ->json();

        $this->assertSame(10, $passengerWallet['xp']);
        $this->assertNull($passengerWallet['earnings']);
        $this->assertNull($passengerWallet['payout_account']);
    }

    public function test_driver_payout_details_are_encrypted_at_rest_and_masked_in_responses(): void
    {
        $driver = $this->onlineDriver();

        $this->actingAs($driver)->putJson('/altoque/api/wallet/payout-account', $this->payoutPayload())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payout_account.account_number', '*******5678')
            ->assertJsonPath('payout_account.yape_phone', '*****4321')
            ->assertJsonMissing(['19112345678']);

        $raw = (string) DB::table('driver_payout_accounts')->where('user_id', $driver->id)->value('account_number');
        $this->assertNotSame('19112345678', $raw);
        $this->assertStringNotContainsString('19112345678', $raw);
        $this->assertSame('19112345678', DriverPayoutAccount::query()->where('user_id', $driver->id)->firstOrFail()->account_number);
    }

    public function test_blank_payout_fields_keep_the_saved_values(): void
    {
        $driver = $this->onlineDriver();
        $this->actingAs($driver)->putJson('/altoque/api/wallet/payout-account', $this->payoutPayload())->assertOk();

        $this->actingAs($driver)->putJson('/altoque/api/wallet/payout-account', [
            'holder_name' => 'Juan Orellana',
            'yape_phone' => '912345678',
            'account_number' => null,
            'cci' => null,
            'plin_phone' => null,
        ])
            ->assertOk()
            ->assertJsonPath('payout_account.account_number', '*******5678')
            ->assertJsonPath('payout_account.yape_phone', '*****5678');
    }

    public function test_payout_details_need_at_least_one_payment_method(): void
    {
        $driver = $this->onlineDriver();

        $this->actingAs($driver)->putJson('/altoque/api/wallet/payout-account', [
            'holder_name' => 'Juan Orellana',
            'account_number' => null,
            'cci' => null,
            'yape_phone' => null,
            'plin_phone' => null,
        ])->assertUnprocessable();

        $this->assertDatabaseCount('driver_payout_accounts', 0);
    }

    public function test_passengers_cannot_save_payout_details(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)->putJson('/altoque/api/wallet/payout-account', $this->payoutPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('driver_payout_accounts', 0);
    }

    public function test_first_drivers_pay_no_commission_for_their_first_30_days(): void
    {
        config(['altoque_wallet.free_commission_driver_limit' => 100]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();

        $rideId = $this->completeRide($passenger, $driver);

        $ride = RideRequest::query()->findOrFail($rideId);
        $this->assertEqualsWithDelta(0.0, (float) $ride->commission_amount, 0.001);
        $this->assertEqualsWithDelta(27.5, (float) $ride->driver_net_amount, 0.001);

        $wallet = $this->actingAs($driver)->getJson('/altoque/api/wallet')->assertOk()->json();
        $this->assertNotNull($wallet['commission_free_until']);
    }

    public function test_drivers_outside_the_first_limit_pay_commission(): void
    {
        config(['altoque_wallet.free_commission_driver_limit' => 1]);
        $this->onlineDriver();
        $passenger = User::factory()->create(['role' => 'passenger']);
        $laterDriver = $this->onlineDriver();

        $rideId = $this->completeRide($passenger, $laterDriver);

        $ride = RideRequest::query()->findOrFail($rideId);
        $this->assertEqualsWithDelta(2.2, (float) $ride->commission_amount, 0.001);
        $this->assertNull($this->actingAs($laterDriver)->getJson('/altoque/api/wallet')->json('commission_free_until'));
    }

    public function test_free_commission_ends_after_30_days(): void
    {
        config(['altoque_wallet.free_commission_driver_limit' => 100]);
        $passenger = User::factory()->create(['role' => 'passenger']);
        $driver = $this->onlineDriver();
        $driver->forceFill(['created_at' => now()->subDays(31)])->save();

        $rideId = $this->completeRide($passenger, $driver);

        $ride = RideRequest::query()->findOrFail($rideId);
        $this->assertEqualsWithDelta(2.2, (float) $ride->commission_amount, 0.001);
        $this->assertNull($this->actingAs($driver)->getJson('/altoque/api/wallet')->json('commission_free_until'));
    }

    public function test_user_can_save_and_remove_their_solana_wallet_address(): void
    {
        $address = 'EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v';
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)->putJson('/altoque/api/wallet/address', ['wallet_address' => $address])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('wallet_address', $address);

        $this->assertSame($address, $passenger->fresh()->wallet_address);
        $this->actingAs($passenger)->getJson('/altoque/api/wallet')->assertJsonPath('wallet_address', $address);

        $this->actingAs($passenger)->deleteJson('/altoque/api/wallet/address')
            ->assertOk()
            ->assertJsonPath('wallet_address', null);

        $this->assertNull($passenger->fresh()->wallet_address);
    }

    public function test_invalid_solana_wallet_addresses_are_rejected(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        foreach ([
            'not-a-wallet',
            str_repeat('z', 44),
            'EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1O',
            '0xde0B295669a9FD93d5F28D9Ec85E40f4cb697BAe',
        ] as $invalid) {
            $this->actingAs($passenger)->putJson('/altoque/api/wallet/address', ['wallet_address' => $invalid])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('wallet_address');
        }

        $this->assertNull($passenger->fresh()->wallet_address);
    }

    public function test_guests_cannot_save_a_wallet_address(): void
    {
        $this->putJson('/altoque/api/wallet/address', ['wallet_address' => 'EPjFWdd5AufqSSqeM2qN1xzybapC8G4wEGGkZwyTDt1v'])
            ->assertUnauthorized();
    }
}
