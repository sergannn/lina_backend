<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileEventsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;

        $events = DB::table('events as e')
            ->leftJoin('profiles as p', 'p.id', '=', 'e.creator_id')
            ->select(
                'e.id',
                'e.creator_id',
                'e.title',
                'e.description',
                'e.event_date',
                'e.location',
                'e.max_participants',
                'e.created_at',
                'e.category',
                'e.latitude',
                'e.longitude',
                'p.username as creator_username',
                'p.avatar_url as creator_avatar_url'
            )
            ->orderBy('e.event_date')
            ->get()
            ->map(fn ($event) => $this->mapEvent((array) $event, $userId))
            ->all();

        return response()->json(['events' => $events]);
    }

    public function show(Request $request, int $eventId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;

        $event = DB::table('events as e')
            ->leftJoin('profiles as p', 'p.id', '=', 'e.creator_id')
            ->select(
                'e.id',
                'e.creator_id',
                'e.title',
                'e.description',
                'e.event_date',
                'e.location',
                'e.max_participants',
                'e.created_at',
                'e.category',
                'e.latitude',
                'e.longitude',
                'p.username as creator_username',
                'p.avatar_url as creator_avatar_url'
            )
            ->where('e.id', $eventId)
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found.'], 404);
        }

        return response()->json([
            'event' => $this->mapEvent((array) $event, $userId),
        ]);
    }

    public function register(Request $request, int $eventId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $existing = DB::table('event_registrations')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            DB::table('event_registrations')
                ->where('id', $existing->id)
                ->update(['status' => 'registered']);
        } else {
            DB::table('event_registrations')->insert([
                'event_id' => $eventId,
                'user_id' => $userId,
                'status' => 'registered',
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'registered' => true,
            'participants_count' => $this->participantsCount($eventId),
        ]);
    }

    public function unregister(Request $request, int $eventId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        DB::table('event_registrations')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->delete();

        return response()->json([
            'registered' => false,
            'participants_count' => $this->participantsCount($eventId),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $data = $this->validateEvent($request);
        $eventId = DB::table('events')->insertGetId([
            'creator_id' => $userId,
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'event_date' => $data['event_date'],
            'location' => $data['location'] ?? '',
            'max_participants' => $data['max_participants'] ?? null,
            'created_at' => now(),
            'category' => $data['category'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ], 'id');

        return $this->show($request, (int) $eventId);
    }

    public function update(Request $request, int $eventId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $event = DB::table('events')->where('id', $eventId)->first();
        if (!$event) {
            return response()->json(['message' => 'Event not found.'], 404);
        }
        if ($event->creator_id !== $userId) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $this->validateEvent($request);
        DB::table('events')
            ->where('id', $eventId)
            ->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'event_date' => $data['event_date'],
                'location' => $data['location'] ?? '',
                'max_participants' => $data['max_participants'] ?? null,
                'category' => $data['category'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);

        return $this->show($request, $eventId);
    }

    public function destroy(Request $request, int $eventId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $event = DB::table('events')->where('id', $eventId)->first();
        if (!$event) {
            return response()->json(['message' => 'Event not found.'], 404);
        }
        if ($event->creator_id !== $userId) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        DB::table('event_registrations')->where('event_id', $eventId)->delete();
        DB::table('events')->where('id', $eventId)->delete();

        return response()->json(['ok' => true]);
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'event_date' => ['required', 'date'],
            'location' => ['nullable', 'string'],
            'max_participants' => ['nullable', 'integer'],
            'category' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);
    }

    private function participantsCount(int $eventId): int
    {
        return DB::table('event_registrations')
            ->where('event_id', $eventId)
            ->where('status', 'registered')
            ->count();
    }

    private function mapEvent(array $event, ?string $currentUserId): array
    {
        $eventId = (int) $event['id'];
        $participantsCount = $this->participantsCount($eventId);
        $isRegistered = false;

        if ($currentUserId) {
            $isRegistered = DB::table('event_registrations')
                ->where('event_id', $eventId)
                ->where('user_id', $currentUserId)
                ->where('status', 'registered')
                ->exists();
        }

        return [
            'id' => $eventId,
            'creator_id' => $event['creator_id'],
            'title' => $event['title'],
            'description' => $event['description'],
            'event_date' => $event['event_date'],
            'location' => $event['location'],
            'max_participants' => $event['max_participants'],
            'created_at' => $event['created_at'],
            'category' => $event['category'],
            'latitude' => $event['latitude'],
            'longitude' => $event['longitude'],
            'creator_username' => $event['creator_username'],
            'creator_avatar_url' => $this->normalizeMediaUrl($event['creator_avatar_url']),
            'participants_count' => $participantsCount,
            'is_registered' => $isRegistered,
        ];
    }

    private function normalizeMediaUrl(?string $url): ?string
    {
        if (!$url) {
            return $url;
        }

        return str_replace('https://lina.panfilius.ru', '', $url);
    }
}
