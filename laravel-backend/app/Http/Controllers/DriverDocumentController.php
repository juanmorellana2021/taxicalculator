<?php

namespace App\Http\Controllers;

use App\Models\DriverDocument;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DriverDocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', 403);

        return response()->json($this->payload($request->user()));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'driver', 403);

        $data = $request->validate([
            'type' => ['required', Rule::in(DriverDocument::TYPES)],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $file = $request->file('file');
        $previous = $user->driverDocuments()->where('type', $data['type'])->first();
        $path = $file->store('driver-documents/'.$user->id, 'local');

        $user->driverDocuments()->updateOrCreate(['type' => $data['type']], [
            'file_path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'status' => DriverDocument::STATUS_PENDING,
            'rejection_reason' => null,
            'reviewed_at' => null,
            'reviewed_by' => null,
        ]);

        if ($previous) {
            Storage::disk('local')->delete($previous->file_path);
        }

        return response()->json($this->payload($user->fresh()));
    }

    private function payload(User $user): array
    {
        $documents = $user->driverDocuments()->get()->keyBy('type');

        return [
            'due_at' => $user->driver_documents_due_at?->toIso8601String(),
            'documents' => collect(DriverDocument::TYPES)->mapWithKeys(function (string $type) use ($documents) {
                $document = $documents->get($type);

                return [$type => $document ? [
                    'label' => DriverDocument::LABELS[$type],
                    'status' => $document->status,
                    'original_name' => $document->original_name,
                    'rejection_reason' => $document->rejection_reason,
                ] : [
                    'label' => DriverDocument::LABELS[$type],
                    'status' => null,
                    'original_name' => null,
                    'rejection_reason' => null,
                ]];
            })->all(),
        ];
    }
}
