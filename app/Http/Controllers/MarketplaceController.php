<?php

namespace App\Http\Controllers;

use App\Models\Marketplace;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\User;
use App\Services\ShippingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MarketplaceController extends Controller
{
    public function create()
    {
        if (Marketplace::where('id_user', Auth::id())->exists()) {
            return redirect()->route('dashboardMarketplace')
                ->with('info', 'Setiap akun hanya dapat memiliki 1 marketplace.');
        }

        return view('pages.marketplaceCreate');
    }

    /**
     * Halaman khusus seller untuk melihat pesanan masuk dan memberikan info/update
     */
    public function orders(Request $request)
    {
        $sellerId = Auth::id();
        $marketplaces = Marketplace::where('id_user', $sellerId)->get();
        $marketplace = $marketplaces->first();

        $sellerMarketplaceIds = $marketplaces->pluck('id')->filter()->values();
        $sellerProductIds = Product::where('id_user', $sellerId)->pluck('id')->filter()->values();

        $baseQuery = ProductPurchase::query()
            ->withDetails()
            ->where(function ($q) use ($sellerMarketplaceIds, $sellerProductIds, $sellerId) {
                $q->where('product_purchases.id_seller', $sellerId);
                if ($sellerMarketplaceIds->isNotEmpty()) {
                    $q->orWhereIn('product_purchases.id_marketplace', $sellerMarketplaceIds);
                }
                if ($sellerProductIds->isNotEmpty()) {
                    $q->orWhereIn('product_purchases.id_product', $sellerProductIds);
                }
                $q->orWhere('products.id_user', $sellerId);
            })
            ->with(['product', 'user', 'marketplace']);

        // Hitung statistik pesanan seller
        $allOrders = (clone $baseQuery)->get();
        $totalOrders = $allOrders->count();
        $pendingOrdersCount = $allOrders->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['menunggu diproses', 'diproses', 'proses', 'pending', 'panding']))->count();
        $shippingOrdersCount = $allOrders->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['dikirim', 'siap diambil']))->count();
        $completedOrdersCount = $allOrders->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['selesai', 'success']))->count();
        $cancelledOrdersCount = $allOrders->filter(fn($o) => in_array(strtolower(trim($o->status ?? '')), ['dibatalkan', 'batal']))->count();
        $totalRevenue = (int) $allOrders->whereNotIn('status', ['Dibatalkan', 'batal'])->sum('total_harga');
        $totalItemsSold = (int) $allOrders->whereNotIn('status', ['Dibatalkan', 'batal'])->sum('jumlah');

        // Filter status via parameter URL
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

        // Filter pengiriman (kurir / cod)
        if ($request->filled('shipping')) {
            $shippingMethod = $request->query('shipping');
            if ($shippingMethod === 'cod') {
                $baseQuery->where(function ($q) {
                    $q->where('product_purchases.metode_pengiriman', 'like', '%COD%')
                      ->orWhere('product_purchases.metode_pengiriman', 'like', '%Ambil%');
                });
            } elseif ($shippingMethod === 'kurir') {
                $baseQuery->where('product_purchases.metode_pengiriman', 'like', '%Kurir%');
            }
        }

        // Filter pencarian
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $baseQuery->where(function ($q) use ($search) {
                $q->where('product_purchases.order_code', 'like', "%{$search}%")
                  ->orWhere('products.nama', 'like', "%{$search}%")
                  ->orWhere('buyers.nama', 'like', "%{$search}%")
                  ->orWhere('buyers.phone', 'like', "%{$search}%")
                  ->orWhere('product_purchases.nomor_resi', 'like', "%{$search}%");
            });
        }

        $orders = $baseQuery->latest('product_purchases.created_at')->paginate(10)->withQueryString();

        return view('pages.sellerOrders', compact(
            'orders',
            'marketplace',
            'marketplaces',
            'totalOrders',
            'pendingOrdersCount',
            'shippingOrdersCount',
            'completedOrdersCount',
            'cancelledOrdersCount',
            'totalRevenue',
            'totalItemsSold',
            'statusFilter'
        ));
    }

    public function market(Request $request, $marketplace = null)
    {
        // 1. Tentukan toko (marketplace) yang akan ditampilkan
        $selectedMarketplace = null;

        if ($marketplace instanceof Marketplace) {
            $selectedMarketplace = $marketplace;
        } elseif ($marketplace) {
            $selectedMarketplace = Marketplace::with('user')->find($marketplace);
            if (!$selectedMarketplace) {
                // Jika yang dikirimkan adalah id_user penjual
                $selectedMarketplace = Marketplace::with('user')->where('id_user', $marketplace)->first();
            }
        }

        // Cek query string jika belum ditemukan
        if (!$selectedMarketplace && ($request->filled('store') || $request->filled('marketplace'))) {
            $storeId = $request->query('store') ?: $request->query('marketplace');
            $selectedMarketplace = Marketplace::with('user')->find($storeId)
                ?: Marketplace::with('user')->where('id_user', $storeId)->first();
        }

        // Jika belum ada, dan user sedang login, prioritaskan toko milik user yang login
        if (!$selectedMarketplace && Auth::check()) {
            $selectedMarketplace = Marketplace::with('user')->where('id_user', Auth::id())->first();
        }

        // Fallback ke toko pertama yang sudah disetujui
        if (!$selectedMarketplace) {
            $selectedMarketplace = Marketplace::where('status', 'diterima')->with('user')->first();
        }

        // Cek hak akses jika toko belum disetujui
        $isOwnerOrAdmin = Auth::check() && $selectedMarketplace && (
            Auth::id() === $selectedMarketplace->id_user ||
            Auth::user()->isAdmin()
        );

        if ($selectedMarketplace && $selectedMarketplace->status !== 'diterima' && !$isOwnerOrAdmin) {
            abort(404, 'Toko marketplace belum disetujui atau tidak tersedia.');
        }

        $isOwner = $isOwnerOrAdmin ?: (Auth::check() && Auth::id() === $selectedMarketplace?->id_user);

        // 2. Query produk toko
        $query = Product::with(['user', 'marketplace']);

        // Jika bukan pemilik atau admin, hanya tampilkan produk yang diterima
        if (!$isOwnerOrAdmin) {
            $query->where('status', 'diterima');
        }

        if ($selectedMarketplace && $selectedMarketplace->id) {
            $query->where(function ($q) use ($selectedMarketplace) {
                $q->where('id_marketplace', $selectedMarketplace->id)
                  ->orWhere('id_user', $selectedMarketplace->id_user);
            });
        }

        // Filter pencarian teks
        if ($request->filled('q')) {
            $keyword = $request->string('q');
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('merk', 'like', "%{$keyword}%")
                  ->orWhere('deskripsi', 'like', "%{$keyword}%")
                  ->orWhereHas('jenisProduct', fn ($jq) => $jq->where('nama', 'like', "%{$keyword}%"));
            });
        }

        // Filter kategori / jenis
        if ($request->filled('jenis')) {
            $jenisVal = $request->string('jenis');
            if ($jenisVal === 'Accessories' || $jenisVal === 'Aksesoris') {
                $query->whereHas('jenisProduct', fn ($jq) => $jq->whereIn('nama', ['Accessories', 'Aksesoris']));
            } else {
                $query->whereHas('jenisProduct', fn ($jq) => $jq->where('nama', $jenisVal));
            }
        }

        // Filter subtipe / kata kunci unit atau sparepart (Rifle, Scope, Inbar, dsb.)
        if ($request->filled('subtype')) {
            $sub = $request->string('subtype');
            $query->where(function ($q) use ($sub) {
                $q->where('nama', 'like', "%{$sub}%")
                  ->orWhere('deskripsi', 'like', "%{$sub}%")
                  ->orWhere('merk', 'like', "%{$sub}%");
            });
        }

        // Filter merk / brand
        if ($request->filled('merk')) {
            $query->where('merk', $request->string('merk'));
        }

        // Filter kondisi
        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->string('kondisi'));
        }

        $products = $query->latest()->get();

        // 3. Data pendukung untuk filter & informasi (hanya toko yang diterima)
        $allMarketplaces = Marketplace::where('status', 'diterima')->with('user')->orderBy('nama')->get();

        // Ambil daftar merk yang ada dari produk yang berstatus diterima
        $storeBrands = Product::where('status', 'diterima')
            ->when($selectedMarketplace, function ($q) use ($selectedMarketplace) {
                $q->where('id_marketplace', $selectedMarketplace->id);
            })->whereNotNull('merk')->distinct()->pluck('merk');

        if ($storeBrands->isEmpty()) {
            $storeBrands = Product::where('status', 'diterima')->whereNotNull('merk')->distinct()->pluck('merk');
        }

        $totalProductsCount = $selectedMarketplace
            ? Product::where('status', 'diterima')->where('id_marketplace', $selectedMarketplace->id)->count()
            : Product::where('status', 'diterima')->count();

        return view('pages.market', [
            'marketplace' => $selectedMarketplace,
            'marketplaces' => $allMarketplaces,
            'products' => $products,
            'brands' => $storeBrands,
            'isOwner' => $isOwner,
            'totalProductsCount' => $totalProductsCount,
        ]);
    }

    public function store(Request $request)
    {
        if (Marketplace::where('id_user', Auth::id())->exists()) {
            return redirect()->route('dashboardMarketplace')
                ->with('error', 'Setiap akun hanya dapat memiliki 1 marketplace.');
        }

        $data = $this->validatedData($request);
        $alamat = $data['alamat'] ?? null;
        unset($data['alamat']);

        if (empty($data['payment_methods'])) {
            $data['payment_methods'] = ['Transfer Bank', 'QRIS', 'COD'];
        }

        $marketplace = Marketplace::create($data + [
            'id_user' => Auth::id(),
            'status' => 'panding',
        ]);

        if ($request->has('alamat') && Auth::check()) {
            Auth::user()->update(['alamat' => $alamat]);
        }

        return redirect()->route('dashboardMarketplace')->with('success', 'Marketplace berhasil dibuat.');
    }

    public function edit(Marketplace $marketplace)
    {
        $this->ensureOwner($marketplace);

        return view('pages.marketplaceCreate', compact('marketplace'));
    }

    public function update(Request $request, Marketplace $marketplace)
    {
        $this->ensureOwner($marketplace);
        $data = $this->validatedData($request);
        $alamat = $data['alamat'] ?? null;
        unset($data['alamat']);

        if (empty($data['payment_methods'])) {
            $data['payment_methods'] = ['Transfer Bank', 'QRIS', 'COD'];
        }

        if ($request->hasFile('logo')) {
            $this->deleteLogo($marketplace);
        } else {
            unset($data['logo']);
        }

        $marketplace->update($data);

        if ($request->has('alamat') && Auth::check()) {
            Auth::user()->update(['alamat' => $alamat]);
        }

        return redirect()->route('dashboardMarketplace')->with('success', 'Marketplace berhasil diperbarui.');
    }

    public function destroy(Marketplace $marketplace)
    {
        $this->ensureOwner($marketplace);
        $this->deleteLogo($marketplace);
        $marketplace->delete();

        return redirect()->route('dashboardMarketplace')->with('success', 'Marketplace berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $validShippingMethods = ShippingCalculator::allMethods();

        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string|max:1000',
            'alamat' => 'nullable|string|max:1000',
            'payment_methods' => 'nullable|array',
            'payment_methods.*' => 'in:QRIS,DANA,GoPay,Transfer Bank,COD',
            'shipping_methods' => 'nullable|array',
            'shipping_methods.*' => 'in:' . implode(',', $validShippingMethods),
            'shipping_rates' => 'nullable|array',
            'shipping_rates.*' => 'nullable|array',
            'shipping_rates.*.same_city' => 'nullable|integer|min:' . ShippingCalculator::MIN_RATE . '|max:' . ShippingCalculator::MAX_RATE,
            'shipping_rates.*.same_province' => 'nullable|integer|min:' . ShippingCalculator::MIN_RATE . '|max:' . ShippingCalculator::MAX_RATE,
            'shipping_rates.*.inter_province' => 'nullable|integer|min:' . ShippingCalculator::MIN_RATE . '|max:' . ShippingCalculator::MAX_RATE,
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->has('shipping_methods') || $request->has('shipping_rates')) {
            $selectedMethods = $data['shipping_methods'] ?? [];
            if (empty($selectedMethods)) {
                $selectedMethods = [ShippingCalculator::METHOD_REGULAR];
            }

            $defaults = ShippingCalculator::defaultRates();
            $submittedRates = $data['shipping_rates'] ?? [];
            $normalizedRates = [];

            foreach ($defaults as $method => $zoneDefaults) {
                $normalizedRates[$method] = [];
                foreach ($zoneDefaults as $zone => $defaultCost) {
                    $rawVal = $submittedRates[$method][$zone] ?? null;
                    $normalizedRates[$method][$zone] = ($rawVal !== null && $rawVal !== '')
                        ? max(ShippingCalculator::MIN_RATE, min(ShippingCalculator::MAX_RATE, (int) $rawVal))
                        : $defaultCost;
                }
            }

            $data['shipping_config'] = [
                'methods' => array_values(array_unique($selectedMethods)),
                'rates' => $normalizedRates,
            ];
        }

        unset($data['shipping_methods'], $data['shipping_rates']);

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('marketplace_logos', 'public');
        }

        return $data;
    }

    private function deleteLogo(Marketplace $marketplace): void
    {
        if ($marketplace->logo && Storage::disk('public')->exists($marketplace->logo)) {
            Storage::disk('public')->delete($marketplace->logo);
        }
    }

    private function ensureOwner(Marketplace $marketplace): void
    {
        abort_unless($marketplace->id_user === Auth::id(), 403);
    }
}
