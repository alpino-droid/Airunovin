<?php

namespace App\Http\Controllers;

use App\Models\Provinsi;
use App\Models\Kota;
use App\Models\Club;
use App\Models\User;
use App\Models\Forum;
use App\Models\ForumComment;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class ClubController extends Controller
{
    public function home(Request $request)
    {
        $provinsi = Provinsi::orderBy('provinsi')->get();
        $query = Club::query()->where('status', 'diterima');

        if ($request->filled('province')) {
            $query->where('id_provinsi', $request->integer('province'));
        }
        if ($request->filled('city')) {
            $cityVal = $request->string('city');
            if (is_numeric((string) $cityVal)) {
                $query->where('id_kota', (int) $cityVal);
            } else {
                $query->whereHas('kota', fn($kq) => $kq->where('kota', $cityVal));
            }
        }

        if ($request->filled('search') || $request->filled('q')) {
            $search = trim((string) ($request->input('search') ?? $request->input('q')));
            $terms = array_filter(explode(' ', $search), fn($t) => strlen($t) >= 2);

            $query->where(function ($q) use ($search, $terms) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%")
                  ->orWhere('induk_organisasi', 'like', "%{$search}%")
                  ->orWhereHas('kota', fn($kq) => $kq->where('kota', 'like', "%{$search}%"));

                foreach ($terms as $term) {
                    $q->orWhere('nama', 'like', "%{$term}%")
                      ->orWhere('deskripsi', 'like', "%{$term}%")
                      ->orWhereHas('kota', fn($kq) => $kq->where('kota', 'like', "%{$term}%"));
                }
            });
        }

        $clubs = $query->with(['provinsi', 'kota', 'user'])->latest()->get();
        $allKota = Kota::orderBy('kota')->get();
        $cities = Kota::whereHas('clubs', fn($cq) => $cq->where('status', 'diterima'))->orderBy('kota')->pluck('kota');

        return view('pages.club', compact('clubs', 'provinsi', 'cities', 'allKota'));
    }

    public function isiClub(club $club)
    {
        if ($club->status !== 'diterima') {
            if (!Auth::check() || (Auth::id() !== $club->id_user && !Auth::user()->isAdmin())) {
                abort(404, 'Club belum disetujui atau tidak tersedia.');
            }
        }

        $clubs = Club::where('status', 'diterima')
            ->whereKeyNot($club->getKey())
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        $club->load('user');
        $provinsi = Provinsi::find($club->id_provinsi);

        return view('pages.isiClub', compact('club', 'clubs', 'provinsi'));
    }

    public function club()
    {
        return $this->home(request());
    }

    public function detail($id)
    {
        $club = Club::with('user')->findOrFail($id);
        if ($club->status !== 'diterima') {
            if (!Auth::check() || (Auth::id() !== $club->id_user && !Auth::user()->isAdmin())) {
                abort(404, 'Club belum disetujui atau tidak tersedia.');
            }
        }
        $provinsi = Provinsi::find($club->id_provinsi);

        return view('pages.isiClub', compact('club', 'provinsi'));
    }

    public function DC()
    {
        return view('pages.dashboardClub');
    }

    public function clubCreate()
    {
        $user = Auth::user();
        $provinsi = Provinsi::with('kota')->orderBy('provinsi')->get();
        $allKota = Kota::orderBy('kota')->get();

        // 1. Jika user adalah pemilik klub:
        if ($user->isClubOwner()) {
            $club = Club::with(['members', 'pendingMembers', 'forums'])->find($user->id_club) 
                    ?? Club::where('id_user', $user->id)->first();
            $members = $club ? $club->members()->orderByRaw("CASE WHEN role_club = 'pemilik' THEN 1 ELSE 2 END")->get() : collect();
            $pendingMembers = $club ? $club->pendingMembers()->latest()->get() : collect();
            $forumsCount = $club ? $club->forums()->count() : 0;
            return view('pages.dashboardClub', compact('club', 'provinsi', 'allKota', 'members', 'pendingMembers', 'forumsCount'));
        }

        // 2. Jika user adalah member klub resmi:
        if ($user->isClubMember()) {
            $club = Club::with(['user', 'members'])->find($user->id_club);
            $members = $club ? $club->members()->orderByRaw("CASE WHEN role_club = 'pemilik' THEN 1 ELSE 2 END")->get() : collect();
            $forumsCount = $club ? $club->forums()->count() : 0;
            return view('pages.dashboardClub', compact('club', 'provinsi', 'allKota', 'members', 'forumsCount'));
        }

        // 3. Jika user sedang mengajukan pendaftaran (menunggu verifikasi pemilik):
        if ($user->isPendingClubMember()) {
            $club = Club::with(['user', 'provinsi', 'kota'])->find($user->id_club);
            return view('pages.dashboardClub', compact('club', 'provinsi', 'allKota'));
        }

        // 4. Jika belum punya kolom id_club tapi punya club di database:
        $ownedClub = Club::where('id_user', $user->id)->first();
        if ($ownedClub) {
            $user->update(['id_club' => $ownedClub->id, 'role_club' => 'pemilik']);
            $club = $ownedClub;
            $members = $club->members()->orderByRaw("CASE WHEN role_club = 'pemilik' THEN 1 ELSE 2 END")->get();
            $pendingMembers = $club->pendingMembers()->latest()->get();
            $forumsCount = $club->forums()->count();
            return view('pages.dashboardClub', compact('club', 'provinsi', 'allKota', 'members', 'pendingMembers', 'forumsCount'));
        }

        // 5. Belum punya klub sama sekali
        $club = null;
        $availableClubs = Club::where('status', 'diterima')->withCount('members')->latest()->take(6)->get();
        return view('pages.dashboardClub', compact('club', 'provinsi', 'allKota', 'availableClubs'));
    }

    public function clubStore(Request $request)
    {
        $user = Auth::user();
        if ($user->id_club) {
            return redirect()->route('dashboardClub')->with('error', 'Anda sudah terdaftar di sebuah klub.');
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'induk_organisasi' => 'required|string|max:255',
            'id_provinsi' => 'required|integer|exists:provinsi,id',
            'id_kota' => 'nullable|integer',
            'city' => 'nullable|string|max:255',
            'gform_link' => 'nullable|url|max:500',
            'deskripsi' => 'required|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $idKota = $request->input('id_kota');
        $cityInput = $request->input('city');
        if ($idKota) {
            $k = Kota::find($idKota);
            if ($k) {
                $validated['id_kota'] = $k->id;
            }
        } elseif ($cityInput) {
            if (is_numeric($cityInput)) {
                $k = Kota::find((int) $cityInput);
                if ($k) {
                    $validated['id_kota'] = $k->id;
                }
            } else {
                $k = Kota::where('kota', trim($cityInput))->first();
                if (!$k && $request->id_provinsi) {
                    $k = Kota::create(['id_provinsi' => $request->id_provinsi, 'kota' => trim($cityInput)]);
                }
                if ($k) $validated['id_kota'] = $k->id;
            }
        }
        unset($validated['city']);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('club_logos', 'public');
        }

        $validated['id_user'] = $user->id;
        $validated['status'] = 'panding';
        $club = Club::create($validated);

        // Tandai pembuat sebagai pemilik
        $user->update([
            'id_club' => $club->id,
            'role_club' => 'pemilik',
        ]);

        return redirect()->route('dashboardClub')->with('success', 'Club berhasil didaftarkan dan Anda menjadi pemilik!');
    }

    public function clubShow($id)
    {
        $club = Club::with(['user', 'members', 'pendingMembers'])->findOrFail($id);
        $this->ensureOwner($club);
        $provinsi = Provinsi::with('kota')->orderBy('provinsi')->get();
        $allKota = Kota::orderBy('kota')->get();
        $members = $club->members()->orderByRaw("CASE WHEN role_club = 'pemilik' THEN 1 ELSE 2 END")->get();
        $pendingMembers = $club->pendingMembers()->latest()->get();
        $forumsCount = $club->forums()->count();
        return view('pages.dashboardClub', compact('club', 'provinsi', 'allKota', 'members', 'pendingMembers', 'forumsCount'));
    }

    public function clubEdit($id)
    {
        $club = Club::findOrFail($id);
        $this->ensureOwner($club);
        $provinsi = Provinsi::with('kota')->orderBy('provinsi')->get();
        $allKota = Kota::orderBy('kota')->get();
        return view('pages.dashboardClub', compact('club', 'provinsi', 'allKota'));
    }

    public function clubUpdate(Request $request, $id)
    {
        $club = Club::findOrFail($id);
        $this->ensureOwner($club);
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'induk_organisasi' => 'required|string|max:255',
            'id_provinsi' => 'required|integer|exists:provinsi,id',
            'id_kota' => 'nullable|integer',
            'city' => 'nullable|string|max:255',
            'gform_link' => 'nullable|url|max:500',
            'deskripsi' => 'required|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $idKota = $request->input('id_kota');
        $cityInput = $request->input('city');
        if ($idKota) {
            $k = Kota::find($idKota);
            if ($k) {
                $validated['id_kota'] = $k->id;
            }
        } elseif ($cityInput) {
            if (is_numeric($cityInput)) {
                $k = Kota::find((int) $cityInput);
                if ($k) {
                    $validated['id_kota'] = $k->id;
                }
            } else {
                $k = Kota::where('kota', trim($cityInput))->first();
                if (!$k && $request->id_provinsi) {
                    $k = Kota::create(['id_provinsi' => $request->id_provinsi, 'kota' => trim($cityInput)]);
                }
                if ($k) $validated['id_kota'] = $k->id;
            }
        }
        unset($validated['city']);
        if ($request->hasFile('logo')) {
            if ($club->logo && Storage::disk('public')->exists($club->logo)) {
                Storage::disk('public')->delete($club->logo);
            }
            $validated['logo'] = $request->file('logo')->store('club_logos', 'public');
        }
        $club->fill($validated);
        $club->save();
        return redirect()->route('dashboardClub')->with('success', 'Club berhasil diupdate!');
    }

    public function clubDestroy($id)
    {
        $club = Club::findOrFail($id);
        $this->ensureOwner($club);
        if ($club->logo && Storage::disk('public')->exists($club->logo)) {
            Storage::disk('public')->delete($club->logo);
        }

        // Hapus asosiasi seluruh member klub ini
        User::where('id_club', $club->id)->update([
            'id_club' => null,
            'role_club' => null,
        ]);

        $club->delete();
        return redirect()->route('dashboardClub')->with('success', 'Club berhasil dihapus!');
    }

    /**
     * Mengajukan pendaftaran ke sebuah klub (status pending hingga diverifikasi pemilik klub)
     */
    public function joinClub(Request $request, Club $club)
    {
        $user = Auth::user();

        if ($user->id_club) {
            if ($user->id_club === $club->id) {
                if ($user->role_club === 'pending') {
                    return redirect()->back()->with('info', 'Pengajuan pendaftaran Anda di ' . $club->nama . ' sedang menunggu verifikasi oleh pemilik club.');
                }
                return redirect()->back()->with('info', 'Anda sudah menjadi ' . ($user->role_club === 'pemilik' ? 'pemilik' : 'member') . ' di klub ini.');
            }
            return redirect()->back()->with('error', 'Anda sudah terdaftar di klub ' . ($user->club?->nama ?? 'lain') . '. Silakan keluar dari klub tersebut terlebih dahulu.');
        }

        $user->update([
            'id_club' => $club->id,
            'role_club' => 'pending',
        ]);

        try {
            if ($club->id_user && $club->id_user !== $user->id) {
                Notification::create([
                    'id_user' => $club->id_user,
                    'title' => 'Permintaan Anggota Baru',
                    'message' => ($user->nama ?: $user->username) . ' telah mengajukan pendaftaran anggota ke ' . $club->nama . '. Silakan periksa formulir pendaftaran dan verifikasi di Dashboard Club.',
                    'type' => 'Club',
                    'category' => 'all',
                    'link' => route('dashboardClub'),
                    'icon' => 'bi-person-plus-fill',
                ]);
            }
        } catch (\Throwable $e) {}

        return redirect()->back()->with('success', 'Pengajuan bergabung dengan ' . $club->nama . ' berhasil dikirim! Pemilik club akan memverifikasi formulir Anda.');
    }

    /**
     * Batalkan pengajuan pendaftaran (oleh calon member)
     */
    public function cancelJoin(Request $request, Club $club)
    {
        $user = Auth::user();

        if ($user->id_club !== $club->id || $user->role_club !== 'pending') {
            return redirect()->back()->with('error', 'Anda tidak memiliki pengajuan pending di klub ini.');
        }

        $user->update([
            'id_club' => null,
            'role_club' => null,
        ]);

        return redirect()->back()->with('success', 'Pengajuan pendaftaran berhasil dibatalkan.');
    }

    /**
     * Terima dan verifikasi calon anggota klub (oleh pemilik klub)
     */
    public function approveMember(Request $request, Club $club, User $user)
    {
        $this->ensureOwner($club);

        if ($user->id_club !== $club->id || $user->role_club !== 'pending') {
            return redirect()->back()->with('error', 'Calon anggota ini tidak memiliki pengajuan yang valid.');
        }

        $user->update([
            'role_club' => 'member',
        ]);

        try {
            Notification::create([
                'id_user' => $user->id,
                'title' => 'Pendaftaran Anggota Diterima!',
                'message' => 'Selamat! Pengajuan Anda untuk bergabung di ' . $club->nama . ' telah disetujui oleh pemilik club. Anda kini resmi menjadi anggota.',
                'type' => 'Club',
                'category' => 'all',
                'link' => route('club.forum', $club->id),
                'icon' => 'bi-shield-check',
            ]);
        } catch (\Throwable $e) {}

        return redirect()->back()->with('success', 'Anggota ' . ($user->nama ?: $user->username) . ' berhasil diverifikasi dan resmi menjadi member.');
    }

    /**
     * Tolak pengajuan calon anggota klub (oleh pemilik klub)
     */
    public function rejectMember(Request $request, Club $club, User $user)
    {
        $this->ensureOwner($club);

        if ($user->id_club !== $club->id || $user->role_club !== 'pending') {
            return redirect()->back()->with('error', 'Calon anggota ini tidak memiliki pengajuan yang valid.');
        }

        $memberName = $user->nama ?: $user->username;
        $user->update([
            'id_club' => null,
            'role_club' => null,
        ]);

        try {
            Notification::create([
                'id_user' => $user->id,
                'title' => 'Pendaftaran Anggota Ditolak',
                'message' => 'Mohon maaf, pengajuan pendaftaran Anda di ' . $club->nama . ' belum dapat disetujui oleh pengurus club.',
                'type' => 'Club',
                'category' => 'all',
                'link' => route('club'),
                'icon' => 'bi-person-x-fill',
            ]);
        } catch (\Throwable $e) {}

        return redirect()->back()->with('info', 'Pengajuan pendaftaran ' . $memberName . ' telah ditolak.');
    }

    /**
     * Keluar dari klub (hanya untuk member)
     */
    public function leaveClub(Request $request)
    {
        $user = Auth::user();

        if (!$user->id_club) {
            return redirect()->back()->with('error', 'Anda tidak terdaftar di klub mana pun.');
        }

        if ($user->role_club === 'pemilik') {
            return redirect()->back()->with('error', 'Pemilik klub tidak dapat keluar. Anda dapat mengelola atau menghapus klub di Dashboard Club.');
        }

        $clubName = $user->club?->nama ?? 'Klub';
        $user->update([
            'id_club' => null,
            'role_club' => null,
        ]);

        return redirect()->route('club')->with('success', 'Anda telah keluar dari keanggotaan ' . $clubName . '.');
    }

    /**
     * Keluarkan anggota dari klub (oleh pemilik klub)
     */
    public function kickMember(Request $request, Club $club, User $user)
    {
        $this->ensureOwner($club);

        if ($user->id === Auth::id() || $user->role_club === 'pemilik') {
            return redirect()->back()->with('error', 'Tidak dapat mengeluarkan pemilik klub.');
        }

        if ($user->id_club !== $club->id) {
            return redirect()->back()->with('error', 'Pengguna ini bukan anggota klub Anda.');
        }

        $memberName = $user->nama;
        $user->update([
            'id_club' => null,
            'role_club' => null,
        ]);

        try {
            Notification::create([
                'id_user' => $user->id,
                'title' => 'Keanggotaan Klub Berakhir',
                'message' => 'Anda telah dikeluarkan dari keanggotaan ' . $club->nama . '.',
                'type' => 'Club',
                'category' => 'all',
                'link' => route('club'),
                'icon' => 'bi-person-x-fill',
            ]);
        } catch (\Throwable $e) {}

        return redirect()->back()->with('success', 'Anggota ' . $memberName . ' berhasil dikeluarkan dari klub.');
    }

    /**
     * Halaman forum club (hanya dapat diakses oleh anggota resmi dan pemilik klub)
     */
    public function clubForum(Request $request, Club $club)
    {
        // Proteksi: jika bukan member resmi atau pemilik club ini, alihkan langsung ke isiClub
        if (!Auth::check() || !Auth::user()->canAccessClubForum($club)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'error' => 'Akses ditolak. Forum club hanya untuk anggota resmi dan pemilik ' . $club->nama . '.',
                    'redirect' => route('isiClub', $club->id),
                ], 403);
            }
            return redirect()->route('isiClub', $club->id)
                ->with('error', 'Akses ditolak. Forum ' . $club->nama . ' bersifat khusus untuk anggota resmi dan pemilik club.');
        }

        $category = $request->query('category', 'semua');
        $search = trim((string) $request->query('q', ''));

        $query = Forum::where('id_club', $club->id)
            ->with([
                'user:id,nama,username,profile_picture,role_club,id_club',
                'comments' => function ($q) {
                    $q->with('user:id,nama,username,profile_picture,role_club,id_club')->oldest();
                }
            ])
            ->withCount('comments');

        if ($category !== 'semua' && !empty($category)) {
            $query->where('category', $category);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('content', 'like', "%{$search}%");
            });
        }

        // Urutkan postingan forum club berdasarkan waktu penambahan (terbaru ke terlama)
        $posts = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(10)->withQueryString();
        $members = $club->members()->orderByRaw("CASE WHEN role_club = 'pemilik' THEN 1 ELSE 2 END")->get();
        $likedForumIds = array_map('intval', $request->session()->get('forum_liked_ids', []));

        // Dukungan Lazy Load secara asinkronus via AJAX
        if ($request->ajax() || $request->wantsJson()) {
            $html = view('pages.partials.clubForumPosts', compact('club', 'posts', 'likedForumIds'))->render();
            return response()->json([
                'html' => $html,
                'hasMore' => $posts->hasMorePages(),
                'nextPageUrl' => $posts->nextPageUrl(),
                'currentPage' => $posts->currentPage(),
                'lastPage' => $posts->lastPage(),
                'total' => $posts->total(),
            ]);
        }

        return view('pages.clubForum', compact('club', 'posts', 'members', 'category', 'search', 'likedForumIds'));
    }

    /**
     * Buat postingan baru di forum club (hanya anggota resmi dan pemilik klub)
     */
    public function storeForumTopic(Request $request, Club $club)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu untuk memposting.');
        }
        $user = Auth::user();

        if (!$user->canAccessClubForum($club)) {
            return redirect()->route('isiClub', $club->id)
                ->with('error', 'Akses ditolak. Anda bukan anggota resmi atau pemilik ' . $club->nama . '.');
        }

        $validated = $request->validate([
            'content'  => 'required|string|min:2',
            'category' => 'nullable|string|max:50',
            'img'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        // Kunci atomik per user & club untuk mencegah double submission saat tombol diklik beruntun
        $lockKey = "forum_post_lock_{$user->id}_{$club->id}";
        $lock = Cache::lock($lockKey, 5);

        if (!$lock->get()) {
            return redirect()->route('club.forum', $club->id)->with('success', 'Postingan Anda berhasil dibagikan!');
        }

        try {
            // Pengecekan tambahan: pastikan postingan serupa tidak baru saja dibuat dalam 10 detik terakhir
            $recentDuplicate = Forum::where('id_user', $user->id)
                ->where('id_club', $club->id)
                ->where('content', $validated['content'])
                ->where('created_at', '>=', now()->subSeconds(10))
                ->first();

            if ($recentDuplicate) {
                return redirect()->route('club.forum', $club->id)->with('success', 'Postingan Anda berhasil dibagikan!');
            }

            $imgPath = null;
            if ($request->hasFile('img')) {
                $imgPath = $request->file('img')->store('forum', 'public');
            }

            Forum::create([
                'id_user'   => $user->id,
                'id_club'   => $club->id,
                'content'   => $validated['content'],
                'category'  => !empty($validated['category']) ? $validated['category'] : 'lounge',
                'img'       => $imgPath,
                'pinned'    => false,
                'likes'     => 0,
            ]);

            return redirect()->back()->with('success', 'Postingan Anda berhasil dibagikan di forum club!');
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * Kirim komentar di forum club (hanya anggota resmi dan pemilik klub)
     */
    public function storeForumComment(Request $request, Club $club, Forum $forum)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu untuk berkomentar.');
        }
        $user = Auth::user();

        if (!$user->canAccessClubForum($club)) {
            return redirect()->route('isiClub', $club->id)
                ->with('error', 'Akses ditolak. Anda bukan anggota resmi atau pemilik ' . $club->nama . '.');
        }

        abort_unless($forum->id_club === $club->id, 404, 'Topik tidak ditemukan pada klub ini.');

        $validated = $request->validate([
            'comment' => 'required|string|min:1',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Kunci atomik per user & topik untuk mencegah komentar ganda saat diklik beruntun
        $lockKey = "forum_comment_lock_{$user->id}_{$forum->id}";
        $lock = Cache::lock($lockKey, 5);

        if (!$lock->get()) {
            return redirect()->back()->with('success', 'Komentar berhasil dikirim.');
        }

        try {
            // Cegah komentar ganda (double submit)
            $recentComment = ForumComment::where('id_user', $user->id)
                ->where('id_forum', $forum->id)
                ->where('comment', $validated['comment'])
                ->where('created_at', '>=', now()->subSeconds(8))
                ->first();

            if ($recentComment) {
                return redirect()->back()->with('success', 'Komentar berhasil dikirim.');
            }

            $imgPath = null;
            if ($request->hasFile('img')) {
                $imgPath = $request->file('img')->store('forum_comments', 'public');
            }

            ForumComment::create([
                'id_forum' => $forum->id,
                'id_user' => $user->id,
                'comment' => $validated['comment'],
                'img' => $imgPath,
            ]);

            return redirect()->back()->with('success', 'Komentar berhasil dikirim.');
        } finally {
            optional($lock)->release();
        }
    }

    /**
     * Edit topik forum club (hanya pembuat postingan)
     */
    public function updateForumTopic(Request $request, Club $club, Forum $forum)
    {
        $user = Auth::user();
        abort_unless((int) $forum->id_club === (int) $club->id, 404);
        abort_unless((int) $forum->id_user === (int) $user->id, 403, 'Anda tidak memiliki izin mengubah topik ini.');

        $validated = $request->validate([
            'category' => 'required|string|in:semua,unit,gear,event,qna,lounge',
            'content' => 'required|string|min:2',
            'img' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($request->hasFile('img')) {
            if ($forum->img && Storage::disk('public')->exists($forum->img)) {
                Storage::disk('public')->delete($forum->img);
            }
            $validated['img'] = $request->file('img')->store('forum', 'public');
        }

        $forum->update($validated);

        return redirect()->back()->with('success', 'Diskusi berhasil diperbarui.');
    }

    /**
     * Toggle like/suka pada topik forum club
     */
    public function toggleForumLike(Request $request, Club $club, Forum $forum)
    {
        $user = Auth::user();
        abort_unless($user && $user->canAccessClubForum($club), 403);
        abort_unless((int) $forum->id_club === (int) $club->id, 404);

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

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'liked' => !$isLiked,
                'likes' => (int) $forum->fresh()->likes,
            ]);
        }

        return back();
    }

    /**
     * Hapus topik forum club (hanya pembuat postingan)
     */
    public function destroyForumTopic(Request $request, Club $club, Forum $forum)
    {
        $user = Auth::user();
        abort_unless((int) $forum->id_club === (int) $club->id, 404);
        abort_unless(
            (int) $forum->id_user === (int) $user->id,
            403,
            'Anda tidak memiliki izin menghapus topik ini.'
        );

        if ($forum->img && Storage::disk('public')->exists($forum->img)) {
            Storage::disk('public')->delete($forum->img);
        }

        $forum->delete();
        return redirect()->back()->with('success', 'Topik diskusi berhasil dihapus.');
    }

    /**
     * Hapus komentar forum club (hanya pembuat komentar)
     */
    public function destroyForumComment(Request $request, Club $club, ForumComment $comment)
    {
        $user = Auth::user();
        abort_unless(
            (int) $comment->id_user === (int) $user->id,
            403,
            'Anda tidak memiliki izin menghapus komentar ini.'
        );

        if ($comment->img && Storage::disk('public')->exists($comment->img)) {
            Storage::disk('public')->delete($comment->img);
        }

        $comment->delete();
        return redirect()->back()->with('success', 'Komentar berhasil dihapus.');
    }

    private function ensureOwner(Club $club): void
    {
        abort_unless($club->id_user === Auth::id() || (Auth::check() && Auth::user()->isAdmin()), 403, 'Anda tidak memiliki akses!');
    }
}