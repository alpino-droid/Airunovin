<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\Marketplace;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\Provinsi;
use App\Models\Kota;
use App\Models\User;
use App\Models\event;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class DashboardApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $events = event::where('id_user', $user->id)
            ->latest('created_at')
            ->get()
            ->map(function ($evt) {
                $posters = $evt->poster ?? [];
                $firstPoster = (!empty($posters) && is_array($posters)) ? $posters[0] : null;
                $evt->poster_url = $firstPoster
                    ? asset('storage/' . $firstPoster)
                    : asset('img/balnkLogo.png');
                return $evt;
            });

        $provinsi = Cache::remember('provinsi_list', 86400, fn() => Provinsi::orderBy('provinsi')->get());

        $purchases = ProductPurchase::with('product')
            ->where('id_user', $user->id)
            ->latest()
            ->get()
            ->map(function ($purchase) {
                if ($purchase->product && $purchase->product->gambar) {
                    $purchase->gambar_url = asset('storage/' . $purchase->product->gambar);
                } else {
                    $purchase->gambar_url = asset('img/balnkLogo.png');
                }
                return $purchase;
            });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'user'      => $user,
                'events'    => $events,
                'provinsi'  => $provinsi,
                'purchases' => $purchases,
            ]
        ]);
    }

    /**
     * Endpoint khusus untuk mendapatkan event yang dibuat oleh user
     */
    public function events(Request $request)
    {
        $user = $request->user();

        $events = event::where('id_user', $user->id)
            ->latest('created_at')
            ->get()
            ->map(function ($evt) {
                $posters = $evt->poster ?? [];
                $firstPoster = (!empty($posters) && is_array($posters)) ? $posters[0] : null;
                $evt->poster_url = $firstPoster
                    ? asset('storage/' . $firstPoster)
                    : asset('img/balnkLogo.png');
                return $evt;
            });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'events' => $events,
            ]
        ]);
    }

    /**
     * Endpoint khusus untuk mendapatkan riwayat pembelian produk user
     */
    public function purchases(Request $request)
    {
        $user = $request->user();

        $purchases = ProductPurchase::withDetails()
            ->where('product_purchases.id_user', $user->id)
            ->with('product')
            ->latest('product_purchases.created_at')
            ->get()
            ->map(function ($purchase) {
                $pImg = $purchase->gambar_produk ?? $purchase->product?->gambar;
                $purchase->gambar_url = $pImg
                    ? (str_starts_with($pImg, 'http') ? $pImg : asset('storage/' . $pImg))
                    : asset('img/balnkLogo.png');
                $purchase->status_badge_class = $purchase->status_badge_class;
                return $purchase;
            });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'purchases' => $purchases,
            ]
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        if ($request->filled('province') && !$request->filled('id_provinsi')) {
            $request->merge(['id_provinsi' => $request->province]);
        }

        $request->validate([
            'username'        => 'required|string|max:255|unique:users,username,' . $user->id,
            'nama'            => 'required|string|max:255',
            'email'           => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone'           => 'nullable|string|max:20',
            'id_provinsi'     => 'nullable|integer|exists:provinsi,id',
            'city'            => 'nullable|string|max:100',
            'alamat'          => 'nullable|string|max:1000',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user->fill($request->only(['username', 'nama', 'email', 'phone', 'id_provinsi', 'city', 'alamat']));

        if ($request->hasFile('profile_picture')) {
            if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
                Storage::disk('public')->delete($user->profile_picture);
            }
            $user->profile_picture = $request->file('profile_picture')->store('profile_pictures', 'public');
        }

        $user->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Profil berhasil diperbarui!',
            'user'    => $user->fresh(),
        ]);
    }

    public function club(Request $request)
    {
        $user = $request->user();
        $club = Club::where('id_user', $user->id)->first();

        if ($club) {
            $club->logo_url = $club->logo
                ? (str_starts_with($club->logo, 'http') ? $club->logo : asset('storage/' . $club->logo))
                : asset('img/balnkLogo.png');
        }

        $provinsi = Cache::remember('provinsi_list', 86400, fn() => Provinsi::orderBy('provinsi')->get());

        return response()->json([
            'status' => 'success',
            'data'   => [
                'club'     => $club,
                'provinsi' => $provinsi,
                'user'     => $user,
            ]
        ]);
    }

    public function saveClub(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama'             => 'required|string|max:255',
            'induk_organisasi' => 'required|string|max:255',
            'id_provinsi'      => 'required|integer|exists:provinsi,id',
            'city'             => 'required|string|max:255',
            'gform_link'       => 'nullable|url|max:500',
            'deskripsi'        => 'required|string',
            'logo'             => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $club = Club::where('id_user', $user->id)->first();

        if ($request->hasFile('logo')) {
            if ($club && $club->logo && Storage::disk('public')->exists($club->logo)) {
                Storage::disk('public')->delete($club->logo);
            }
            $validated['logo'] = $request->file('logo')->store('club_logos', 'public');
        }

        if ($club) {
            $club->fill($validated);
            $club->save();
            $msg = 'Informasi club berhasil diperbarui!';
        } else {
            $validated['id_user'] = $user->id;
            $club = Club::create($validated);
            $msg = 'Club baru berhasil dibuat!';
        }

        $club->logo_url = $club->logo
            ? (str_starts_with($club->logo, 'http') ? $club->logo : asset('storage/' . $club->logo))
            : asset('img/balnkLogo.png');

        return response()->json([
            'status'  => 'success',
            'message' => $msg,
            'club'    => $club,
        ]);
    }

    public function marketplace(Request $request)
    {
        $user = $request->user();
        $marketplaces = Marketplace::where('id_user', $user->id)->withCount('products')->latest()->get();
        $marketplace = $marketplaces->first();

        if ($marketplace) {
            $marketplace->logo_url = $marketplace->logo
                ? (str_starts_with($marketplace->logo, 'http') ? $marketplace->logo : asset('storage/' . $marketplace->logo))
                : asset('img/balnkLogo.png');
        }

        $products = Product::where('id_user', $user->id)->with('marketplace')->latest()->get()->map(function ($p) {
            $p->gambar_url = $p->gambar
                ? (str_starts_with($p->gambar, 'http') ? $p->gambar : asset('storage/' . $p->gambar))
                : asset('img/balnkLogo.png');
            return $p;
        });

        $sellerMarketplaceIds = $marketplaces->pluck('id')->filter()->values();
        $sellerProductIds = $products->pluck('id')->filter()->values();

        $orders = ProductPurchase::query()
            ->withDetails()
            ->where(function ($q) use ($sellerMarketplaceIds, $sellerProductIds, $user) {
                $q->where('product_purchases.id_seller', $user->id);
                if ($sellerMarketplaceIds->isNotEmpty()) {
                    $q->orWhereIn('product_purchases.id_marketplace', $sellerMarketplaceIds);
                }
                if ($sellerProductIds->isNotEmpty()) {
                    $q->orWhereIn('product_purchases.id_product', $sellerProductIds);
                }
                $q->orWhere('products.id_user', $user->id);
            })
            ->with(['product', 'user'])
            ->latest('product_purchases.created_at')
            ->get()
            ->map(function ($order) {
                $pImg = $order->gambar_produk ?? $order->product?->gambar;
                $order->gambar_url = $pImg
                    ? (str_starts_with($pImg, 'http') ? $pImg : asset('storage/' . $pImg))
                    : asset('img/balnkLogo.png');
                return $order;
            });

        $totalItemsSold = (int) $orders->sum('jumlah');

        $pendingOrdersCount = $orders->filter(function ($o) {
            return in_array(strtolower(trim($o->status ?? '')), ['menunggu diproses', 'diproses', 'proses', 'pending']);
        })->count();

        $completedOrdersCount = $orders->filter(function ($o) {
            return in_array(strtolower(trim($o->status ?? '')), ['selesai', 'success']);
        })->count();

        $soldProducts = $orders->groupBy(function ($order) {
            return $order->id_product ?: $order->nama_produk;
        })->map(function ($group) {
            $first = $group->first();
            return [
                'id'            => $first->id_product,
                'nama'          => $first->nama_produk,
                'gambar'        => $first->gambar_produk ?? $first->product?->gambar,
                'gambar_url'    => $first->gambar_url,
                'stok_sisa'     => $first->product?->stok,
                'total_qty'     => $group->sum('jumlah'),
                'total_revenue' => $group->sum('total_harga'),
                'order_count'   => $group->count(),
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'marketplace'          => $marketplace,
                'marketplaces'         => $marketplaces,
                'products'             => $products,
                'orders'               => $orders,
                'soldProducts'         => $soldProducts,
                'totalItemsSold'       => $totalItemsSold,
                'pendingOrdersCount'   => $pendingOrdersCount,
                'completedOrdersCount' => $completedOrdersCount,
                'user'                 => $user,
            ]
        ]);
    }

    public function saveMarketplace(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama'            => 'required|string|max:255',
            'deskripsi'       => 'nullable|string|max:1000',
            'alamat'          => 'nullable|string|max:1000',
            'status'          => 'nullable|in:pending,panding,tolak,diterima,terimakasih,active,inactive',
            'payment_methods' => 'nullable|array',
            'payment_methods.*'=> 'in:QRIS,DANA,GoPay,Transfer Bank,COD',
            'logo'            => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $alamat = $validated['alamat'] ?? null;
        unset($validated['alamat']);

        $marketplace = Marketplace::where('id_user', $user->id)->first();

        // Status toko hanya dapat disetujui oleh admin, pengguna biasa tidak boleh mengubah status sendiri
        if (!$user->isAdmin()) {
            unset($validated['status']);
        }

        if ($request->hasFile('logo')) {
            if ($marketplace && $marketplace->logo && Storage::disk('public')->exists($marketplace->logo)) {
                Storage::disk('public')->delete($marketplace->logo);
            }
            $validated['logo'] = $request->file('logo')->store('marketplace_logos', 'public');
        }

        if ($marketplace) {
            $marketplace->update($validated);
            $msg = 'Marketplace berhasil diperbarui!';
        } else {
            $validated['id_user'] = $user->id;
            $validated['status'] = 'pending'; // Toko baru harus melalui persetujuan admin
            if (empty($validated['payment_methods'])) {
                $validated['payment_methods'] = ['Transfer Bank', 'QRIS', 'COD'];
            }
            $marketplace = Marketplace::create($validated);
            $msg = 'Marketplace berhasil didaftarkan dan menunggu persetujuan admin!';
        }

        if ($alamat) {
            $user->update(['alamat' => $alamat]);
        }

        $marketplace->logo_url = $marketplace->logo
            ? (str_starts_with($marketplace->logo, 'http') ? $marketplace->logo : asset('storage/' . $marketplace->logo))
            : asset('img/balnkLogo.png');

        return response()->json([
            'status'      => 'success',
            'message'     => $msg,
            'marketplace' => $marketplace,
        ]);
    }

    public function getOrderDetail(Request $request, $id)
    {
        $user = $request->user();
        $purchase = ProductPurchase::withDetails()->with(['product', 'seller', 'user', 'marketplace'])->where('product_purchases.id', $id)->firstOrFail();

        $isBuyer = ($purchase->id_user === $user->id);
        $isSeller = ($purchase->id_seller === $user->id)
            || ($purchase->product && $purchase->product->id_user === $user->id)
            || ($purchase->marketplace && $purchase->marketplace->id_user === $user->id);

        if (!$isBuyer && !$isSeller && !$user->isAdmin()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk melihat pesanan ini.',
            ], 403);
        }

        if ($purchase->product && $purchase->product->gambar) {
            $purchase->gambar_url = asset('storage/' . $purchase->product->gambar);
        } elseif ($purchase->gambar_produk) {
            $purchase->gambar_url = asset('storage/' . $purchase->gambar_produk);
        } else {
            $purchase->gambar_url = asset('img/balnkLogo.png');
        }

        $sellerPhone = $purchase->seller?->phone ?? $purchase->product?->user?->phone ?? null;
        $cleanSellerPhone = $sellerPhone ? preg_replace('/[^0-9]/', '', $sellerPhone) : null;
        if ($cleanSellerPhone && str_starts_with($cleanSellerPhone, '0')) {
            $cleanSellerPhone = '62' . substr($cleanSellerPhone, 1);
        }
        $purchase->clean_seller_phone = $cleanSellerPhone;

        $cleanBuyerPhone = $purchase->no_wa_pembeli ? preg_replace('/[^0-9]/', '', $purchase->no_wa_pembeli) : null;
        if ($cleanBuyerPhone && str_starts_with($cleanBuyerPhone, '0')) {
            $cleanBuyerPhone = '62' . substr($cleanBuyerPhone, 1);
        }
        $purchase->clean_buyer_phone = $cleanBuyerPhone;

        $purchase->is_buyer = $isBuyer;
        $purchase->is_seller = $isSeller;
        $purchase->can_change_status = ($isBuyer || $isSeller || $user->isAdmin());
        $purchase->client_key = config('midtrans.client_key');

        return response()->json([
            'status' => 'success',
            'data'   => [
                'order' => $purchase,
            ]
        ]);
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $user = $request->user();
        $purchase = ProductPurchase::with('product')->findOrFail($id);

        $isBuyer = ($purchase->id_user === $user->id);
        $isSeller = ($purchase->id_seller === $user->id)
            || ($purchase->product && $purchase->product->id_user === $user->id)
            || ($purchase->marketplace && $purchase->marketplace->id_user === $user->id);

        if (!$isBuyer && !$isSeller && !$user->isAdmin()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk mengubah status pesanan ini.',
            ], 403);
        }

        $isAdmin = $user->isAdmin();

        $validated = $request->validate([
            'status' => 'required|in:Menunggu diproses,Diproses,Siap diambil,Dikirim,Selesai,Dibatalkan',
            'alasan_batal' => 'nullable|string|max:500',
        ]);

        $status = $validated['status'];
        $previousStatus = $purchase->status;
        $cleanPrev = strtolower(trim($previousStatus ?? ''));

        // Role-based validation
        if (!$isAdmin) {
            if ($isBuyer && !$isSeller) {
                if ($status === 'Dibatalkan') {
                    if (in_array($cleanPrev, ['dikirim', 'siap diambil', 'selesai', 'success'])) {
                        return response()->json(['status' => 'error', 'message' => 'Pesanan yang sedang dikirim atau sudah selesai tidak dapat dibatalkan.'], 422);
                    }
                } elseif ($status === 'Selesai') {
                    if (!in_array($cleanPrev, ['dikirim', 'siap diambil'])) {
                        return response()->json(['status' => 'error', 'message' => 'Konfirmasi selesai hanya dapat dilakukan setelah penjual mengirimkan barang atau menandainya siap diambil.'], 422);
                    }
                } else {
                    return response()->json(['status' => 'error', 'message' => 'Pembeli hanya berwenang membatalkan atau menyelesaikan pesanan.'], 422);
                }
            } elseif ($isSeller && !$isBuyer) {
                if ($status === 'Selesai') {
                    return response()->json(['status' => 'error', 'message' => 'Status Selesai hanya dapat dikonfirmasi oleh pembeli saat barang diterima.'], 422);
                }
                if ($status === 'Dibatalkan' && in_array($cleanPrev, ['dikirim', 'siap diambil', 'selesai', 'success'])) {
                    return response()->json(['status' => 'error', 'message' => 'Pesanan yang sudah dikirim tidak dapat dibatalkan.'], 422);
                }
            }
        }

        $updateData = ['status' => $status];

        // Jika dibatalkan, kembalikan stok produk
        if ($status === 'Dibatalkan' && $previousStatus !== 'Dibatalkan') {
            if ($purchase->product) {
                $purchase->product->increment('stok', $purchase->jumlah);
            }
            $updateData['alasan_batal'] = $validated['alasan_batal'] ?? 'Dibatalkan oleh ' . ($isBuyer ? 'pembeli' : ($isSeller ? 'penjual' : 'admin'));
            $updateData['dibatalkan_oleh'] = $isBuyer ? 'buyer' : ($isSeller ? 'seller' : 'admin');
            if (!empty($purchase->paid_at) || str_contains(strtolower($purchase->metode_pembayaran ?? ''), 'midtrans')) {
                $updateData['refund_status'] = 'menunggu_refund';
            }
        }

        // Escrow release (hanya jika transaksi dibayar via platform, bukan COD tunai langsung)
        if ($status === 'Selesai' && !$purchase->is_escrow_released) {
            $isCod = strtoupper($purchase->metode_pembayaran ?? '') === 'COD'
                || str_contains(strtolower($purchase->metode_pengiriman ?? ''), 'cod');

            if (!$isCod) {
                $marketplace = $purchase->marketplace ?? ($purchase->product?->marketplace ?? null);
                if ($marketplace) {
                    $marketplace->increment('saldo', $purchase->total_harga);
                }
            }
            $updateData['is_escrow_released'] = true;
        }

        $purchase->update($updateData);

        // Kirim notifikasi ke pihak lawan transaksi
        try {
            $sellerId = $purchase->id_seller ?? ($purchase->product?->id_user ?? null);
            $buyerId = $purchase->id_user;

            if ($isBuyer && $sellerId && $sellerId !== $user->id) {
                \App\Models\Notification::create([
                    'id_user'  => $sellerId,
                    'title'    => 'Status Pesanan Diperbarui oleh Pembeli',
                    'message'  => 'Pembeli (' . ($user->nama ?: 'Pengguna') . ') telah mengubah status pesanan ' . $purchase->nama_produk . ' (' . $purchase->order_code . ') menjadi: ' . $status,
                    'type'     => 'Marketplace',
                    'category' => 'seller',
                    'link'     => '/order/' . $purchase->id,
                    'icon'     => $status === 'Selesai' ? 'bi-check-circle-fill' : ($status === 'Dibatalkan' ? 'bi-x-circle-fill' : 'bi-info-circle-fill'),
                ]);
            } elseif ($isSeller && $buyerId && $buyerId !== $user->id) {
                \App\Models\Notification::create([
                    'id_user'  => $buyerId,
                    'title'    => 'Status Pesanan Diperbarui oleh Penjual',
                    'message'  => 'Penjual (' . ($purchase->nama_penjual ?: 'Toko') . ') telah memperbarui status pesanan ' . $purchase->nama_produk . ' (' . $purchase->order_code . ') menjadi: ' . $status,
                    'type'     => 'Marketplace',
                    'category' => 'buyer',
                    'link'     => '/order/' . $purchase->id,
                    'icon'     => $status === 'Selesai' ? 'bi-check-circle-fill' : ($status === 'Dibatalkan' ? 'bi-x-circle-fill' : 'bi-box-seam-fill'),
                ]);
            }
        } catch (\Throwable $e) {
            // notification fallback
        }

        return response()->json([
            'status'   => 'success',
            'message'  => 'Status pesanan berhasil diperbarui menjadi ' . $status . '!',
            'purchase' => $purchase,
        ]);
    }

    /**
     * Endpoint untuk melanjutkan transaksi / pembayaran Midtrans
     */
    public function continuePayment(Request $request, $id)
    {
        $user = $request->user();
        $purchase = ProductPurchase::withDetails()->with(['product', 'seller', 'user'])->findOrFail($id);

        if ($purchase->id_user !== $user->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Hanya pembeli yang dapat melanjutkan pembayaran untuk pesanan ini.',
            ], 403);
        }

        $statusLower = strtolower(trim($purchase->status ?? ''));
        if (in_array($statusLower, ['selesai', 'success', 'dibatalkan', 'batal'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Transaksi telah ' . $purchase->status . ' dan tidak dapat dilanjutkan.',
            ], 400);
        }

        // Jika snap_token sudah ada di database, kembalikan langsung
        if (!empty($purchase->snap_token)) {
            return response()->json([
                'status'     => 'success',
                'snap_token' => $purchase->snap_token,
                'client_key' => config('midtrans.client_key'),
            ]);
        }

        $midtransServerKey = config('midtrans.server_key');
        $isCod = strtoupper($purchase->metode_pembayaran ?? '') === 'COD' 
            || str_contains(strtolower($purchase->metode_pengiriman ?? ''), 'cod');

        if (empty($midtransServerKey) || $isCod) {
            return response()->json([
                'status'  => 'info',
                'is_cod'  => true,
                'message' => 'Pesanan ini menggunakan metode COD / Pembayaran Langsung. Silakan berkoordinasi langsung dengan penjual.',
            ]);
        }

        try {
            \Midtrans\Config::$serverKey = $midtransServerKey;
            \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production', false);
            \Midtrans\Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
            \Midtrans\Config::$is3ds = (bool) config('midtrans.is_3ds', true);

            $orderCodeClean = str_replace('#', '', $purchase->order_code);
            $totalCost = (int) $purchase->total_harga;

            $params = [
                'transaction_details' => [
                    'order_id'     => $orderCodeClean,
                    'gross_amount' => $totalCost,
                ],
                'customer_details' => [
                    'first_name' => $purchase->nama_pembeli ?: $user->nama,
                    'email'      => $user->email ?: 'pembeli@airunovin.com',
                    'phone'      => $purchase->no_wa_pembeli ?: ($user->phone ?: '08123456789'),
                ],
                'item_details' => [
                    [
                        'id'       => (string) ($purchase->id_product ?: $purchase->id),
                        'price'    => (int) ($purchase->harga_satuan ?: $totalCost),
                        'quantity' => (int) ($purchase->jumlah ?: 1),
                        'name'     => mb_substr($purchase->nama_produk ?: 'Produk Airsoft', 0, 50),
                    ],
                ],
            ];

            if ($purchase->biaya_pengiriman > 0) {
                $params['item_details'][] = [
                    'id'       => 'ONGKIR',
                    'price'    => (int) $purchase->biaya_pengiriman,
                    'quantity' => 1,
                    'name'     => mb_substr('Ongkir: ' . ($purchase->metode_pengiriman ?: 'Pengiriman'), 0, 50),
                ];
            }

            try {
                $snapToken = \Midtrans\Snap::getSnapToken($params);
            } catch (\Throwable $e) {
                // Jika order_id sudah pernah terdaftar di Midtrans, gunakan order_id unik baru
                $params['transaction_details']['order_id'] = $orderCodeClean . '-R' . time();
                $snapToken = \Midtrans\Snap::getSnapToken($params);
            }

            $purchase->update([
                'snap_token' => $snapToken,
            ]);

            return response()->json([
                'status'     => 'success',
                'snap_token' => $snapToken,
                'client_key' => config('midtrans.client_key'),
            ]);
        } catch (\Throwable $err) {
            \Illuminate\Support\Facades\Log::error('Continue Payment Midtrans Error: ' . $err->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menginisialisasi pembayaran Midtrans: ' . $err->getMessage(),
            ], 500);
        }
    }

    public function myMarketplaces(Request $request)
    {
        $user = $request->user();
        $marketplaces = Marketplace::where('id_user', $user->id)->orderBy('nama')->get();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'marketplaces' => $marketplaces,
            ]
        ]);
    }

    public function storeProduct(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'id_marketplace'   => 'required|integer|exists:marketplaces,id',
            'nama'             => 'required|string|max:255',
            'harga'            => 'required|numeric|min:0',
            'merk'             => 'required|string|max:255',
            'unit'             => 'nullable|in:rifle,shootgun,macinegun,shotgun,machinegun,sniper,handgun',
            'sparepart'        => 'nullable|string|max:255',
            'aksesoris'        => 'nullable|string|max:255',
            'kondisi'          => 'required|string|max:100',
            'stok'             => 'required|integer|min:0',
            'lokasi'           => 'required|string|max:255',
            'deskripsi'        => 'nullable|string|max:1000',
            'gambar'           => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $marketplace = Marketplace::where('id', $data['id_marketplace'])
            ->where('id_user', $user->id)
            ->firstOrFail();

        $rawUnit = $data['unit'] ?? null;
        if ($rawUnit === 'shotgun') $rawUnit = 'shootgun';
        if ($rawUnit === 'machinegun') $rawUnit = 'macinegun';
        $data['unit'] = $rawUnit;
        $data['sparepart'] = $data['sparepart'] ?? null;
        $data['aksesoris'] = $data['aksesoris'] ?? null;
        $jenisName = $data['unit'] ? 'Unit' : ($data['sparepart'] ? 'Sparepart' : ($data['aksesoris'] ? 'Aksesoris' : $data['merk']));
        $data['id_jenis'] = Product::resolveJenisId($jenisName);
        unset($data['gambar']);

        if ($request->hasFile('gambar')) {
            $path = $request->file('gambar')->store('Product', 'public');
            $data['id_gambar'] = Product::createGambarId($path);
        }

        $product = Product::create($data + [
            'id_user'        => $user->id,
            'id_marketplace' => $marketplace->id,
            'status'         => 'diterima',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Produk berhasil ditambahkan ke marketplace!',
            'product' => $product,
        ], 201);
    }

    public function updateProduct(Request $request, $id)
    {
        $user = $request->user();
        $product = Product::where('id', $id)->firstOrFail();

        if ($product->id_user !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk mengubah produk ini.',
            ], 403);
        }

        $data = $request->validate([
            'id_marketplace'   => 'required|integer|exists:marketplaces,id',
            'nama'             => 'required|string|max:255',
            'harga'            => 'required|numeric|min:0',
            'merk'             => 'required|string|max:255',
            'unit'             => 'nullable|in:rifle,shootgun,macinegun,shotgun,machinegun,sniper,handgun',
            'sparepart'        => 'nullable|string|max:255',
            'aksesoris'        => 'nullable|string|max:255',
            'kondisi'          => 'required|string|max:100',
            'stok'             => 'required|integer|min:0',
            'lokasi'           => 'required|string|max:255',
            'deskripsi'        => 'nullable|string|max:1000',
            'gambar'           => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Pastikan marketplace yang dipilih juga milik user atau admin
        Marketplace::where('id', $data['id_marketplace'])
            ->where(function ($q) use ($user) {
                if (!$user->isAdmin()) {
                    $q->where('id_user', $user->id);
                }
            })->firstOrFail();

        $rawUnit = $data['unit'] ?? null;
        if ($rawUnit === 'shotgun') $rawUnit = 'shootgun';
        if ($rawUnit === 'machinegun') $rawUnit = 'macinegun';
        $data['unit'] = $rawUnit;
        $data['sparepart'] = $data['sparepart'] ?? null;
        $data['aksesoris'] = $data['aksesoris'] ?? null;
        $jenisName = $data['unit'] ? 'Unit' : ($data['sparepart'] ? 'Sparepart' : ($data['aksesoris'] ? 'Aksesoris' : $data['merk']));
        $data['id_jenis'] = Product::resolveJenisId($jenisName);
        unset($data['gambar']);

        if ($request->hasFile('gambar')) {
            $product->deleteGambarFileAndRecord();
            $path = $request->file('gambar')->store('Product', 'public');
            $data['id_gambar'] = Product::createGambarId($path);
        }

        $product->update($data);

        return response()->json([
            'status'  => 'success',
            'message' => 'Produk berhasil diperbarui!',
            'product' => $product->fresh(),
        ]);
    }

    public function destroyProduct(Request $request, $id)
    {
        $user = $request->user();
        $product = Product::where('id', $id)->firstOrFail();

        if ($product->id_user !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk menghapus produk ini.',
            ], 403);
        }

        $product->deleteGambarFileAndRecord();

        $product->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Produk berhasil dihapus!',
        ]);
    }

    public function destroyClub(Request $request)
    {
        $user = $request->user();
        $club = Club::where('id_user', $user->id)->firstOrFail();

        if ($club->logo && Storage::disk('public')->exists($club->logo)) {
            Storage::disk('public')->delete($club->logo);
        }

        $club->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Club berhasil dihapus!',
        ]);
    }

    public function destroyMarketplace(Request $request)
    {
        $user = $request->user();
        $marketplace = Marketplace::where('id_user', $user->id)->firstOrFail();

        if ($marketplace->logo && Storage::disk('public')->exists($marketplace->logo)) {
            Storage::disk('public')->delete($marketplace->logo);
        }

        // Hapus juga produk-produk yang bernaung di marketplace ini
        $products = Product::where('id_marketplace', $marketplace->id)->get();
        foreach ($products as $prod) {
            $prod->deleteGambarFileAndRecord();
            $prod->delete();
        }

        $marketplace->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Marketplace beserta produk berhasil dihapus!',
        ]);
    }
}


