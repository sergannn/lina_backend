<?php

use App\Http\Controllers\AdminLaravelController;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin', function () {
    return view('admin', [
        'supabaseUrl' => Config::get('services.supabase.url'),
        'supabaseAnonKey' => Config::get('services.supabase.anon_key'),
        'tables' => [
            ['name' => 'profiles', 'label' => 'Profiles', 'keys' => ['id'], 'orderBy' => 'updated_at'],
            ['name' => 'posts', 'label' => 'Posts', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'events', 'label' => 'Events', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'services', 'label' => 'Services', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'service_reviews', 'label' => 'Service Reviews', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'fuel_stations', 'label' => 'Fuel Stations', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'fuel_station_reviews', 'label' => 'Fuel Station Reviews', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'notifications', 'label' => 'Notifications', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'comments', 'label' => 'Comments', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'messages', 'label' => 'Messages', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'chats', 'label' => 'Chats', 'keys' => ['id'], 'orderBy' => 'created_at'],
            ['name' => 'chat_participants', 'label' => 'Chat Participants', 'keys' => ['chat_id', 'user_id'], 'orderBy' => 'joined_at'],
            ['name' => 'likes', 'label' => 'Likes', 'keys' => ['post_id', 'user_id'], 'orderBy' => 'created_at'],
            ['name' => 'follows', 'label' => 'Follows', 'keys' => ['follower_id', 'following_id'], 'orderBy' => 'created_at'],
            ['name' => 'event_registrations', 'label' => 'Event Registrations', 'keys' => ['event_id', 'user_id'], 'orderBy' => 'created_at'],
        ],
    ]);
});

Route::get('/admin_laravel', [AdminLaravelController::class, 'page']);
Route::prefix('/admin_laravel/api')->group(function () {
    Route::get('/session', [AdminLaravelController::class, 'session']);
    Route::post('/login', [AdminLaravelController::class, 'login']);
    Route::post('/logout', [AdminLaravelController::class, 'logout']);
    Route::get('/tables/{table}', [AdminLaravelController::class, 'index']);
    Route::post('/tables/{table}', [AdminLaravelController::class, 'store']);
    Route::put('/tables/{table}', [AdminLaravelController::class, 'update']);
    Route::delete('/tables/{table}', [AdminLaravelController::class, 'destroy']);
});
