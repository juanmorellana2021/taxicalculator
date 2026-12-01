<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', 'in:driver,passenger'],
        ]);

        $users = User::query()
            ->when($data['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($data['q'] ?? null, function ($query, $term) {
                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $data,
        ]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load(['driverSettings', 'driverDocuments.reviewer:id,name']),
            'tripsCount' => $user->trips()->count(),
            'ridesAsPassenger' => $user->passengerRideRequests()->count(),
            'ridesAsDriver' => $user->driverRideRequests()->count(),
            'messages' => UserMessage::query()
                ->where('recipient_id', $user->id)
                ->latest('id')
                ->limit(20)
                ->get(),
        ]);
    }

    public function sendMessage(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        UserMessage::create([
            'recipient_id' => $user->id,
            'sender_id' => $request->user()->id,
            'sender_type' => 'admin',
            'subject' => $data['subject'],
            'body' => $data['body'],
        ]);

        return back()->with('status', 'Mensaje enviado.');
    }
}
