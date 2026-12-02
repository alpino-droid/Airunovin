<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Marketplace;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\Notification;
use App\Models\Provinsi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MarketplaceApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['user', 'marketplace'])
            ->where('status', 'diterima')
            ->where(function ($q) {
                $q->whereNull('id_marketplace')
                  ->orWhereHas('marketplace', fn ($mq) => $mq->where('status', 'diterima'));
            });

        if ($request->filled('province')) {
            $provVal = $request->input('province');
            if (is_numeric($provVal)) {
                $query->whereHas('user', fn ($userQuery) => $userQuery->where('id_provinsi', $provVal));
            } else {
                $query->whereHas('user', function ($userQuery) use ($provVal) {
                    $userQuery->where('id_provinsi', $provVal)
                              ->orWhereHas('provinsi', fn($pq) => $pq->where('provinsi', 'like', "%{$provVal}%"));
                });
            }
        }

        if ($request->filled('city')) {
            $query->where('lokasi', 'like', '%' . $request->string('city') . '%');
        }

        // Filter Unit
        if ($request->filled('unit') || $request->string('jenis') === 'unit') {
            $rawUnit = $request->string('unit') ?: 'all';
            if ($rawUnit === 'all') {
                $query->where(fn ($q) => $q->whereNotNull('unit')->where('unit', '!=', '')->orWhereHas('jenisProduct', fn ($jq) => $jq->where('nama', 'like', '%unit%')));
            } else {
                $normalized = strtolower(trim((string) $rawUnit));
                if (str_contains($normalized, 'shotgun') || str_contains($normalized, 'shootgun')) $normalized = 'shootgun';
                elseif (str_contains($normalized, 'machine') || str_contains($normalized, 'macine')) $normalized = 'macinegun';
                elseif (str_contains($normalized, 'sniper')) $normalized = 'sniper';
                elseif (str_contains($normalized, 'handgun') || str_contains($normalized, 'pistol')) $normalized = 'handgun';
                elseif (str_contains($normalized, 'rifle')) $normalized = 'rifle';

                $query->where(fn ($q) => $q->where('unit', $normalized)->orWhere('unit', 'like', "%{$rawUnit}%")->orWhere('nama', 'like', "%{$rawUnit}%"));
            }
        }

        // Filter Sparepart
        if ($request->filled('sparepart') || $request->string('jenis') === 'sparepart') {
            $partVal = $request->string('sparepart') ?: 'all';
            if ($partVal === 'all') {
                $query->where(fn ($q) => $q->whereNotNull('sparepart')->where('sparepart', '!=', '')->orWhereHas('jenisProduct', fn ($jq) => $jq->where('nama', 'like', '%sparepart%')));
            } else {
                $query->where(fn ($q) => $q->where('sparepart', 'like', "%{$partVal}%")->orWhere('nama', 'like', "%{$partVal}%"));
            }
        }

        // Filter Aksesoris
        if ($request->filled('aksesoris') || in_array($request->string('jenis'), ['aksesoris', 'accessories', 'Accessories'])) {
            $accVal = $request->string('aksesoris') ?: 'all';
            if ($accVal === 'all') {
                $query->where(fn ($q) => $q->whereNotNull('aksesoris')->where('aksesoris', '!=', '')->orWhereHas('jenisProduct', fn ($jq) => $jq->where('nama', 'like', '%aksesoris%')->orWhere('nama', 'like', '%accessories%')->orWhere('nama', 'like', '%perlengkapan%')));
            } else {
                $query->where(fn ($q) => $q->where('aksesoris', 'like', "%{$accVal}%")->orWhere('nama', 'like', "%{$accVal}%"));
            }
        }

        // Filter Merk
        if ($request->filled('merk') || $request->string('jenis') === 'merk') {
            $merkVal = $request->string('merk') ?: 'all';
            if ($merkVal !== 'all') {
                $query->where('merk', 'like', "%{$merkVal}%");
            } else {
                $query->whereNotNull('merk')->where('merk', '!=', '');
            }
        }

        if ($request->filled('q') || $request->filled('search')) {
            $keyword = trim((string) ($request->input('q') ?? $request->input('search')));
            $terms = array_filter(explode(' ', $keyword), fn($t) => strlen($t) >= 2);

            $query->where(function ($q) use ($keyword, $terms) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('merk', 'like', "%{$keyword}%")
                  ->orWhere('deskripsi', 'like', "%{$keyword}%")
                  ->orWhere('lokasi', 'like', "%{$keyword}%")
                  ->orWhere('unit', 'like', "%{$keyword}%")
                  ->orWhere('sparepart', 'like', "%{$keyword}%")
                  ->orWhere('aksesoris', 'like', "%{$keyword}%");

                foreach ($terms as $term) {
                    $q->orWhere('nama', 'like', "%{$term}%")
                      ->orWhere('merk', 'like', "%{$term}%")
                      ->orWhere('unit', 'like', "%{$term}%")
                      ->orWhere('sparepart', 'like', "%{$term}%")
                      ->orWhere('aksesoris', 'like', "%{$term}%");
                }
            });
        }

        switch ($request->query('sort')) {
            case 'price_asc':
                $query->orderBy('harga', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('harga', 'desc');
                break;
            case 'popular':
                $query->withCount('purchases')->orderBy('purchases_count', 'desc')->latest();
                break;
            default:
                $query->latest();
                break;
        }

        $products = $query->get()->map(function ($p) {
            $p->gambar_url = $p->gambar ? asset('storage/' . $p->gambar) : asset('img/balnkLogo.png');
            return $p;
        });

        // Toko/Marketplace yang cocok dengan kata kunci pencarian
        $searchKeyword = trim((string) ($request->input('q') ?? $request->input('search')));
        $matchingMarketplaces = $searchKeyword !== ''
            ? Marketplace::where('status', 'diterima')
                ->where(function ($mq) use ($searchKeyword) {
                    $mq->where('nama', 'like', "%{$searchKeyword}%")
                       ->orWhere('deskripsi', 'like', "%{$searchKeyword}%")
                       ->orWhereHas('user', function ($uq) use ($searchKeyword) {
                           $uq->where('nama', 'like', "%{$searchKeyword}%")
                              ->orWhereHas('kota', fn($kq) => $kq->where('kota', 'like', "%{$searchKeyword}%"));
                       });
                })
                ->with('user')
                ->withCount('products')
                ->take(4)
                ->get()
                ->map(function ($m) {
                    $m->logo_url = $m->logo_url ?? asset('img/balnkLogo.png');
                    return $m;
                })
            : [];

        $provinsi = Cache::remember('provinsi_list', 86400, fn() => Provinsi::orderBy('provinsi')->get());
        $cities = Cache::remember('marketplace_cities', 600, fn() => Product::where('status', 'diterima')->whereNotNull('lokasi')->distinct()->orderBy('lokasi')->pluck('lokasi'));
        $brands = Cache::remember('marketplace_brands', 600, fn() => Product::where('status', 'diterima')->whereNotNull('merk')->distinct()->orderBy('merk')->pluck('merk'));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'products'             => $products,
                'matchingMarketplaces' => $matchingMarketplaces,
                'provinsi'             => $provinsi,
                'cities'               => $cities,
                'brands'               => $brands,
            ]
        ]);
    }

    public function show($id)
    {
        $product = Product::with(['user', 'marketplace'])->findOrFail($id);
        $product->gambar_url = $product->gambar ? asset('storage/' . $product->gambar) : asset('img/balnkLogo.png');
        if ($product->marketplace) {
            $product->marketplace->logo_url = $product->marketplace->logo ? asset('storage/' . $product->marketplace->logo) : asset('img/balnkLogo.png');
        }

        // WhatsApp number cleanup
        $sellerPhone = $product->user?->phone ?? null;
        $cleanPhone = $sellerPhone ? preg_replace('/[^0-9]/', '', $sellerPhone) : null;
        if ($cleanPhone && str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }
        $product->clean_phone = $cleanPhone;

        // Similar products
        $similarProducts = Product::where('status', 'diterima')
            ->where('id', '!=', $product->id)
            ->when($product->id_jenis, fn ($q) => $q->where('id_jenis', $product->id_jenis))
            ->take(6)
            ->get();

        if ($similarProducts->count() < 4) {
            $fallback = Product::where('status', 'diterima')
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $similarProducts->pluck('id'))
                ->take(6 - $similarProducts->count())
                ->get();
            $similarProducts = $similarProducts->merge($fallback);
        }

        $similarProducts = $similarProducts->map(function ($p) {
            $p->gambar_url = $p->gambar ? asset('storage/' . $p->gambar) : asset('img/balnkLogo.png');
            return $p;
        });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'product'         => $product,
                'similarProducts' => $similarProducts,
            ]
        ]);
    }

    public function buy(Request $request, $id)
    {
        $user = $request->user();
        abort_unless($user, 401, 'Silakan login terlebih dahulu untuk melakukan pemesanan.');

        $product = Product::with(['user', 'marketplace'])->findOrFail($id);

        $sellerUserId = $product->id_user ?? ($product->marketplace?->id_user ?? null);
        if ($sellerUserId && (int)$sellerUserId === (int)$user->id) {
            abort(422, 'Anda tidak dapat membeli produk milik Anda sendiri.');
        }

        if ((int)$product->stok <= 0) {
            abort(422, 'Maaf, stok produk ini telah habis.');
        }

        $validated = $request->validate([
            'quantity'          => 'required|integer|min:1|max:' . (int) $product->stok,
            'delivery_method'   => 'nullable|string|max:150',
            'payment_method'    => 'nullable|string|max:100',
            'buyer_name'        => 'required|string|max:255',
            'buyer_phone'       => 'required|string|max:30',
            'buyer_address'     => 'nullable|string|max:1000',
            'buyer_provinsi_id' => 'nullable|integer|exists:provinsi,id',
            'buyer_kota_id'     => 'nullable|integer|exists:kota,id',
        ]);

        $qty = (int) $validated['quantity'];
        $sellerUser = $product->user ?? $product->marketplace?->user;
        $buyerProvId = isset($validated['buyer_provinsi_id'])
            ? (int) $validated['buyer_provinsi_id']
            : ($user->id_provinsi ? (int) $user->id_provinsi : null);
        $buyerCityId = isset($validated['buyer_kota_id'])
            ? (int) $validated['buyer_kota_id']
            : ($user->id_kota ? (int) $user->id_kota : null);

        $shippingConfig = \App\Services\ShippingCalculator::resolveMarketplaceConfig($product->marketplace);
        $deliveryMethod = $validated['delivery_method'] ?? ($shippingConfig['methods'][0] ?? \App\Services\ShippingCalculator::METHOD_REGULAR);

        $shippingResult = \App\Services\ShippingCalculator::calculate(
            $product->marketplace,
            $sellerUser,
            $deliveryMethod,
            $buyerProvId,
            $buyerCityId
        );

        $deliveryMethod = $shippingResult['method'];
        $deliveryCost = $shippingResult['cost'];
        $totalCost = ($qty * (int) $product->harga) + $deliveryCost;

        // Generate collision-free professional order code e.g. ORD-20261017-A9F2K (tanpa simbol # agar valid di API Midtrans)
        $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 5));

        $sellerStore = $product->marketplace->nama ?? null;
        $sellerUser = $product->user->nama ?? 'Penjual Airsoft';
        $sellerName = $sellerStore ?: $sellerUser;
        $sellerUserId = $product->id_user ?? ($product->marketplace?->id_user ?? null);

        // Ambil metode pembayaran yang sah dari marketplace pemilik produk
        $allowedPayments = $product->marketplace?->payment_methods ?? ['Transfer Bank', 'QRIS', 'COD'];
        if (is_string($allowedPayments)) {
            $allowedPayments = json_decode($allowedPayments, true) ?: ['Transfer Bank', 'QRIS', 'COD'];
        }

        $isCOD = str_contains(strtolower($deliveryMethod), 'cod') || str_contains(strtolower($deliveryMethod), 'ambil');

        if ($isCOD && !in_array('COD', $allowedPayments)) {
            abort(422, 'Metode pembayaran COD / Ambil di tempat tidak didukung oleh toko ini.');
        }

        $selectedPaymentMethod = $isCOD ? 'COD' : ($validated['payment_method'] ?? 'Transfer Bank');

        // Validasi bahwa metode yang dipilih pembeli diaktifkan oleh marketplace
        $normalizedAllowed = array_map('strtolower', $allowedPayments);
        if (!in_array(strtolower($selectedPaymentMethod), $normalizedAllowed)) {
            abort(422, 'Metode pembayaran ' . $selectedPaymentMethod . ' tidak diterima oleh toko ini. Metode yang tersedia: ' . implode(', ', $allowedPayments));
        }

        // Concurrency-safe inventory decrement & order creation
        $purchase = DB::transaction(function () use ($product, $qty, $user, $sellerUserId, $orderCode, $deliveryCost, $deliveryMethod, $selectedPaymentMethod) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            if ((int) $lockedProduct->stok < $qty) {
                abort(422, 'Maaf, stok produk tidak mencukupi untuk jumlah yang diminta.');
            }

            $lockedProduct->decrement('stok', $qty);

            return ProductPurchase::create([
                'id_user'           => $user->id,
                'id_seller'         => $sellerUserId,
                'id_product'        => $lockedProduct->id,
                'id_marketplace'    => $lockedProduct->id_marketplace,
                'order_code'        => $orderCode,
                'jumlah'            => $qty,
                'biaya_pengiriman'  => $deliveryCost,
                'metode_pengiriman' => $deliveryMethod,
                'metode_pembayaran' => $selectedPaymentMethod,
                'status'            => 'Menunggu diproses',
            ]);
        });

        if (!empty($validated['buyer_address']) && empty($user->alamat)) {
            $user->update(['alamat' => $validated['buyer_address']]);
        }

        // Generate Midtrans Snap Token jika Server Key sudah diisi di .env dan bukan COD
        $snapToken = null;
        $snapError = null;
        $midtransServerKey = config('midtrans.server_key');

        if (!empty($midtransServerKey) && $selectedPaymentMethod !== 'COD') {
            try {
                \Midtrans\Config::$serverKey = $midtransServerKey;
                \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production', false);
                \Midtrans\Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
                \Midtrans\Config::$is3ds = (bool) config('midtrans.is_3ds', true);

                $params = [
                    'transaction_details' => [
                        'order_id' => str_replace('#', '', $orderCode),
                        'gross_amount' => (int) $totalCost,
                    ],
                    'customer_details' => [
                        'first_name' => $validated['buyer_name'],
                        'email' => $user->email ?? 'pembeli@airunovin.com',
                        'phone' => $validated['buyer_phone'],
                        'billing_address' => [
                            'address' => $validated['buyer_address'] ?: 'Indonesia',
                        ],
                    ],
                    'item_details' => [
                        [
                            'id' => (string) $product->id,
                            'price' => (int) $product->harga,
                            'quantity' => $qty,
                            'name' => mb_substr($product->nama, 0, 50),
                        ],
                    ],
                ];

                $enabledPayments = match ($selectedPaymentMethod) {
                    'Transfer Bank' => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel', 'other_va'],
                    'QRIS'          => ['qris', 'gopay', 'shopeepay'],
                    'GoPay'         => ['gopay', 'qris'],
                    'DANA'          => ['qris', 'gopay', 'shopeepay'],
                    default         => null,
                };

                if (!empty($enabledPayments)) {
                    $params['enabled_payments'] = $enabledPayments;
                }

                if ($deliveryCost > 0) {
                    $params['item_details'][] = [
                        'id' => 'ONGKIR',
                        'price' => (int) $deliveryCost,
                        'quantity' => 1,
                        'name' => mb_substr('Ongkir: ' . ($validated['delivery_method'] ?? 'Ambil di lokasi penjual (COD)'), 0, 50),
                    ];
                }

                $snapToken = \Midtrans\Snap::getSnapToken($params);
                $purchase->update([
                    'snap_token' => $snapToken,
                    'status' => 'Menunggu Pembayaran',
                ]);
            } catch (\Throwable $midtransError) {
                \Illuminate\Support\Facades\Log::error('API Midtrans Snap Error: ' . $midtransError->getMessage());
            }
        }

        try {
            Notification::create([
                'id_user'  => $user->id,
                'title'    => 'Pembelian Berhasil',
                'message'  => 'Pesanan ' . $product->nama . ' (' . $orderCode . ') berhasil dicatat.',
                'type'     => 'Marketplace',
                'category' => 'buyer',
                'link'     => '/dashboard',
                'icon'     => 'bi-bag-check-fill',
            ]);

            if ($sellerUserId && $sellerUserId !== $user->id) {
                Notification::create([
                    'id_user'  => $sellerUserId,
                    'title'    => 'Pesanan Baru Masuk',
                    'message'  => $validated['buyer_name'] . ' memesan ' . $qty . ' unit ' . $product->nama . ' (' . $orderCode . ').',
                    'type'     => 'Marketplace',
                    'category' => 'seller',
                    'link'     => '/dashboard/marketplace',
                    'icon'     => 'bi-cart-check-fill',
                ]);
            }
        } catch (\Throwable $e) {
            // Notification table fallback
        }

        return response()->json([
            'status'      => 'success',
            'success'     => true,
            'message'     => 'Pesanan berhasil dibuat dan dicatat di dashboard!',
            'order_code'  => $orderCode,
            'purchase_id' => $purchase->id,
            'snap_token'  => $snapToken,
            'data'        => $purchase,
        ]);
    }
}
