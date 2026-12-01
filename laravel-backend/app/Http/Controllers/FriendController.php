<?php

namespace App\Http\Controllers;

use App\Models\FriendMessage;
use App\Models\Friendship;
use App\Models\RideRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendController extends Controller
{
    private const REQUEST_WINDOW_DAYS = 7;

    public function index(Request $request): JsonResponse
    {
        $me = $request->user()->id;
        $rows = Friendship::query()
            ->where(fn ($query) => $query->where('requester_id', $me)->orWhere('addressee_id', $me))
            ->with(['requester:id,name', 'addressee:id,name'])
            ->get();

        $card = fn (Friendship $row) => [
            'id' => $row->id,
            'user' => $this->publicUser($row->requester_id === $me ? $row->addressee : $row->requester),
        ];

        $related = $rows->mapWithKeys(fn (Friendship $row) => [$row->otherUserId($me) => $row]);
        $suggestions = $this->recentRidePartners($me)
            ->filter(function ($completedAt, $otherId) use ($related) {
                $row = $related->get($otherId);

                return !$row || ($row->status === 'declined' && $row->responded_at && $completedAt->gt($row->responded_at));
            })
            ->keys();

        $users = \App\Models\User::query()->whereIn('id', $suggestions)->get(['id', 'name']);

        return response()->json([
            'friends' => $rows->where('status', 'accepted')->map($card)->values(),
            'incoming' => $rows->where('status', 'pending')->where('addressee_id', $me)->map($card)->values(),
            'outgoing' => $rows->where('status', 'pending')->where('requester_id', $me)->map($card)->values(),
            'suggestions' => $users->map(fn ($user) => $this->publicUser($user))->values(),
        ]);
    }

    public function invite(Request $request): JsonResponse
    {
        return response()->json(['code' => self::inviteCodeFor($request->user()->id)]);
    }

    public function redeemInvite(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:80']]);
        $otherId = self::userIdFromInvite($data['code']);

        if ($otherId === null) {
            return response()->json(['success' => false, 'message' => 'Código no válido.'], 422);
        }

        return $this->connect($request->user()->id, $otherId, true);
    }

    public static function inviteCodeFor(int $userId): string
    {
        return $userId.'-'.self::inviteSignature($userId);
    }

    public static function userIdFromInvite(string $code): ?int
    {
        if (!preg_match('/^(\d+)-([a-f0-9]{16})$/', trim($code), $matches)) {
            return null;
        }

        return hash_equals(self::inviteSignature((int) $matches[1]), $matches[2]) ? (int) $matches[1] : null;
    }

    private static function inviteSignature(int $userId): string
    {
        return substr(hash_hmac('sha256', 'friend-invite:'.$userId, (string) config('app.key')), 0, 16);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer']]);

        return $this->connect($request->user()->id, (int) $data['user_id'], false);
    }

    // A scanned invite is consent in person, so it is accepted at once.
    private function connect(int $me, int $otherId, bool $accept): JsonResponse
    {
        $denied = response()->json(['success' => false, 'message' => 'No se puede enviar la solicitud.'], 403);

        if ($otherId === $me || !User::query()->whereKey($otherId)->exists()) {
            return $denied;
        }

        try {
            $result = DB::transaction(function () use ($me, $otherId, $accept) {
                $row = Friendship::query()->where('pair_key', Friendship::pairKey($me, $otherId))->lockForUpdate()->first();

                if (!$row) {
                    return Friendship::create([
                        'requester_id' => $me,
                        'addressee_id' => $otherId,
                        'pair_key' => Friendship::pairKey($me, $otherId),
                        'status' => $accept ? 'accepted' : 'pending',
                        'responded_at' => $accept ? now() : null,
                    ]);
                }
                if ($row->status === 'pending' && ($accept || $row->requester_id === $otherId)) {
                    $row->update(['status' => 'accepted', 'responded_at' => now()]);

                    return $row;
                }
                if ($row->status === 'declined' && $row->responded_at && $row->responded_at->lte(now()->subDays(self::REQUEST_WINDOW_DAYS))) {
                    $row->update([
                        'requester_id' => $me,
                        'addressee_id' => $otherId,
                        'status' => $accept ? 'accepted' : 'pending',
                        'responded_at' => $accept ? now() : null,
                    ]);

                    return $row;
                }

                return null;
            });
        } catch (UniqueConstraintViolationException) {
            return response()->json(['success' => false, 'message' => 'Ya existe una solicitud.'], 409);
        }

        if (!$result) {
            return $denied;
        }

        return response()->json(['success' => true, 'friendship_id' => $result->id, 'status' => $result->status], 201);
    }

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:60']]);
        $me = $request->user()->id;
        $blockedIds = Friendship::query()
            ->where('status', 'blocked')
            ->where(fn ($query) => $query->where('requester_id', $me)->orWhere('addressee_id', $me))
            ->get()
            ->map(fn (Friendship $row) => $row->otherUserId($me));
        $term = addcslashes(trim($data['q']), '%_\\');

        $users = User::query()
            ->where('id', '!=', $me)
            ->whereNotIn('id', $blockedIds)
            ->where('name', 'like', "%{$term}%")
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name']);

        return response()->json(['users' => $users->map(fn (User $user) => $this->publicUser($user))->values()]);
    }

    public function accept(Request $request, int $friendship): JsonResponse
    {
        return $this->respond($request, $friendship, 'accepted');
    }

    public function decline(Request $request, int $friendship): JsonResponse
    {
        return $this->respond($request, $friendship, 'declined');
    }

    public function block(Request $request, int $friendship): JsonResponse
    {
        $row = $this->participantFriendship($request, $friendship);
        $row->update(['status' => 'blocked', 'blocked_by_id' => $request->user()->id, 'responded_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, int $friendship): JsonResponse
    {
        $row = $this->participantFriendship($request, $friendship);
        abort_if($row->status === 'blocked' && $row->blocked_by_id !== $request->user()->id, 403);
        $row->delete();

        return response()->json(['success' => true]);
    }

    public function messages(Request $request, int $friendship): JsonResponse
    {
        $row = $this->acceptedFriendship($request, $friendship);
        $after = (int) $request->query('after', 0);
        $messages = $row->messages()->with('sender:id,name')
            ->where('id', '>', $after)
            ->latest('id')->limit(50)->get()->reverse()->values();

        return response()->json(['messages' => $messages->map(fn (FriendMessage $message) => $this->serializeMessage($message))]);
    }

    public function sendMessage(Request $request, int $friendship): JsonResponse
    {
        $row = $this->acceptedFriendship($request, $friendship);
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:1000']]);

        $message = $row->messages()->create(['sender_id' => $request->user()->id, 'body' => trim($data['body'])]);
        $message->setRelation('sender', $request->user());

        return response()->json(['success' => true, 'message' => $this->serializeMessage($message)], 201);
    }

    public function report(Request $request, int $message): JsonResponse
    {
        $me = $request->user()->id;
        $record = FriendMessage::query()
            ->whereKey($message)
            ->where('sender_id', '!=', $me)
            ->whereHas('friendship', fn ($query) => $query->where(fn ($inner) => $inner->where('requester_id', $me)->orWhere('addressee_id', $me)))
            ->firstOrFail();

        DB::table('friend_message_reports')->updateOrInsert(
            ['friend_message_id' => $record->id, 'reporter_id' => $me],
            ['created_at' => now(), 'updated_at' => now()]
        );

        return response()->json(['success' => true]);
    }

    private function respond(Request $request, int $friendship, string $status): JsonResponse
    {
        $row = Friendship::query()
            ->whereKey($friendship)
            ->where('addressee_id', $request->user()->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $row->update(['status' => $status, 'responded_at' => now()]);

        return response()->json(['success' => true]);
    }

    private function participantFriendship(Request $request, int $friendship): Friendship
    {
        $me = $request->user()->id;

        return Friendship::query()
            ->whereKey($friendship)
            ->where(fn ($query) => $query->where('requester_id', $me)->orWhere('addressee_id', $me))
            ->firstOrFail();
    }

    private function acceptedFriendship(Request $request, int $friendship): Friendship
    {
        $row = $this->participantFriendship($request, $friendship);
        abort_unless($row->status === 'accepted', 404);

        return $row;
    }

    /** Other users from rides completed in the request window, mapped to the latest completion time. */
    private function recentRidePartners(int $me)
    {
        return RideRequest::query()
            ->where('status', 'completed')
            ->where('completed_at', '>=', now()->subDays(self::REQUEST_WINDOW_DAYS))
            ->whereNotNull('driver_id')
            ->where(fn ($query) => $query->where('passenger_id', $me)->orWhere('driver_id', $me))
            ->get(['passenger_id', 'driver_id', 'completed_at'])
            ->groupBy(fn (RideRequest $ride) => $ride->passenger_id === $me ? $ride->driver_id : $ride->passenger_id)
            ->map(fn ($rides) => $rides->max('completed_at'));
    }

    private function publicUser($user): array
    {
        return ['id' => $user->id, 'name' => $user->name ?: 'Usuario'];
    }

    private function serializeMessage(FriendMessage $message): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender->name ?: 'Usuario',
            'created_at' => $message->created_at,
        ];
    }
}
