<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_home_redirects_to_altoque(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('altoque'));
    }

    public function test_verified_dashboard_redirects_to_altoque(): void
    {
        $user = \App\Models\User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('altoque'));
    }
}
