<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PassengerModeUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_and_login_use_the_same_taxi_logo(): void
    {
        $response = $this->get('/altoque')->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'altoque-assets/altoque-taxi-logo.png'));
        $response->assertDontSee('class="brand-badge"', false);
    }

    public function test_topbar_auto_hide_assets_and_reveal_button_are_available(): void
    {
        $this->get('/altoque')
            ->assertOk()
            ->assertSee('altoque-assets/topbar-auto-hide.css', false)
            ->assertSee('altoque-assets/topbar-auto-hide.js', false)
            ->assertSee('id="showTopBarBtn"', false);
    }

    public function test_one_theme_switch_controls_the_interface_and_map(): void
    {
        $this->get('/altoque')
            ->assertOk()
            ->assertSee('id="uiNightToggle"', false)
            ->assertDontSee('id="mapDayToggle"', false)
            ->assertSee('Modo nocturno')
            ->assertSee('Cambia los colores de la interfaz y del mapa.')
            ->assertSee('altoque-assets/ui-theme.css', false)
            ->assertSee('altoque-assets/ui-theme.js', false);
    }

    public function test_passenger_menu_hides_settings_and_meter_button(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->get('/altoque')
            ->assertOk()
            ->assertDontSee('data-menu-panel="settings"', false)
            ->assertSee('data-menu-panel="ride"', false)
            ->assertDontSee('data-menu-panel="trips"', false)
            ->assertSee('id="routeButton"', false)
            ->assertSee('id="fareRequestRideBtn"', false)
            ->assertSee('id="passengerFareOfferInput"', false)
            ->assertDontSee('id="driverRequestSheet"', false)
            ->assertSee('fw-semibold d-none', false)
            ->assertSee('fare-mode-row--single', false);
    }

    public function test_guest_sees_passenger_layout_without_driver_controls(): void
    {
        $this->get('/altoque')
            ->assertOk()
            ->assertDontSee('data-menu-panel="settings"', false)
            ->assertSee('fare-mode-row--single', false)
            ->assertSee('id="meterModeBtn"', false)
            ->assertSee('d-none" type="button" aria-controls="taxiMeter"', false)
            ->assertSee('Ingresa para usar AlToque')
            ->assertSee('name="password"', false)
            ->assertSee('Crear cuenta')
            ->assertSee('código por correo');
    }

    public function test_friend_chat_has_a_conversation_header_and_accessible_composer(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->get('/altoque')
            ->assertOk()
            ->assertSee('id="friendChatAvatar"', false)
            ->assertSee('aria-label="Volver a conversaciones"', false)
            ->assertSee('aria-label="Mensajes de la conversación"', false)
            ->assertSee('aria-label="Enviar mensaje"', false)
            ->assertSee('id="friendChatStatus"', false);
    }

    public function test_driver_link_is_hidden_when_driver_host_is_not_configured(): void
    {
        config()->set('altoque_driver.domain', null);
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->get('/altoque')
            ->assertOk()
            ->assertDontSee('Entrar como conductor');
    }

    public function test_driver_menu_keeps_settings_and_meter_button(): void
    {
        config()->set('altoque_driver.domain', 'driver.altoquetaxi.test');
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->get('http://driver.altoquetaxi.test/altoque')
            ->assertOk()
            ->assertSee('data-menu-panel="settings"', false)
            ->assertSee('id="meterModeBtn"', false)
            ->assertSee('id="driverRequestSheet"', false)
            ->assertDontSee('id="passengerFareOfferInput"', false)
            ->assertDontSee('fw-semibold d-none', false);
    }
}
