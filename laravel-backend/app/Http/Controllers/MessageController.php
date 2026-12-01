<?php

namespace App\Http\Controllers;

use App\Console\Commands\NotifyMissingDriverDocuments;
use App\Models\UserMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $messages = UserMessage::query()
            ->where('recipient_id', $userId)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (UserMessage $message) => [
                'id' => $message->id,
                'subject' => $message->subject,
                'body' => $message->body,
                'from' => $message->sender_type === 'admin' ? 'Administración AlToque' : 'Sistema AlToque',
                'read' => $message->read_at !== null,
                'created_at' => $message->created_at->toIso8601String(),
                'action' => $message->subject === NotifyMissingDriverDocuments::SUBJECT ? 'documents' : null,
            ])
            ->values();

        return response()->json([
            'unread' => UserMessage::query()->where('recipient_id', $userId)->whereNull('read_at')->count(),
            'messages' => $messages,
        ]);
    }

    public function markRead(Request $request, UserMessage $message): JsonResponse
    {
        abort_unless($message->recipient_id === $request->user()->id, 404);

        $message->forceFill(['read_at' => $message->read_at ?? now()])->save();

        return response()->json(['success' => true]);
    }
}
