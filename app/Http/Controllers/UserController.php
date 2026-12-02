<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\event;
use App\Models\Provinsi;
use App\Models\Kota;
use App\Models\ProductPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function login()
    {
        if (Auth::check()) return redirect()->route('dashboard');
        return view('pages.login');
    }

    public function register()
    {
        if (Auth::check()) return redirect()->route('dashboard');
        return view('pages.register');
    }

    public function dashboard()
    {
        if (!Auth::check()) return redirect()->route('login');
        $user = Auth::user();
        $provinsi = Provinsi::with('kota')->orderBy('provinsi')->get();
        $allKota = Kota::orderBy('kota')->get();

        return view('pages.dashboard', compact('user', 'provinsi', 'allKota'));
    }

    /**
     * Halaman khusus user untuk melihat & mengelola daftar event yang dibuat
     */
    public function myEvents(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();
        $baseQuery = event::query()
            ->where('id_user', $userId)
            ->with(['kota', 'provinsi']);

        // Hitung statistik event user
        $allEvents = (clone $baseQuery)->get();
        $totalEvents = $allEvents->count();
        $acceptedEventsCount = $allEvents->filter(fn($e) => in_array(strtolower(trim($e->status ?? '')), ['diterima', 'terimakasih', 'active']))->count();
        $pendingEventsCount = $allEvents->filter(fn($e) => in_array(strtolower(trim($e->status ?? '')), ['panding', 'pending', '']))->count();
        $rejectedEventsCount = $allEvents->filter(fn($e) => in_array(strtolower(trim($e->status ?? '')), ['tolak', 'ditolak', 'inactive']))->count();

        // Filter status
        $statusFilter = $request->query('status', 'all');
        if ($statusFilter && $statusFilter !== 'all') {
            if ($statusFilter === 'diterima') {
                $baseQuery->whereIn('status', ['diterima', 'terimakasih', 'active']);
            } elseif ($statusFilter === 'panding') {
                $baseQuery->whereIn('status', ['panding', 'pending']);
            } elseif ($statusFilter === 'tolak') {
                $baseQuery->whereIn('status', ['tolak', 'ditolak', 'inactive']);
            }
        }

        // Filter pencarian
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $baseQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%")
                  ->orWhere('penyelenggara', 'like', "%{$search}%")
                  ->orWhereHas('kota', fn($kq) => $kq->where('kota', 'like', "%{$search}%"));
            });
        }

        $events = $baseQuery->latest('created_at')->paginate(10)->withQueryString();

        return view('pages.dashboardEvents', compact(
            'events',
            'totalEvents',
            'acceptedEventsCount',
            'pendingEventsCount',
            'rejectedEventsCount',
            'statusFilter'
        ));
    }

    /**
     * Halaman khusus buyer untuk melihat semua riwayat pesanan & pelacakan status
     */
    public function myOrders(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();
        $baseQuery = ProductPurchase::query()
            ->withDetails()
            ->where('product_purchases.id_user', $userId)
            ->with(['product', 'seller', 'marketplace']);

        // Hitung statistik pesanan pembeli
        $allPurchases = (clone $baseQuery)->get();
        $totalOrders = $allPurchases->count();
        $pendingOrdersCount = $allPurchases->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['menunggu diproses', 'diproses', 'proses', 'pending', 'panding']))->count();
        $shippingOrdersCount = $allPurchases->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['dikirim', 'siap diambil']))->count();
        $completedOrdersCount = $allPurchases->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['selesai', 'success']))->count();
        $cancelledOrdersCount = $allPurchases->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['dibatalkan', 'batal']))->count();
        $totalSpent = (int) $allPurchases->whereNotIn('status', ['Dibatalkan', 'batal'])->sum('total_harga');

        // Filter status
        $statusFilter = $request->query('status', 'all');
        if ($statusFilter && $statusFilter !== 'all') {
            if ($statusFilter === 'pending' || $statusFilter === 'menunggu diproses') {
                $baseQuery->whereIn('product_purchases.status', ['Menunggu diproses', 'Diproses', 'pending', 'panding', 'proses']);
            } elseif ($statusFilter === 'shipping' || $statusFilter === 'dikirim') {
                $baseQuery->whereIn('product_purchases.status', ['Dikirim', 'Siap diambil']);
            } elseif ($statusFilter === 'completed' || $statusFilter === 'selesai') {
                $baseQuery->whereIn('product_purchases.status', ['Selesai', 'success']);
            } elseif ($statusFilter === 'cancelled' || $statusFilter === 'dibatalkan') {
                $baseQuery->whereIn('product_purchases.status', ['Dibatalkan', 'batal']);
            } else {
                $baseQuery->where('product_purchases.status', $statusFilter);
            }
        }

        // Filter pencarian
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $baseQuery->where(function ($q) use ($search) {
                $q->where('product_purchases.order_code', 'like', "%{$search}%")
                  ->orWhere('products.nama', 'like', "%{$search}%")
                  ->orWhere('marketplaces.nama', 'like', "%{$search}%")
                  ->orWhere('product_purchases.nomor_resi', 'like', "%{$search}%");
            });
        }

        $purchases = $baseQuery->latest('product_purchases.created_at')->paginate(10)->withQueryString();

        return view('pages.buyerOrders', compact(
            'purchases',
            'totalOrders',
            'pendingOrdersCount',
            'shippingOrdersCount',
            'completedOrdersCount',
            'cancelledOrdersCount',
            'totalSpent',
            'statusFilter'
        ));
    }

    public function profil()
    {
        if (!Auth::check()) return redirect()->route('login');
        $user = Auth::user();
        $provinsi = Provinsi::with('kota')->orderBy('provinsi')->get();
        $allKota = Kota::orderBy('kota')->get();

        return view('pages.dashboard', compact('user', 'provinsi', 'allKota'));
    }

    public function updateProfil(Request $request)
    {
        $user = Auth::user();

        if ($request->filled('province') && !$request->filled('id_provinsi')) {
            $request->merge(['id_provinsi' => $request->province]);
        }

        $request->validate([
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'nama' => 'nullable|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'id_provinsi' => 'nullable|integer|exists:provinsi,id',
            'id_kota' => 'nullable|integer',
            'city' => 'nullable|string|max:100',
            'alamat' => 'nullable|string|max:1000',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $fieldsToUpdate = $request->only(['username', 'email', 'phone', 'id_provinsi', 'alamat']);
        if ($request->filled('nama')) {
            $fieldsToUpdate['nama'] = $request->input('nama');
        }
        $user->fill($fieldsToUpdate);

        $idKota = $request->input('id_kota');
        $cityInput = $request->input('city');
        if ($idKota) {
            $k = Kota::find($idKota);
            if ($k) {
                $user->id_kota = $k->id;
            }
        } elseif ($cityInput) {
            if (is_numeric($cityInput)) {
                $k = Kota::find((int) $cityInput);
                if ($k) {
                    $user->id_kota = $k->id;
                }
            } else {
                $k = Kota::where('kota', trim($cityInput))->first();
                if (!$k && $user->id_provinsi && is_numeric($user->id_provinsi)) {
                    $k = Kota::create(['id_provinsi' => (int) $user->id_provinsi, 'kota' => trim($cityInput)]);
                }
                if ($k) $user->id_kota = $k->id;
            }
        }
        if ($request->hasFile('profile_picture')) {
            if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
                Storage::disk('public')->delete($user->profile_picture);
            }
            $user->profile_picture = $request->file('profile_picture')->store('profile_pictures', 'public');
        }
        $user->save();

        return redirect()->route('profil')->with('success', 'Profil berhasil diperbarui!');
    }

    public function prosesRegister(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = User::create([
            'username' => $request->username,
            'nama' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);
        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Selamat datang, ' . $user->nama . '!');
    }

    public function prosesLogin(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang kembali!');
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function prosesLogout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'Anda telah logout.');
    }
}