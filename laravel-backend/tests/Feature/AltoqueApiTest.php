<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AltoqueApiTest extends TestCase
{
    private const LAT = -13.53195;
    private const LON = -71.96746;

    public function test_short_query_returns_empty_suggestions_without_calling_providers(): void
    {
        Http::fake();

        $this->getJson('/altoque/api/destination-suggestions?q=ab')
            ->assertOk()
            ->assertExactJson(['success' => true, 'suggestions' => []]);

        Http::assertNothingSent();
    }

    public function test_suggestions_use_geoapify_when_configured(): void
    {
        config(['services.geoapify.key' => 'test-geoapify-key']);

        Http::fake([
            'api.geoapify.com/*' => Http::response([
                'results' => [
                    [
                        'name' => 'Plaza de Armas',
                        'formatted' => 'Plaza de Armas, Cusco, Perú',
                        'lat' => -13.5319,
                        'lon' => -71.9675,
                    ],
                ],
            ]),
            'photon.komoot.io/*' => Http::response(['features' => []]),
        ]);

        $response = $this->getJson('/altoque/api/destination-suggestions?q=plaza%20armas&lat='.self::LAT.'&lon='.self::LON)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('provider', 'geoapify')
            ->assertJsonPath('suggestions.0.title', 'Plaza de Armas');

        $this->assertNotEmpty($response->json('suggestions.0.lat'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'photon.komoot.io'));
    }

    public function test_suggestions_fall_back_to_photon_when_geoapify_fails(): void
    {
        config(['services.geoapify.key' => 'test-geoapify-key']);

        Http::fake([
            'api.geoapify.com/*' => Http::response([], 500),
            'photon.komoot.io/*' => Http::response([
                'features' => [
                    [
                        'geometry' => ['coordinates' => [-71.9680, -13.5322]],
                        'properties' => ['name' => 'Mercado San Pedro', 'district' => 'Cusco', 'city' => 'Cusco'],
                    ],
                ],
            ]),
        ]);

        $this->getJson('/altoque/api/destination-suggestions?q=san%20pedro&lat='.self::LAT.'&lon='.self::LON)
            ->assertOk()
            ->assertJsonPath('provider', 'photon')
            ->assertJsonPath('suggestions.0.title', 'Mercado San Pedro');
    }

    public function test_transcription_is_unavailable_without_xai_key(): void
    {
        config(['services.xai.key' => null]);

        $this->postJson('/altoque/api/transcribe-destination', [
            'audio' => UploadedFile::fake()->createWithContent('audio.wav', $this->wavBytes()),
        ])->assertStatus(503)->assertJsonPath('success', false);
    }

    public function test_transcription_rejects_non_audio_files(): void
    {
        config(['services.xai.key' => 'test-xai-key']);
        Http::fake();

        $this->postJson('/altoque/api/transcribe-destination', [
            'audio' => UploadedFile::fake()->createWithContent('notes.txt', 'hola mundo'),
        ])->assertStatus(415)->assertJsonPath('success', false);

        Http::assertNothingSent();
    }

    public function test_transcription_returns_text_from_xai(): void
    {
        config(['services.xai.key' => 'test-xai-key']);

        Http::fake([
            'api.x.ai/*' => Http::response(['text' => 'Av. Sol 123']),
        ]);

        $this->postJson('/altoque/api/transcribe-destination', [
            'audio' => UploadedFile::fake()->createWithContent('audio.wav', $this->wavBytes()),
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('text', 'Av. Sol 123');
    }

    public function test_transcription_reports_provider_failure(): void
    {
        config(['services.xai.key' => 'test-xai-key']);

        Http::fake([
            'api.x.ai/*' => Http::response([], 500),
        ]);

        $this->postJson('/altoque/api/transcribe-destination', [
            'audio' => UploadedFile::fake()->createWithContent('audio.wav', $this->wavBytes()),
        ])->assertStatus(502)->assertJsonPath('success', false);
    }

    private function wavBytes(): string
    {
        return 'RIFF'.pack('V', 36).'WAVEfmt '.pack('V', 16).str_repeat("\0", 16);
    }
}
