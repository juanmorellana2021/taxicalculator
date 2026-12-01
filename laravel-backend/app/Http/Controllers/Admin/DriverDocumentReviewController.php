<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverDocument;
use App\Models\UserMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class DriverDocumentReviewController extends Controller
{
    public function file(DriverDocument $document): Response
    {
        return Storage::disk('local')->response($document->file_path);
    }

    public function approve(Request $request, DriverDocument $document): RedirectResponse
    {
        $document->update([
            'status' => DriverDocument::STATUS_APPROVED,
            'rejection_reason' => null,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        $this->notify($document, 'Documento aprobado', 'Tu '.DriverDocument::LABELS[$document->type].' fue aprobado.');

        return back()->with('status', 'Documento aprobado.');
    }

    public function reject(Request $request, DriverDocument $document): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $document->update([
            'status' => DriverDocument::STATUS_REJECTED,
            'rejection_reason' => $data['reason'],
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        $this->notify(
            $document,
            'Documento rechazado',
            'Tu '.DriverDocument::LABELS[$document->type].' fue rechazado: '.$data['reason'].'. Vuelve a subirlo desde Ajustes.'
        );

        return back()->with('status', 'Documento rechazado.');
    }

    private function notify(DriverDocument $document, string $subject, string $body): void
    {
        UserMessage::create([
            'recipient_id' => $document->user_id,
            'sender_id' => null,
            'sender_type' => 'system',
            'subject' => $subject,
            'body' => $body,
        ]);
    }
}
