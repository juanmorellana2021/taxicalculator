<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverDocumentPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_open_the_documents_page(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->get('/altoque/documentos')
            ->assertOk()
            ->assertSee('Mis documentos', false)
            ->assertSee('id="driverDocumentForm"', false)
            ->assertSee('altoque-assets/documents.js', false);
    }

    public function test_passenger_is_redirected_away_from_the_documents_page(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->get('/altoque/documentos')
            ->assertRedirect(route('altoque'));
    }

    public function test_guest_is_redirected_to_login_from_the_documents_page(): void
    {
        $this->get('/altoque/documentos')->assertRedirect();
    }

    public function test_driver_menu_links_to_the_documents_page_and_settings_no_longer_embed_it(): void
    {
        config()->set('altoque_driver.domain', 'driver.altoquetaxi.test');
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->get('http://driver.altoquetaxi.test/altoque')
            ->assertOk()
            ->assertSee('/altoque/documentos', false)
            ->assertDontSee('id="driverDocumentForm"', false);
    }
}
