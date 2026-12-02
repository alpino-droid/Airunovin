<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use App\Models\Club;
use App\Models\Forum;
use App\Models\ForumComment;
use App\Models\User;

class ForumController extends Controller
{
    public function index(Request $request)
    {
        $category = strtolower(trim((string) $request->query('page', 'semua')));
        $search = trim((string) $request->query('q', ''));
        $sort = strtolower(trim((string) $request->query('sort', 'random')));
        $perPage = 10;
        $feedPage = max(1, (int) $request->query('feed_page', 1));

        if (!in_array($category, ['semua', 'unit', 'gear', 'event', 'qna', 'lounge'], true)) {
            $category = 'semua';
        }

        if (!in_array($sort, ['random', 'latest', 'popular', 'unanswered'], true)) {
            $sort = 'random';
        }

        $seed = (int) $request->query('seed', 0);
        if ($seed <= 0) {
            $seed = random_int(1, 999999);
        }

        $baseQuery = Forum::query()->whereNull('id_club');

        if ($category !== 'semua') {
            $baseQuery->where('category', $category);
        }

        if ($search !== '') {
            $baseQuery->where('content', 'like', '%' . $search . '%');
        }

        $withRelations = [
            'user',
            'comments' => function ($comments) {
                $comments->with('user')->oldest();
            },
        ];

        if ($sort === 'random') {
            // Acak konsisten per seed agar lazy load halaman berikutnya tidak duplikat atau terlewat
            $allIds = (clone $baseQuery)->pluck('id')->all();
            usort($allIds, static function (int $a, int $b) use ($seed): int {
                return crc32($seed . ':' . $a) <=> crc32($seed . ':' . $b);
            });

            $total = count($allIds);
            $pageIds = array_slice($allIds, ($feedPage - 1) * $perPage, $perPage);

            $items = empty($pageIds)
                ? collect()
                : Forum::with($withRelations)
                    ->withCount('comments')
                    ->whereIn('id', $pageIds)
                    ->get()
                    ->sortBy(static fn (Forum $f) => array_search($f->id, $pageIds, true))
                    ->values();

            $forums = new LengthAwarePaginator(
                $items,
                $total,
                $perPage,
                $feedPage,
                [
                    'path' => $request->url(),
                    'pageName' => 'feed_page',
                    'query' => array_merge($request->except('feed_page'), ['seed' => $seed]),
                ]
            );
        } else {
            $query = (clone $baseQuery)->with($withRelations)->withCount('comments');

            if ($sort === 'popular') {
                $query->orderByDesc('pinned')->orderByDesc('likes')->latest();
            } elseif ($sort === 'unanswered') {
                $query->doesntHave('comments')->orderByDesc('pinned')->latest();
            } else {
                $query->orderByDesc('pinned')->latest();
            }

            $forums = $query->paginate($perPage, ['*'], 'feed_page', $feedPage)->withQueryString();
        }

        $likedForumIds = array_map('intval', $request->session()->get('forum_liked_ids', []));

        // Dukungan Lazy Load secara asinkronus via AJAX
        if ($request->ajax() || $request->wantsJson()) {
            $html = view('pages.partials.forumPosts', compact('forums', 'likedForumIds'))->render();

            return response()->json([
                'html' => $html,
                'hasMore' => $forums->hasMorePages(),
                'nextPageUrl' => $forums->nextPageUrl(),
                'currentPage' => $forums->currentPage(),
                'lastPage' => $forums->lastPage(),
                'total' => $forums->total(),
                'seed' => $seed,
            ]);
        }

        $stats = [
            'total_discussions' => Forum::whereNull('id_club')->count(),
            'total_comments' => ForumComment::whereHas('forum', function ($posts) {
                $posts->whereNull('id_club');
            })->count(),
            'total_members' => User::count(),
        ];
        $activeClubs = Club::withCount('members')
            ->where('status', 'diterima')
            ->latest()
            ->take(3)
            ->get();

        return view('pages.forum', compact(
            'forums',
            'stats',
            'activeClubs',
            'likedForumIds',
            'category',
            'search',
            'sort',
            'seed'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string|in:semua,unit,gear,event,qna,lounge',
            'content' => 'required|string|min:5',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $validated['id_club'] = null;
        $validated['img'] = $request->hasFile('img')
            ? $request->file('img')->store('forum', 'public')
            : null;

        $request->user()->forums()->create($validated);

        return redirect()->route('forum')->with('success', 'Diskusi berhasil diterbitkan.');
    }

    public function update(Request $request, Forum $forum)
    {
        abort_if($forum->id_club !== null, 404);
        abort_unless($this->canManagePost($request, $forum), 403);

        $validated = $request->validate([
            'category' => 'required|string|in:semua,unit,gear,event,qna,lounge',
            'content' => 'required|string|min:5',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if ($request->hasFile('img')) {
            if ($forum->img) {
                Storage::disk('public')->delete($forum->img);
            }
            $validated['img'] = $request->file('img')->store('forum', 'public');
        }

        $forum->update($validated);

        return back()->with('success', 'Diskusi berhasil diperbarui.');
    }

    public function destroy(Request $request, Forum $forum)
    {
        abort_if($forum->id_club !== null, 404);
        abort_unless($this->canManagePost($request, $forum), 403);

        if ($forum->img) {
            Storage::disk('public')->delete($forum->img);
        }

        $forum->delete();

        return back()->with('success', 'Diskusi berhasil dihapus.');
    }

    public function storeComment(Request $request, Forum $forum)
    {
        abort_if($forum->id_club !== null, 404);

        $validated = $request->validate([
            'comment' => 'required|string|min:1|max:5000',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $validated['img'] = $request->hasFile('img')
            ? $request->file('img')->store('forum_comments', 'public')
            : null;

        $forum->comments()->create(array_merge($validated, [
            'id_user' => $request->user()->id,
        ]));

        return back()->with('success', 'Komentar berhasil dikirim.');
    }

    public function destroyComment(Request $request, Forum $forum, ForumComment $comment)
    {
        abort_if($forum->id_club !== null, 404);
        abort_unless($comment->id_forum === $forum->id && (int) $comment->id_user === (int) $request->user()->id, 403);

        if ($comment->img) {
            Storage::disk('public')->delete($comment->img);
        }

        $comment->delete();

        return back()->with('success', 'Komentar berhasil dihapus.');
    }

    public function toggleLike(Request $request, Forum $forum)
    {
        abort_if($forum->id_club !== null, 404);

        $likedForumIds = array_map('intval', $request->session()->get('forum_liked_ids', []));

        $isLiked = in_array($forum->id, $likedForumIds, true);

        if ($isLiked) {
            if ($forum->likes > 0) {
                $forum->decrement('likes');
            }
            $likedForumIds = array_values(array_diff($likedForumIds, [$forum->id]));
        } else {
            $forum->increment('likes');
            $likedForumIds[] = $forum->id;
        }

        $request->session()->put('forum_liked_ids', $likedForumIds);

        if ($request->expectsJson()) {
            return response()->json([
                'liked' => !$isLiked,
                'likes' => (int) $forum->fresh()->likes,
            ]);
        }

        return back();
    }

    private function canManagePost(Request $request, Forum $forum): bool
    {
        return (int) $forum->id_user === (int) $request->user()->id;
    }
}
