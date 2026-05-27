<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminLaravelController extends Controller
{
    private const SESSION_KEY = 'admin_laravel_user';

    public function page()
    {
        return view('admin_laravel', [
            'tables' => array_values($this->tableConfigs()),
        ]);
    }

    public function session(Request $request): JsonResponse
    {
        $user = $this->sessionUser($request);
        if (!$user) {
            return response()->json(['message' => 'Не авторизован.'], 401);
        }

        return response()->json(['user' => $user]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = DB::table('auth.users')
            ->select('id', 'email', 'encrypted_password')
            ->where('email', $credentials['email'])
            ->first();

        $passwordHash = is_string($user?->encrypted_password ?? null) ? $user->encrypted_password : '';

        if (!$user || $passwordHash === '' || !password_verify($credentials['password'], $passwordHash)) {
            return response()->json(['message' => 'Неверный email или пароль.'], 422);
        }

        $sessionUser = [
            'id' => $user->id,
            'email' => $user->email,
        ];

        $request->session()->put(self::SESSION_KEY, $sessionUser);
        $request->session()->regenerate();

        return response()->json(['user' => $sessionUser]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    public function index(Request $request, string $table): JsonResponse
    {
        if ($response = $this->requireSession($request)) {
            return $response;
        }

        $config = $this->resolveTableConfig($table);
        if (!$config) {
            return response()->json(['message' => 'Таблица не разрешена.'], 404);
        }

        $query = DB::table($config['name'])->limit(100);
        if (!empty($config['orderBy'])) {
            $query->orderBy($config['orderBy'], 'desc');
        }

        return response()->json([
            'rows' => $query->get()->map(fn ($row) => (array) $row)->all(),
        ]);
    }

    public function store(Request $request, string $table): JsonResponse
    {
        if ($response = $this->requireSession($request)) {
            return $response;
        }

        $config = $this->resolveTableConfig($table);
        if (!$config) {
            return response()->json(['message' => 'Таблица не разрешена.'], 404);
        }

        $payload = $request->input('payload');
        if (!is_array($payload)) {
            return response()->json(['message' => 'Ожидается объект payload.'], 422);
        }

        $payload = $this->normalizePayload($payload);

        if ($config['keys'] === ['id']) {
            $id = DB::table($config['name'])->insertGetId($payload, 'id');
            $row = DB::table($config['name'])->where('id', $id)->first();

            return response()->json(['row' => (array) $row]);
        }

        DB::table($config['name'])->insert($payload);
        $filter = $this->extractFilterFromPayload($config['keys'], $payload);
        $row = $this->queryByFilter($config['name'], $filter)->first();

        return response()->json(['row' => $row ? (array) $row : null]);
    }

    public function update(Request $request, string $table): JsonResponse
    {
        if ($response = $this->requireSession($request)) {
            return $response;
        }

        $config = $this->resolveTableConfig($table);
        if (!$config) {
            return response()->json(['message' => 'Таблица не разрешена.'], 404);
        }

        $payload = $request->input('payload');
        $filter = $request->input('filter');

        if (!is_array($payload) || !is_array($filter)) {
            return response()->json(['message' => 'Ожидаются payload и filter.'], 422);
        }

        $payload = $this->normalizePayload($payload);
        foreach ($config['keys'] as $key) {
            unset($payload[$key]);
        }

        if (!$filter) {
            return response()->json(['message' => 'Пустой фильтр обновления.'], 422);
        }

        $this->queryByFilter($config['name'], $filter)->update($payload);
        $row = $this->queryByFilter($config['name'], $filter)->first();

        return response()->json(['row' => $row ? (array) $row : null]);
    }

    public function destroy(Request $request, string $table): JsonResponse
    {
        if ($response = $this->requireSession($request)) {
            return $response;
        }

        $config = $this->resolveTableConfig($table);
        if (!$config) {
            return response()->json(['message' => 'Таблица не разрешена.'], 404);
        }

        $filter = $request->input('filter');
        if (!is_array($filter) || !$filter) {
            return response()->json(['message' => 'Пустой фильтр удаления.'], 422);
        }

        $deleted = $this->queryByFilter($config['name'], $filter)->delete();

        return response()->json(['deleted' => $deleted]);
    }

    private function sessionUser(Request $request): ?array
    {
        $user = $request->session()->get(self::SESSION_KEY);

        return is_array($user) ? $user : null;
    }

    private function requireSession(Request $request): ?JsonResponse
    {
        if ($this->sessionUser($request)) {
            return null;
        }

        return response()->json(['message' => 'Не авторизован.'], 401);
    }

    private function resolveTableConfig(string $table): ?array
    {
        return $this->tableConfigs()[$table] ?? null;
    }

    private function tableConfigs(): array
    {
        return [
            'profiles' => ['name' => 'profiles', 'label' => 'Profiles', 'keys' => ['id'], 'orderBy' => 'updated_at'],
            'posts' => ['name' => 'posts', 'label' => 'Posts', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'events' => ['name' => 'events', 'label' => 'Events', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'services' => ['name' => 'services', 'label' => 'Services', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'service_reviews' => ['name' => 'service_reviews', 'label' => 'Service Reviews', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'fuel_stations' => ['name' => 'fuel_stations', 'label' => 'Fuel Stations', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'fuel_station_reviews' => ['name' => 'fuel_station_reviews', 'label' => 'Fuel Station Reviews', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'notifications' => ['name' => 'notifications', 'label' => 'Notifications', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'comments' => ['name' => 'comments', 'label' => 'Comments', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'messages' => ['name' => 'messages', 'label' => 'Messages', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'chats' => ['name' => 'chats', 'label' => 'Chats', 'keys' => ['id'], 'orderBy' => 'created_at'],
            'chat_participants' => ['name' => 'chat_participants', 'label' => 'Chat Participants', 'keys' => ['chat_id', 'user_id'], 'orderBy' => 'joined_at'],
            'likes' => ['name' => 'likes', 'label' => 'Likes', 'keys' => ['post_id', 'user_id'], 'orderBy' => 'created_at'],
            'follows' => ['name' => 'follows', 'label' => 'Follows', 'keys' => ['follower_id', 'following_id'], 'orderBy' => 'created_at'],
            'event_registrations' => ['name' => 'event_registrations', 'label' => 'Event Registrations', 'keys' => ['event_id', 'user_id'], 'orderBy' => 'created_at'],
        ];
    }

    private function extractFilterFromPayload(array $keys, array $payload): array
    {
        $filter = [];

        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                throw new \RuntimeException("Не найден ключ {$key} в payload.");
            }

            $filter[$key] = $payload[$key];
        }

        return $filter;
    }

    private function queryByFilter(string $table, array $filter)
    {
        $query = DB::table($table);

        foreach ($filter as $key => $value) {
            $query->where($key, $value);
        }

        return $query;
    }

    private function normalizePayload(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        return $payload;
    }
}
