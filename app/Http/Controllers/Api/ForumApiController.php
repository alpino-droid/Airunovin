<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Forum;
use App\Models\ForumComment;
use App\Models\Club;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class ForumApiController extends Controller
{
    /**
     * Menampilkan daftar diskusi forum dengan filter kategori, pencarian, dan pengurutan
     */
    public function index(Request $request)
    {
        $category = strtolower(trim((string) $request->query('category', 'semua')));
        $search = trim((string) $request->query('q', ''));
        $sort = strtolower(trim((string) $request->query('sort', 'latest')));

        $query = Forum::with([
            'user:id,nama,username,profile_picture,status',
            'club:id,nama,logo',
            'comments' => function ($q) {
                $q->with('user:id,nama,username,profile_picture')->latest();
            }
        ])->withCount('comments');

        // Filter forum: Jika parameter club_id ada, tampilkan diskusi club tersebut.
        // Jika tidak ada, tampilkan diskusi publik umum (id_club IS NULL).
        $clubFilter = $request->query('club_id');
        if ($clubFilter) {
            $query->where('id_club', $clubFilter);
        } else {
            $query->whereNull('id_club');
        }

        // Filter Kategori
        if ($category !== 'semua' && $category !== '' && $category !== 'saved') {
            $query->where('category', $category);
        }

        // Pencarian Kata Kunci
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        // Pengurutan (Sorting)
        if ($sort === 'popular') {
            $query->orderBy('pinned', 'desc')->orderBy('likes', 'desc')->orderBy('created_at', 'desc');
        } elseif ($sort === 'unanswered') {
            $query->has('comments', '=', 0)->orderBy('pinned', 'desc')->orderBy('created_at', 'desc');
        } else {
            // Default: pinned selalu di atas, lalu terbaru
            $query->orderBy('pinned', 'desc')->orderBy('created_at', 'desc');
        }

        $perPage = (int) $request->query('per_page', 20);
        $posts = $query->paginate($perPage);

        $clientKey = $this->getClientIdentifier($request);
        $postsItems = collect($posts->items())->map(function ($p) use ($clientKey) {
            $p->is_liked = Cache::has("forum_like_{$p->id}_{$clientKey}");
            return $p;
        });

        // Statistik Cepat Forum (Cached 60 detik)
        $stats = Cache::remember('forum_quick_stats', 60, function () {
            return [
                'total_discussions' => Forum::count(),
                'total_comments' => ForumComment::count(),
                'total_members' => User::count(),
            ];
        });

        // Klub Aktif Rekomendasi (3 Klub teratas)
        $activeClubs = Cache::remember('forum_active_clubs', 120, function () {
            return Club::where('status', 'diterima')
                ->latest()
                ->take(3)
                ->get()
                ->map(function ($c) {
                    $words = explode(' ', trim($c->nama));
                    $initials = '';
                    foreach (array_slice($words, 0, 2) as $w) {
                        $initials .= strtoupper(substr($w, 0, 1));
                    }
                    return [
                        'id' => $c->id,
                        'name' => $c->nama,
                        'city' => $c->city ?? 'Indonesia',
                        'logo' => $c->logo_url,
                        'initials' => $initials ?: 'AC',
                    ];
                });
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar diskusi forum berhasil dimuat.',
            'data' => [
                'posts' => $postsItems,
                'pagination' => [
                    'current_page' => $posts->currentPage(),
                    'last_page' => $posts->lastPage(),
                    'per_page' => $posts->perPage(),
                    'total' => $posts->total(),
                ],
                'stats' => $stats,
                'active_clubs' => $activeClubs,
                'categories' => [
                    ['id' => 'semua', 'name' => 'Semua Diskusi', 'color' => '#8B1E1E'],
                    ['id' => 'unit', 'name' => 'Unit & Upgrade (AEG/GBB)', 'color' => '#F44336'],
                    ['id' => 'gear', 'name' => 'Tactical Gear & Armor', 'color' => '#2196F3'],
                    ['id' => 'event', 'name' => 'Skirmish & Event Milsim', 'color' => '#9C27B0'],
                    ['id' => 'qna', 'name' => 'Tanya Jawab Pemula', 'color' => '#FFC107'],
                    ['id' => 'lounge', 'name' => 'Coffee Lounge & Santai', 'color' => '#009688'],
                ],
            ]
        ]);
    }

    /**
     * Menampilkan detail satu topik diskusi beserta seluruh komentarnya
     */
    public function show($id)
    {
        $post = Forum::with([
            'user:id,nama,username,profile_picture,status',
            'club:id,nama,logo',
            'comments' => function ($q) {
                $q->with('user:id,nama,username,profile_picture')->oldest();
            }
        ])->withCount('comments')->find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Diskusi tidak ditemukan.',
            ], 404);
        }

        // Diskusi club dapat dilihat oleh semua pengguna
        return response()->json([
            'success' => true,
            'message' => 'Detail diskusi forum berhasil dimuat.',
            'data' => $post
        ]);
    }

    /**
     * Membuat diskusi baru di forum
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|in:semua,unit,gear,event,qna,lounge',
            'content' => 'required|string|min:5',
            'id_club' => 'nullable|exists:clubs,id',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        // Cegah duplikasi jika user melakukan double submit (klik cepat)
        $recentDuplicate = Forum::where('id_user', $user->id)
            ->where('id_club', $validated['id_club'] ?? null)
            ->where('title', $validated['title'])
            ->where('content', $validated['content'])
            ->where('created_at', '>=', now()->subSeconds(10))
            ->first();

        if ($recentDuplicate) {
            $recentDuplicate->load(['user:id,nama,username,profile_picture', 'club:id,nama,logo']);
            $recentDuplicate->comments_count = $recentDuplicate->comments()->count();
            $recentDuplicate->comments = [];
            return response()->json([
                'success' => true,
                'message' => 'Diskusi baru berhasil diterbitkan!',
                'data' => $recentDuplicate
            ], 200);
        }

        $imgPath = null;
        if ($request->hasFile('img')) {
            $imgPath = $request->file('img')->store('forum', 'public');
        }

        $post = Forum::create([
            'id_user' => $user->id,
            'id_club' => $validated['id_club'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'img' => $imgPath,
            'pinned' => false,
            'likes' => 0,
        ]);

        Cache::forget('forum_quick_stats');

        $post->load(['user:id,nama,username,profile_picture', 'club:id,nama,logo']);
        $post->comments_count = 0;
        $post->comments = [];

        return response()->json([
            'success' => true,
            'message' => 'Diskusi baru berhasil diterbitkan!',
            'data' => $post
        ], 201);
    }

    /**
     * Memperbarui diskusi forum
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $post = Forum::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Diskusi tidak ditemukan.',
            ], 404);
        }

        if ($post->id_user !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak untuk mengedit diskusi ini.',
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'category' => 'sometimes|required|string|in:semua,unit,gear,event,qna,lounge',
            'content' => 'sometimes|required|string|min:5',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'pinned' => 'nullable|boolean',
        ]);

        if ($request->hasFile('img')) {
            if ($post->img && Storage::disk('public')->exists($post->img)) {
                Storage::disk('public')->delete($post->img);
            }
            $post->img = $request->file('img')->store('forum', 'public');
        }

        if (isset($validated['title'])) $post->title = $validated['title'];
        if (isset($validated['category'])) $post->category = $validated['category'];
        if (isset($validated['content'])) $post->content = $validated['content'];
        if ($user->isAdmin() && isset($validated['pinned'])) $post->pinned = (bool) $validated['pinned'];

        $post->save();

        $post->load(['user:id,nama,username,profile_picture', 'club:id,nama,logo']);

        return response()->json([
            'success' => true,
            'message' => 'Diskusi berhasil diperbarui!',
            'data' => $post
        ]);
    }

    /**
     * Menghapus diskusi forum
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $post = Forum::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Diskusi tidak ditemukan.',
            ], 404);
        }

        if ($post->id_user !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak untuk menghapus diskusi ini.',
            ], 403);
        }

        if ($post->img && Storage::disk('public')->exists($post->img)) {
            Storage::disk('public')->delete($post->img);
        }

        $post->delete();

        Cache::forget('forum_quick_stats');

        return response()->json([
            'success' => true,
            'message' => 'Diskusi berhasil dihapus.',
        ]);
    }

    /**
     * Menambahkan komentar ke diskusi forum
     */
    public function storeComment(Request $request, $id)
    {
        $user = $request->user();
        $post = Forum::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Diskusi tidak ditemukan.',
            ], 404);
        }

        // Semua pengguna terdaftar dapat berkomentar di diskusi club

        $validated = $request->validate([
            'comment' => 'required|string|min:1',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Cegah duplikasi komentar jika diklik ganda secara cepat
        $recentComment = ForumComment::where('id_user', $user->id)
            ->where('id_forum', $post->id)
            ->where('comment', $validated['comment'])
            ->where('created_at', '>=', now()->subSeconds(8))
            ->first();

        if ($recentComment) {
            $recentComment->load('user:id,nama,username,profile_picture');
            return response()->json([
                'success' => true,
                'message' => 'Komentar berhasil dikirim!',
                'data' => $recentComment,
                'total_comments' => $post->comments()->count()
            ], 200);
        }

        $imgPath = null;
        if ($request->hasFile('img')) {
            $imgPath = $request->file('img')->store('forum_comments', 'public');
        }

        $comment = ForumComment::create([
            'id_forum' => $post->id,
            'id_user' => $user->id,
            'comment' => $validated['comment'],
            'img' => $imgPath,
        ]);

        Cache::forget('forum_quick_stats');

        $comment->load('user:id,nama,username,profile_picture');

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dikirim!',
            'data' => $comment,
            'total_comments' => $post->comments()->count()
        ], 201);
    }

    /**
     * Menghapus komentar diskusi
     */
    public function destroyComment(Request $request, $id, $commentId)
    {
        $user = $request->user();
        $comment = ForumComment::where('id_forum', $id)->where('id', $commentId)->first();

        if (!$comment) {
            return response()->json([
                'success' => false,
                'message' => 'Komentar tidak ditemukan.',
            ], 404);
        }

        if ($comment->id_user !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak menghapus komentar ini.',
            ], 403);
        }

        if ($comment->img && Storage::disk('public')->exists($comment->img)) {
            Storage::disk('public')->delete($comment->img);
        }

        $comment->delete();
        Cache::forget('forum_quick_stats');

        $remainingCount = ForumComment::where('id_forum', $id)->count();

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dihapus.',
            'total_comments' => $remainingCount
        ]);
    }

    /**
     * Mendapatkan identifier unik pengguna (User ID atau IP/Client Hash) untuk deduplikasi aksi
     */
    protected function getClientIdentifier(Request $request): string
    {
        $user = $request->user('sanctum');
        if ($user) {
            return 'user_' . $user->id;
        }

        $headerClientId = $request->header('X-Client-Id') ?: $request->input('client_id');
        if ($headerClientId) {
            return 'cid_' . substr(md5($headerClientId), 0, 16);
        }

        return 'ip_' . md5($request->ip() . '_' . ($request->header('User-Agent') ?? 'unknown'));
    }

    /**
     * Toggle like pada sebuah diskusi dengan idempotensi (mencegah klik ganda / lompatan like berlebih)
     */
    public function toggleLike(Request $request, $id)
    {
        $post = Forum::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Diskusi tidak ditemukan.',
            ], 404);
        }

        // Semua pengguna terdaftar dapat berkomentar di diskusi club

        $clientKey = $this->getClientIdentifier($request);
        $cacheKey = "forum_like_{$id}_{$clientKey}";
        $isCurrentlyLiked = Cache::has($cacheKey);

        // Tentukan status like yang diinginkan
        if ($request->has('liked')) {
            $wantLiked = $request->boolean('liked');
        } elseif ($request->input('action') === 'like') {
            $wantLiked = true;
        } elseif ($request->input('action') === 'unlike') {
            $wantLiked = false;
        } else {
            $wantLiked = !$isCurrentlyLiked;
        }

        // Hanya ubah jumlah like jika statusnya benar-benar berubah
        if ($wantLiked && !$isCurrentlyLiked) {
            $post->increment('likes');
            Cache::put($cacheKey, true, now()->addDays(90));
        } elseif (!$wantLiked && $isCurrentlyLiked) {
            if ($post->likes > 0) {
                $post->decrement('likes');
            }
            Cache::forget($cacheKey);
        }

        $freshLikes = (int) $post->fresh()->likes;
        $finalLiked = Cache::has($cacheKey);

        return response()->json([
            'success' => true,
            'message' => 'Status suka diperbarui.',
            'likes' => $freshLikes,
            'liked' => $finalLiked,
        ]);
    }
}
