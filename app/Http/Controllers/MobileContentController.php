<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileContentController extends Controller
{
    public function feed(Request $request): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        $scope = (string) $request->query('scope', 'all');

        $query = DB::table('posts as p')
            ->leftJoin('profiles as pr', 'pr.id', '=', 'p.user_id')
            ->select(
                'p.id',
                'p.user_id',
                'p.content',
                'p.photo_url',
                'p.created_at',
                'p.updated_at',
                'pr.username',
                'pr.avatar_url'
            )
            ->orderByDesc('p.created_at')
            ->limit(50);

        if ($userId && $scope === 'following') {
            $query->whereIn('p.user_id', function ($subquery) use ($userId): void {
                $subquery->from('follows')
                    ->select('following_id')
                    ->where('follower_id', $userId);
            });
        } elseif ($userId && $scope === 'friends') {
            $query->whereIn('p.user_id', function ($subquery) use ($userId): void {
                $subquery->from('follows as f1')
                    ->join('follows as f2', function ($join) use ($userId): void {
                        $join->on('f1.following_id', '=', 'f2.follower_id')
                            ->on('f1.follower_id', '=', 'f2.following_id');
                    })
                    ->select('f1.following_id')
                    ->where('f1.follower_id', $userId)
                    ->where('f2.following_id', $userId);
            });
        }

        $posts = $query->get()->map(function ($post) use ($userId) {
            return $this->mapPostRow((array) $post, $userId);
        })->all();

        return response()->json(['posts' => $posts]);
    }

    public function showPost(Request $request, int $postId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;

        $post = DB::table('posts as p')
            ->leftJoin('profiles as pr', 'pr.id', '=', 'p.user_id')
            ->select(
                'p.id',
                'p.user_id',
                'p.content',
                'p.photo_url',
                'p.created_at',
                'p.updated_at',
                'pr.username',
                'pr.avatar_url'
            )
            ->where('p.id', $postId)
            ->first();

        if (!$post) {
            return response()->json(['message' => 'Post not found.'], 404);
        }

        $comments = DB::table('comments as c')
            ->leftJoin('profiles as pr', 'pr.id', '=', 'c.user_id')
            ->select(
                'c.id',
                'c.user_id',
                'c.post_id',
                'c.content',
                'c.created_at',
                'c.updated_at',
                'pr.username',
                'pr.avatar_url'
            )
            ->where('c.post_id', $postId)
            ->orderBy('c.created_at')
            ->get()
            ->map(function ($comment) {
                $row = (array) $comment;
                $row['avatar_url'] = $this->normalizeMediaUrl($row['avatar_url'] ?? null);
                return $row;
            })
            ->all();

        return response()->json([
            'post' => $this->mapPostRow((array) $post, $userId),
            'comments' => $comments,
        ]);
    }

    public function toggleLike(Request $request, int $postId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $existing = DB::table('likes')
            ->where('post_id', $postId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            DB::table('likes')
                ->where('id', $existing->id)
                ->delete();
            $liked = false;
        } else {
            DB::table('likes')->insert([
                'post_id' => $postId,
                'user_id' => $userId,
                'created_at' => now(),
            ]);
            $liked = true;
        }

        return response()->json([
            'liked' => $liked,
            'likes_count' => DB::table('likes')->where('post_id', $postId)->count(),
        ]);
    }

    public function addComment(Request $request, int $postId): JsonResponse
    {
        $user = $request->attributes->get('mobile_user');
        $userId = is_array($user) ? ($user['id'] ?? null) : null;
        if (!$userId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $payload = $request->validate([
            'content' => ['required', 'string'],
        ]);

        $commentId = DB::table('comments')->insertGetId([
            'post_id' => $postId,
            'user_id' => $userId,
            'content' => trim($payload['content']),
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id');

        $comment = DB::table('comments as c')
            ->leftJoin('profiles as pr', 'pr.id', '=', 'c.user_id')
            ->select(
                'c.id',
                'c.user_id',
                'c.post_id',
                'c.content',
                'c.created_at',
                'c.updated_at',
                'pr.username',
                'pr.avatar_url'
            )
            ->where('c.id', $commentId)
            ->first();

        return response()->json([
            'comment' => $comment ? [
                ...(array) $comment,
                'avatar_url' => $this->normalizeMediaUrl($comment->avatar_url ?? null),
            ] : null,
            'comments_count' => DB::table('comments')->where('post_id', $postId)->count(),
        ], 201);
    }

    private function mapPostRow(array $post, ?string $currentUserId): array
    {
        $postId = (int) $post['id'];
        $likesCount = DB::table('likes')->where('post_id', $postId)->count();
        $commentsCount = DB::table('comments')->where('post_id', $postId)->count();
        $isLiked = false;

        if ($currentUserId) {
            $isLiked = DB::table('likes')
                ->where('post_id', $postId)
                ->where('user_id', $currentUserId)
                ->exists();
        }

        return [
            'id' => $postId,
            'user_id' => $post['user_id'],
            'content' => $post['content'],
            'photo_url' => $this->normalizeMediaUrl($post['photo_url']),
            'created_at' => $post['created_at'],
            'updated_at' => $post['updated_at'],
            'username' => $post['username'],
            'avatar_url' => $this->normalizeMediaUrl($post['avatar_url']),
            'likes_count' => $likesCount,
            'comments_count' => $commentsCount,
            'is_liked' => $isLiked,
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
