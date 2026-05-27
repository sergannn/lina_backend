<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileMapController extends Controller
{
    public function updateLocation(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $payload = $request->validate([
            'city' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
        ]);

        DB::table('profiles')
            ->where('id', $userId)
            ->update([
                'city' => trim($payload['city']),
                'latitude' => $payload['latitude'],
                'longitude' => $payload['longitude'],
                'updated_at' => now(),
            ]);

        return response()->json([
            'city' => trim($payload['city']),
            'latitude' => (float) $payload['latitude'],
            'longitude' => (float) $payload['longitude'],
        ]);
    }

    public function services(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        $type = trim((string) $request->query('type', ''));

        $query = DB::table('services')->select(
            'id',
            'name',
            'type',
            'description',
            'address',
            'latitude',
            'longitude',
            'rating',
            'created_at',
            'updated_at'
        );

        if ($type !== '') {
            $query->where('type', $type);
        }

        $services = $query
            ->orderBy('name')
            ->get()
            ->map(fn ($service) => $this->mapService((array) $service, $userId))
            ->all();

        return response()->json(['services' => $services]);
    }

    public function rateService(Request $request, int $serviceId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $payload = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $service = DB::table('services')->where('id', $serviceId)->first();
        if (!$service) {
            return response()->json(['message' => 'Service not found.'], 404);
        }

        $existing = DB::table('service_reviews')
            ->where('service_id', $serviceId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            DB::table('service_reviews')
                ->where('id', $existing->id)
                ->update(['rating' => (int) $payload['rating']]);
        } else {
            DB::table('service_reviews')->insert([
                'service_id' => $serviceId,
                'user_id' => $userId,
                'rating' => (int) $payload['rating'],
                'comment' => '',
                'created_at' => now(),
            ]);
        }

        $this->refreshAverageRating('service_reviews', 'service_id', 'services', $serviceId);

        $updated = DB::table('services')
            ->select('id', 'name', 'type', 'description', 'address', 'latitude', 'longitude', 'rating', 'created_at', 'updated_at')
            ->where('id', $serviceId)
            ->first();

        return response()->json([
            'service' => $updated ? $this->mapService((array) $updated, $userId) : null,
        ]);
    }

    public function fuelStations(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;

        $stations = DB::table('fuel_stations')
            ->select('id', 'name', 'address', 'latitude', 'longitude', 'rating', 'created_at', 'updated_at')
            ->orderBy('name')
            ->get()
            ->map(fn ($station) => $this->mapFuelStation((array) $station, $userId))
            ->all();

        return response()->json(['fuel_stations' => $stations]);
    }

    public function rateFuelStation(Request $request, int $stationId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $payload = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $station = DB::table('fuel_stations')->where('id', $stationId)->first();
        if (!$station) {
            return response()->json(['message' => 'Fuel station not found.'], 404);
        }

        $existing = DB::table('fuel_station_reviews')
            ->where('fuel_station_id', $stationId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            DB::table('fuel_station_reviews')
                ->where('id', $existing->id)
                ->update(['rating' => (int) $payload['rating']]);
        } else {
            DB::table('fuel_station_reviews')->insert([
                'fuel_station_id' => $stationId,
                'user_id' => $userId,
                'rating' => (int) $payload['rating'],
                'comment' => '',
                'created_at' => now(),
            ]);
        }

        $this->refreshAverageRating('fuel_station_reviews', 'fuel_station_id', 'fuel_stations', $stationId);

        $updated = DB::table('fuel_stations')
            ->select('id', 'name', 'address', 'latitude', 'longitude', 'rating', 'created_at', 'updated_at')
            ->where('id', $stationId)
            ->first();

        return response()->json([
            'fuel_station' => $updated ? $this->mapFuelStation((array) $updated, $userId) : null,
        ]);
    }

    private function mapService(array $service, ?string $currentUserId): array
    {
        return [
            'id' => (int) $service['id'],
            'name' => $service['name'],
            'type' => $service['type'],
            'description' => $service['description'] ?? '',
            'address' => $service['address'] ?? '',
            'latitude' => (float) $service['latitude'],
            'longitude' => (float) $service['longitude'],
            'rating' => (float) ($service['rating'] ?? 0),
            'created_at' => $service['created_at'],
            'updated_at' => $service['updated_at'],
            'user_rating' => $currentUserId ? $this->lookupUserRating('service_reviews', 'service_id', (int) $service['id'], $currentUserId) : null,
        ];
    }

    private function mapFuelStation(array $station, ?string $currentUserId): array
    {
        return [
            'id' => (int) $station['id'],
            'name' => $station['name'],
            'address' => $station['address'] ?? '',
            'latitude' => (float) $station['latitude'],
            'longitude' => (float) $station['longitude'],
            'rating' => (float) ($station['rating'] ?? 0),
            'created_at' => $station['created_at'],
            'updated_at' => $station['updated_at'],
            'user_rating' => $currentUserId ? $this->lookupUserRating('fuel_station_reviews', 'fuel_station_id', (int) $station['id'], $currentUserId) : null,
        ];
    }

    private function lookupUserRating(string $table, string $foreignKey, int $entityId, string $userId): ?int
    {
        $rating = DB::table($table)
            ->where($foreignKey, $entityId)
            ->where('user_id', $userId)
            ->value('rating');

        return $rating === null ? null : (int) $rating;
    }

    private function refreshAverageRating(string $reviewsTable, string $foreignKey, string $targetTable, int $entityId): void
    {
        $average = DB::table($reviewsTable)
            ->where($foreignKey, $entityId)
            ->avg('rating');

        DB::table($targetTable)
            ->where('id', $entityId)
            ->update([
                'rating' => $average !== null ? round((float) $average, 2) : 0,
                'updated_at' => now(),
            ]);
    }
}
