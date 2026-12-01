<?php

namespace App\Console\Commands;

use App\Models\DriverDocument;
use App\Models\User;
use App\Models\UserMessage;
use Illuminate\Console\Command;

class NotifyMissingDriverDocuments extends Command
{
    public const SUBJECT = 'Documentos pendientes';

    protected $signature = 'altoque:notify-missing-documents';

    protected $description = 'Send an inbox notice to drivers who still need to upload their DNI or license';

    public function handle(): int
    {
        $sent = 0;

        User::query()
            ->where('role', 'driver')
            ->with('driverDocuments')
            ->chunkById(200, function ($drivers) use (&$sent): void {
                foreach ($drivers as $driver) {
                    $missing = $this->missingLabels($driver);

                    if ($missing === [] || $this->notifiedRecently($driver)) {
                        continue;
                    }

                    UserMessage::create([
                        'recipient_id' => $driver->id,
                        'sender_id' => null,
                        'sender_type' => 'system',
                        'subject' => self::SUBJECT,
                        'body' => $this->body($driver, $missing),
                    ]);

                    $sent++;
                }
            });

        $this->info("Notices sent: {$sent}.");

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function missingLabels(User $driver): array
    {
        return collect(DriverDocument::TYPES)
            ->reject(fn (string $type) => $driver->driverDocuments
                ->where('type', $type)
                ->whereIn('status', [DriverDocument::STATUS_PENDING, DriverDocument::STATUS_APPROVED])
                ->isNotEmpty())
            ->map(fn (string $type) => DriverDocument::LABELS[$type])
            ->values()
            ->all();
    }

    private function notifiedRecently(User $driver): bool
    {
        return UserMessage::query()
            ->where('recipient_id', $driver->id)
            ->where('subject', self::SUBJECT)
            ->where('created_at', '>=', now()->subDays(7))
            ->exists();
    }

    private function body(User $driver, array $missing): string
    {
        $body = 'Te falta subir: '.implode(' y ', $missing).'. Súbelo desde Ajustes';

        if ($driver->driver_documents_due_at) {
            $body .= ' antes del '.$driver->driver_documents_due_at->timezone('America/Lima')->format('d/m/Y');
        }

        return $body.'.';
    }
}
