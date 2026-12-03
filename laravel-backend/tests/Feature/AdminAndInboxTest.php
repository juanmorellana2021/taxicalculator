<?php

namespace Tests\Feature;

use App\Console\Commands\NotifyMissingDriverDocuments;
use App\Models\DriverDocument;
use App\Models\User;
use App\Models\UserMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAndInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_lists_messages_and_marks_them_read(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $message = UserMessage::create([
            'recipient_id' => $driver->id,
            'sender_type' => 'system',
            'subject' => 'Bienvenido',
            'body' => 'Sube tus documentos.',
        ]);

        $this->actingAs($driver)
            ->getJson('/altoque/api/messages')
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('messages.0.subject', 'Bienvenido')
            ->assertJsonPath('messages.0.from', 'Sistema AlToque');

        $this->actingAs($driver)
            ->postJson("/altoque/api/messages/{$message->id}/read")
            ->assertOk();

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_user_cannot_mark_another_users_message_as_read(): void
    {
        $owner = User::factory()->create(['role' => 'driver']);
        $other = User::factory()->create(['role' => 'driver']);
        $message = UserMessage::create([
            'recipient_id' => $owner->id,
            'sender_type' => 'system',
            'subject' => 'Privado',
            'body' => 'Solo para el dueño.',
        ]);

        $this->actingAs($other)
            ->postJson("/altoque/api/messages/{$message->id}/read")
            ->assertNotFound();

        $this->assertNull($message->fresh()->read_at);
    }

    public function test_driver_deadline_is_set_30_days_out_on_creation(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);

        $this->assertNotNull($driver->driver_documents_due_at);
        $this->assertTrue($driver->driver_documents_due_at->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_passenger_has_no_document_deadline(): void
    {
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->assertNull($passenger->driver_documents_due_at);
    }

    public function test_driver_can_upload_a_document_as_pending(): void
    {
        Storage::fake('local');
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->postJson('/altoque/api/driver/documents', [
                'type' => 'dni',
                'file' => $this->fakePng('dni.png'),
            ])
            ->assertOk()
            ->assertJsonPath('documents.dni.status', 'pending');

        $document = DriverDocument::where('user_id', $driver->id)->where('type', 'dni')->firstOrFail();
        $this->assertSame('pending', $document->status);
        Storage::disk('local')->assertExists($document->file_path);
    }

    public function test_reupload_replaces_previous_file_and_resets_status(): void
    {
        Storage::fake('local');
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)->postJson('/altoque/api/driver/documents', [
            'type' => 'license',
            'file' => $this->fakePng('first.png'),
        ])->assertOk();

        $first = DriverDocument::where('user_id', $driver->id)->where('type', 'license')->firstOrFail();
        $this->assertTrue($driver->hasSubmittedLicense());
        $first->update(['status' => 'rejected', 'rejection_reason' => 'Borroso']);
        $this->assertFalse($driver->hasSubmittedLicense());

        $this->actingAs($driver)->postJson('/altoque/api/driver/documents', [
            'type' => 'license',
            'file' => $this->fakePng('second.png'),
        ])->assertOk();

        $second = DriverDocument::where('user_id', $driver->id)->where('type', 'license')->firstOrFail();
        $this->assertTrue($driver->hasSubmittedLicense());
        $this->assertSame('pending', $second->status);
        $this->assertNull($second->rejection_reason);
        Storage::disk('local')->assertMissing($first->file_path);
        Storage::disk('local')->assertExists($second->file_path);
        $this->assertSame(1, DriverDocument::where('user_id', $driver->id)->count());
    }

    public function test_passenger_cannot_upload_documents(): void
    {
        Storage::fake('local');
        $passenger = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($passenger)
            ->postJson('/altoque/api/driver/documents', [
                'type' => 'dni',
                'file' => $this->fakePng('dni.png'),
            ])
            ->assertForbidden();
    }

    public function test_upload_rejects_unknown_type_and_non_allowed_file(): void
    {
        Storage::fake('local');
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($driver)
            ->postJson('/altoque/api/driver/documents', [
                'type' => 'passport',
                'file' => $this->fakePng('dni.png'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');

        $this->actingAs($driver)
            ->postJson('/altoque/api/driver/documents', [
                'type' => 'dni',
                'file' => UploadedFile::fake()->create('script.exe', 10),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }

    public function test_admin_dashboard_is_forbidden_for_regular_users(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'is_admin' => false]);

        $this->actingAs($driver)->get('/admin')->assertForbidden();
    }

    public function test_guest_is_redirected_away_from_admin(): void
    {
        $this->get('/admin')->assertRedirect();
    }

    public function test_admin_can_view_dashboard_and_user_pages(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Panel general');

        $this->actingAs($admin)
            ->get('/admin/users?role=driver&q=' . urlencode($driver->email))
            ->assertOk()
            ->assertSee($driver->email);

        $this->actingAs($admin)
            ->get('/admin/users/' . $driver->id)
            ->assertOk()
            ->assertSee('Documentos');
    }

    public function test_admin_approve_marks_document_and_notifies_driver(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);
        $document = DriverDocument::create([
            'user_id' => $driver->id,
            'type' => 'dni',
            'file_path' => 'driver-documents/x.jpg',
            'original_name' => 'dni.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post("/admin/documents/{$document->id}/approve")
            ->assertRedirect();

        $document->refresh();
        $this->assertSame('approved', $document->status);
        $this->assertSame($admin->id, $document->reviewed_by);
        $this->assertDatabaseHas('user_messages', [
            'recipient_id' => $driver->id,
            'sender_type' => 'system',
            'subject' => 'Documento aprobado',
        ]);
    }

    public function test_admin_reject_requires_reason_and_notifies_driver(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);
        $document = DriverDocument::create([
            'user_id' => $driver->id,
            'type' => 'license',
            'file_path' => 'driver-documents/y.jpg',
            'original_name' => 'license.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post("/admin/documents/{$document->id}/reject", [])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->post("/admin/documents/{$document->id}/reject", ['reason' => 'Foto borrosa'])
            ->assertRedirect();

        $this->assertSame('rejected', $document->fresh()->status);
        $this->assertDatabaseHas('user_messages', [
            'recipient_id' => $driver->id,
            'subject' => 'Documento rechazado',
        ]);
        $this->assertStringContainsString(
            'Foto borrosa',
            UserMessage::where('recipient_id', $driver->id)->firstOrFail()->body
        );
    }

    public function test_admin_can_send_message_to_user(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'passenger']);
        $driver = User::factory()->create(['role' => 'driver']);

        $this->actingAs($admin)
            ->post("/admin/users/{$driver->id}/messages", [
                'subject' => 'Hola',
                'body' => 'Revisa tu plazo.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_messages', [
            'recipient_id' => $driver->id,
            'sender_id' => $admin->id,
            'sender_type' => 'admin',
            'subject' => 'Hola',
        ]);
    }

    private function fakePng(string $name): UploadedFile
    {
        // Real 1x1 PNG bytes so the mimes rule passes without the GD extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_make_admin_command_grants_and_revokes_access(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->artisan('altoque:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('altoque:make-admin', ['email' => $user->email, '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_admin_login_page_is_admin_branded(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Acceso para administradores.')
            ->assertDontSee('Crear cuenta');
    }

    public function test_admin_password_login_goes_to_dashboard(): void
    {
        config()->set('services.verification_code_driver', 'resend');
        config()->set('services.resend.key', 'test-key');
        config()->set('services.resend.from', 'login@example.com');
        \Illuminate\Support\Facades\Http::fake(['https://api.resend.com/emails' => \Illuminate\Support\Facades\Http::response(['id' => 'test'], 200)]);
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'passenger', 'password' => 'Password123!ok']);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Password123!ok'])
            ->assertRedirect(route('auth.challenge'));
        $this->assertGuest();
        $code = null;
        \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $request) use (&$code): bool {
            preg_match('/\b(\d{6})\b/', $request->data()['text'], $matches);
            $code = $matches[1] ?? null;
            return $code !== null;
        });
        $this->post('/auth/code', ['code' => $code])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_admin_cannot_log_in_to_admin_portal(): void
    {
        $driver = User::factory()->create(['role' => 'driver', 'is_admin' => false, 'password' => 'Password123!ok']);

        $this->post('/admin/login', ['email' => $driver->email, 'password' => 'Password123!ok'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_missing_document_notice_is_sent_only_to_drivers_missing_files(): void
    {
        $missing = User::factory()->create(['role' => 'driver']);
        $complete = User::factory()->create(['role' => 'driver']);
        $passenger = User::factory()->create(['role' => 'passenger']);
        foreach (DriverDocument::TYPES as $type) {
            DriverDocument::create([
                'user_id' => $complete->id,
                'type' => $type,
                'file_path' => 'driver-documents/test.png',
                'original_name' => 'test.png',
                'status' => DriverDocument::STATUS_APPROVED,
            ]);
        }

        $this->artisan('altoque:notify-missing-documents')->assertSuccessful();

        $notice = UserMessage::query()->where('recipient_id', $missing->id)->firstOrFail();
        $this->assertSame(NotifyMissingDriverDocuments::SUBJECT, $notice->subject);
        $this->assertStringContainsString('DNI y licencia de conducir', $notice->body);
        $this->assertDatabaseMissing('user_messages', ['recipient_id' => $complete->id]);
        $this->assertDatabaseMissing('user_messages', ['recipient_id' => $passenger->id]);
    }

    public function test_missing_document_notice_is_not_repeated_within_seven_days(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);

        $this->artisan('altoque:notify-missing-documents')->assertSuccessful();
        $this->artisan('altoque:notify-missing-documents')->assertSuccessful();

        $this->assertSame(1, UserMessage::query()->where('recipient_id', $driver->id)->count());
    }

    public function test_missing_document_notice_includes_upload_action(): void
    {
        $driver = User::factory()->create(['role' => 'driver']);
        $this->artisan('altoque:notify-missing-documents')->assertSuccessful();
        UserMessage::create([
            'recipient_id' => $driver->id,
            'sender_type' => 'system',
            'subject' => 'Otro aviso',
            'body' => 'Mensaje general.',
        ]);

        $this->actingAs($driver)->getJson('/altoque/api/messages')
            ->assertOk()
            ->assertJsonPath('messages.0.action', null)
            ->assertJsonPath('messages.1.action', 'documents');
    }
}
