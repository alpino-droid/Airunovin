<?php

namespace App\Http\Controllers;

use App\Models\Marketplace;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\Notification;
use App\Models\Provinsi;
use App\Models\Kota;
use App\Services\ShippingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function create()
    {
        $marketplaces = Marketplace::where('id_user', Auth::id())->orderBy('nama')->get();
        $marketplace = $marketplaces->first();

        return view('pages.productCreate', compact('marketplaces', 'marketplace'));
    }

    public function isiMarketplace(Product $product)
    {
        // Cegah akses jika status belum disetujui (kecuali pemilik atau admin)
        if ($product->status !== 'diterima') {
            if (!Auth::check() || (Auth::id() !== $product->id_user && !Auth::user()->isAdmin())) {
                abort(404, 'Produk belum disetujui atau tidak tersedia.');
            }
        }

        $product->load(['user.provinsi', 'user.kota', 'marketplace.user']);

        // Ambil produk serupa berdasarkan kategori/jenis yang sudah disetujui
        $products = Product::where('status', 'diterima')
            ->where('id', '!=', $product->id)
            ->when($product->id_jenis, fn ($q) => $q->where('id_jenis', $product->id_jenis))
            ->take(6)
            ->get();

        if ($products->count() < 4) {
            $fallback = Product::where('status', 'diterima')
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $products->pluck('id'))
                ->take(6 - $products->count())
                ->get();
            $products = $products->merge($fallback);
        }

        $provinsi = Provinsi::orderBy('provinsi')->get();
        $allKota = Kota::orderBy('kota')->get();
        $shippingConfig = ShippingCalculator::resolveMarketplaceConfig($product->marketplace);

        return view('pages.isiMarketplace', compact('product', 'products', 'provinsi', 'allKota', 'shippingConfig'));
    }

    public function store(Request $request)
    {
        $marketplace = Marketplace::where('id_user', Auth::id())->first();
        if (!$marketplace) {
            return redirect()->route('dashboardMarketplace')
                ->with('error', 'Buat marketplace terlebih dahulu sebelum menambahkan produk.');
        }

        $data = $this->validatedData($request);

        Product::create($data + [
            'id_user' => Auth::id(),
            'id_marketplace' => $marketplace->id,
        ]);

        return redirect()->route('dashboardMarketplace')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $product = $this->ownedProduct($product);
        $marketplaces = Marketplace::where('id_user', Auth::id())->orderBy('nama')->get();
        $marketplace = $marketplaces->first();

        return view('pages.productCreate', compact('product', 'marketplaces', 'marketplace'));
    }

    public function update(Request $request, Product $product)
    {
        $product = $this->ownedProduct($product);
        $marketplace = Marketplace::where('id_user', Auth::id())->firstOrFail();
        $data = $this->validatedData($request);

        if (!$request->hasFile('gambar')) {
            unset($data['id_gambar']);
        } else {
            $this->deleteImage($product);
        }

        $product->update($data + [
            'id_user' => Auth::id(),
            'id_marketplace' => $marketplace->id,
        ]);

        return redirect()->route('dashboardMarketplace')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $product = $this->ownedProduct($product);
        $this->deleteImage($product);
        $product->delete();

        return redirect()->route('dashboardMarketplace')->with('success', 'Produk berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'id_marketplace' => 'nullable|integer|exists:marketplaces,id',
            'nama' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'merk' => 'required|string|max:255',
            'unit' => 'nullable|in:rifle,shootgun,macinegun,sniper,handgun',
            'sparepart' => 'nullable|string|max:255',
            'aksesoris' => 'nullable|string|max:255',
            'kondisi' => 'required|string|max:100',
            'stok' => 'required|integer|min:0',
            'deskripsi' => 'nullable|string|max:1000',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data['unit'] = $data['unit'] ?? null;
        $data['sparepart'] = $data['sparepart'] ?? null;
        $data['aksesoris'] = $data['aksesoris'] ?? null;

        $jenisName = $data['unit'] ? 'Unit' : ($data['sparepart'] ? 'Sparepart' : ($data['aksesoris'] ? 'Aksesoris' : $data['merk']));
        $data['id_jenis'] = Product::resolveJenisId($jenisName);

        unset($data['gambar']);
        if ($request->hasFile('gambar')) {
            $path = $request->file('gambar')->store('Product', 'public');
            $data['id_gambar'] = Product::createGambarId($path);
        }

        return $data;
    }

    private function ownedMarketplace(int $id): Marketplace
    {
        return Marketplace::whereKey($id)->where('id_user', Auth::id())->firstOrFail();
    }

    private function ownedProduct(Product $product): Product
    {
        abort_unless($product->id_user === Auth::id(), 403);

        return $product;
    }

    private function deleteImage(Product $product): void
    {
        $product->deleteGambarFileAndRecord();
    }

    public function buy(Request $request, Product $product)
    {
        abort_unless(Auth::check(), 401, 'Silakan login terlebih dahulu untuk melakukan pemesanan.');

        $sellerUserId = $product->id_user ?? ($product->marketplace?->id_user ?? null);
        if ($sellerUserId && (int)$sellerUserId === (int)Auth::id()) {
            abort(422, 'Anda tidak dapat membeli produk milik Anda sendiri.');
        }

        if ((int)$product->stok <= 0) {
            abort(422, 'Maaf, stok produk ini telah habis.');
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:' . (int) $product->stok,
            'delivery_method' => 'nullable|string|max:150',
            'payment_method' => 'nullable|string|max:100',
            'buyer_name' => 'required|string|max:255',
            'buyer_phone' => 'required|string|max:30',
            'buyer_address' => 'nullable|string|max:1000',
            'buyer_provinsi_id' => 'nullable|integer|exists:provinsi,id',
            'buyer_kota_id' => 'nullable|integer|exists:kota,id',
        ]);

        $qty = (int) $validated['quantity'];
        $product->loadMissing(['user', 'marketplace.user']);

        $sellerUser = $product->user ?? $product->marketplace?->user;
        $buyerProvId = isset($validated['buyer_provinsi_id'])
            ? (int) $validated['buyer_provinsi_id']
            : (Auth::user()->id_provinsi ? (int) Auth::user()->id_provinsi : null);
        $buyerCityId = isset($validated['buyer_kota_id'])
            ? (int) $validated['buyer_kota_id']
            : (Auth::user()->id_kota ? (int) Auth::user()->id_kota : null);

        $shippingConfig = ShippingCalculator::resolveMarketplaceConfig($product->marketplace);
        $deliveryMethod = $validated['delivery_method'] ?? ($shippingConfig['methods'][0] ?? ShippingCalculator::METHOD_REGULAR);

        // Backend selalu menghitung ulang ongkir dari data toko + lokasi penjual & pembeli (abaikan delivery_cost dari client)
        $shippingResult = ShippingCalculator::calculate(
            $product->marketplace,
            $sellerUser,
            $deliveryMethod,
            $buyerProvId,
            $buyerCityId
        );

        $deliveryMethod = $shippingResult['method'];
        $deliveryCost = $shippingResult['cost'];
        $totalCost = ($qty * (int) $product->harga) + $deliveryCost;

        // Generate unique collision-free order code e.g. ORD-20261017-A9F2K (tanpa simbol # agar valid di API Midtrans)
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
        $purchase = DB::transaction(function () use ($product, $qty, $validated, $deliveryCost, $totalCost, $orderCode, $sellerUserId, $deliveryMethod, $selectedPaymentMethod) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            if ((int) $lockedProduct->stok < $qty) {
                abort(422, 'Maaf, stok produk tidak mencukupi untuk jumlah yang diminta.');
            }

            $lockedProduct->decrement('stok', $qty);

            return ProductPurchase::create([
                'id_user' => Auth::id(),
                'id_seller' => $sellerUserId,
                'id_product' => $lockedProduct->id,
                'id_marketplace' => $lockedProduct->id_marketplace,
                'order_code' => $orderCode,
                'jumlah' => $qty,
                'biaya_pengiriman' => $deliveryCost,
                'metode_pengiriman' => $deliveryMethod,
                'metode_pembayaran' => $selectedPaymentMethod,
                'status' => 'Menunggu diproses',
            ]);
        });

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
                        'email' => Auth::user()->email ?? 'pembeli@airunovin.com',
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
                    'expiry' => [
                        'start_time' => date("Y-m-d H:i:s O"),
                        'unit' => 'day',
                        'duration' => 1,
                    ],
                ];

                // Sinkronisasi jenis pembayaran yang dipilih ke channel Midtrans Snap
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
                        'name' => mb_substr('Ongkir: ' . $deliveryMethod, 0, 50),
                    ];
                }

                $snapToken = \Midtrans\Snap::getSnapToken($params);
                $purchase->update([
                    'snap_token' => $snapToken,
                    'status' => 'Menunggu Pembayaran',
                ]);
            } catch (\Throwable $midtransError) {
                $snapError = $midtransError->getMessage();
                \Illuminate\Support\Facades\Log::error('Midtrans Snap Error: ' . $snapError);
            }
        }

        try {
            Notification::create([
                'id_user' => Auth::id(),
                'title' => 'Pembelian Berhasil',
                'message' => 'Pesanan ' . $product->nama . ' (' . $orderCode . ') berhasil dicatat.',
                'type' => 'Marketplace',
                'category' => 'buyer',
                'link' => route('dashboard'),
                'icon' => 'bi-bag-check-fill',
            ]);

            if ($product->id_user && $product->id_user !== Auth::id()) {
                Notification::create([
                    'id_user' => $product->id_user,
                    'title' => 'Pesanan Baru Masuk',
                    'message' => $validated['buyer_name'] . ' memesan ' . $qty . ' unit ' . $product->nama . ' (' . $orderCode . ').',
                    'type' => 'Marketplace',
                    'category' => 'seller',
                    'link' => route('dashboardMarketplace'),
                    'icon' => 'bi-cart-check-fill',
                ]);
            }
        } catch (\Throwable $e) {
            // Notification table fallback
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat dan dicatat di dashboard!',
            'order_code' => $orderCode,
            'purchase_id' => $purchase->id,
            'snap_token' => $snapToken,
            'snap_error' => $snapError,
        ]);
    }

    public function updateOrderStatus(Request $request, ProductPurchase $purchase)
    {
        $isAdmin = Auth::check() && Auth::user()->isAdmin();
        $isBuyer = ($purchase->id_user === Auth::id());
        $isSeller = ($purchase->id_seller === Auth::id())
            || ($purchase->product && $purchase->product->id_user === Auth::id())
            || ($purchase->marketplace && $purchase->marketplace->id_user === Auth::id());

        abort_unless($isBuyer || $isSeller || $isAdmin, 403, 'Anda tidak memiliki hak akses untuk mengubah status pesanan ini.');

        $validated = $request->validate([
            'status' => 'required|in:Menunggu diproses,Diproses,Siap diambil,Dikirim,Selesai,Dibatalkan',
            'alasan_batal' => 'nullable|string|max:500',
            'nama_kurir' => 'nullable|string|max:100',
            'nomor_resi' => 'nullable|string|max:100',
            'estimasi_pengiriman' => 'nullable|string|max:100',
            'catatan_penjual' => 'nullable|string|max:1000',
        ]);

        $previousStatus = $purchase->status;
        $status = $validated['status'];
        $cleanPrev = strtolower(trim($previousStatus ?? ''));

        // ================= ROLE-BASED STATE MACHINE VALIDATION =================
        if (!$isAdmin) {
            if ($isBuyer && !$isSeller) {
                // PEMBELI:
                if ($status === 'Dibatalkan') {
                    if (in_array($cleanPrev, ['dikirim', 'siap diambil', 'selesai', 'success'])) {
                        return back()->with('error', 'Pesanan yang sedang dikirim atau sudah selesai tidak dapat dibatalkan.');
                    }
                } elseif ($status === 'Selesai') {
                    if (!in_array($cleanPrev, ['dikirim', 'siap diambil'])) {
                        return back()->with('error', 'Konfirmasi pesanan diterima hanya dapat dilakukan setelah penjual mengirimkan barang atau menandainya siap diambil.');
                    }
                } else {
                    return back()->with('error', 'Pembeli hanya berwenang untuk membatalkan pesanan atau mengonfirmasi penerimaan barang (Selesai).');
                }
            } elseif ($isSeller && !$isBuyer) {
                // PENJUAL:
                if ($status === 'Selesai') {
                    return back()->with('error', 'Status Selesai hanya dapat dikonfirmasi oleh pembeli setelah barang sampai dan diterima.');
                }
                if ($status === 'Dibatalkan') {
                    if (in_array($cleanPrev, ['dikirim', 'siap diambil', 'selesai', 'success'])) {
                        return back()->with('error', 'Pesanan yang sudah dikirimkan tidak dapat dibatalkan.');
                    }
                }
            }
        }

        $updateData = ['status' => $status];

        if ($status === 'Dibatalkan' && $previousStatus !== 'Dibatalkan') {
            if ($purchase->product) {
                $purchase->product->increment('stok', $purchase->jumlah);
            }
            $updateData['alasan_batal'] = $validated['alasan_batal'] ?? $request->input('catatan_penjual') ?? 'Dibatalkan oleh ' . ($isBuyer ? 'pembeli' : ($isSeller ? 'penjual' : 'admin'));
            $updateData['dibatalkan_oleh'] = $isBuyer ? 'buyer' : ($isSeller ? 'seller' : 'admin');

            // Jika pesanan sudah dibayar via Midtrans / memiliki paid_at, tandai menunggu refund
            if (!empty($purchase->paid_at) || str_contains(strtolower($purchase->metode_pembayaran ?? ''), 'midtrans')) {
                $updateData['refund_status'] = 'menunggu_refund';
            }
        } elseif ($previousStatus === 'Dibatalkan' && $status !== 'Dibatalkan') {
            if ($purchase->product && $purchase->product->stok >= $purchase->jumlah) {
                $purchase->product->decrement('stok', $purchase->jumlah);
            }
        }

        // ================= ESCROW RELEASE KETIKA SELESAI =================
        if ($status === 'Selesai' && !$purchase->is_escrow_released) {
            $isCod = strtoupper($purchase->metode_pembayaran ?? '') === 'COD'
                || str_contains(strtolower($purchase->metode_pengiriman ?? ''), 'cod');

            // Dana escrow hanya diteruskan ke saldo toko jika pembayaran melalui platform (bukan COD tunai langsung)
            if (!$isCod) {
                $marketplace = $purchase->marketplace ?? ($purchase->product?->marketplace ?? null);
                if ($marketplace) {
                    $marketplace->increment('saldo', $purchase->total_harga);
                }
            }
            $updateData['is_escrow_released'] = true;
        }

        if ($request->has('nama_kurir')) {
            $updateData['nama_kurir'] = $request->input('nama_kurir');
        }
        if ($request->has('nomor_resi')) {
            $updateData['nomor_resi'] = $request->input('nomor_resi');
        }
        if ($request->has('estimasi_pengiriman')) {
            $updateData['estimasi_pengiriman'] = $request->input('estimasi_pengiriman');
        }
        if ($request->has('catatan_penjual')) {
            $updateData['catatan_penjual'] = $request->input('catatan_penjual');
        }

        $purchase->update($updateData);

        try {
            $sellerId = $purchase->id_seller ?? ($purchase->product?->id_user ?? null);
            $targetUserId = $isBuyer ? $sellerId : $purchase->id_user;

            if ($targetUserId && $targetUserId !== Auth::id()) {
                $notifMsg = 'Pesanan ' . ($purchase->nama_produk ?? 'produk') . ' (' . $purchase->order_code . ') statusnya kini: ' . $status . '.';
                if (!empty($updateData['nomor_resi'])) {
                    $notifMsg .= ' Resi: ' . $updateData['nomor_resi'] . '.';
                }
                if (!empty($updateData['catatan_penjual'])) {
                    $notifMsg .= ' Pesan: ' . \Illuminate\Support\Str::limit($updateData['catatan_penjual'], 80);
                }

                Notification::create([
                    'id_user' => $targetUserId,
                    'title' => 'Update Pesanan: ' . $purchase->order_code,
                    'message' => $notifMsg,
                    'type' => 'Marketplace',
                    'category' => $isBuyer ? 'seller' : 'buyer',
                    'link' => $isBuyer ? route('marketplace.orders') : route('dashboard'),
                    'icon' => match ($status) {
                        'Selesai' => 'bi-check-circle-fill',
                        'Dikirim', 'Siap diambil' => 'bi-truck',
                        'Dibatalkan' => 'bi-x-circle-fill',
                        default => 'bi-info-circle-fill',
                    },
                ]);
            }
        } catch (\Throwable $e) {
            // Notification table fallback
        }

        return back()->with('success', 'Status & info pesanan ' . $purchase->order_code . ' berhasil diperbarui.');
    }

    /**
     * Endpoint web untuk pembeli melanjutkan pembayaran pesanan via Midtrans
     */
    public function continuePayment(ProductPurchase $purchase)
    {
        abort_unless($purchase->id_user === Auth::id(), 403, 'Hanya pembeli yang dapat melanjutkan pembayaran pesanan ini.');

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
                'message' => 'Pesanan ini menggunakan metode COD / Pembayaran Langsung.',
            ]);
        }

        try {
            \Midtrans\Config::$serverKey = $midtransServerKey;
            \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production', false);
            \Midtrans\Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
            \Midtrans\Config::$is3ds = (bool) config('midtrans.is_3ds', true);

            $orderCodeClean = str_replace('#', '', $purchase->order_code);
            $totalCost = (int) $purchase->total_harga;
            $user = Auth::user();

            $params = [
                'transaction_details' => [
                    'order_id'     => $orderCodeClean,
                    'gross_amount' => $totalCost,
                ],
                'customer_details' => [
                    'first_name' => $purchase->nama_pembeli ?: ($user->nama ?: 'Pembeli'),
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
                'expiry' => [
                    'start_time' => date("Y-m-d H:i:s O"),
                    'unit'       => 'day',
                    'duration'   => 1,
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
            \Illuminate\Support\Facades\Log::error('Continue Payment Web Midtrans Error: ' . $err->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungkan ke payment gateway Midtrans: ' . $err->getMessage(),
            ], 500);
        }
    }

    /**
     * Sinkronisasi real-time status pembayaran langsung ke Midtrans API (server-to-server).
     * Bekerja baik di localhost maupun saat deployment sebagai pelengkap webhook /midtrans/callback.
     */
    public function syncPaymentStatus(ProductPurchase $purchase)
    {
        $isAuthorized = Auth::check() && (
            $purchase->id_user === Auth::id()
            || $purchase->id_seller === Auth::id()
            || Auth::user()->isAdmin()
        );
        abort_unless($isAuthorized, 403, 'Anda tidak berwenang memeriksa status pembayaran pesanan ini.');

        $isCod = strtoupper($purchase->metode_pembayaran ?? '') === 'COD'
            || str_contains(strtolower($purchase->metode_pengiriman ?? ''), 'cod');

        if ($isCod) {
            return response()->json([
                'status'       => 'info',
                'order_status' => $purchase->status,
                'paid'         => false,
                'message'      => 'Pesanan ini menggunakan metode COD.',
            ]);
        }

        $midtransServerKey = config('midtrans.server_key');
        if (empty($midtransServerKey)) {
            return response()->json([
                'status'       => 'error',
                'order_status' => $purchase->status,
                'message'      => 'Midtrans Server Key belum dikonfigurasi.',
            ], 500);
        }

        try {
            \Midtrans\Config::$serverKey = $midtransServerKey;
            \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production', false);
            \Midtrans\Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
            \Midtrans\Config::$is3ds = (bool) config('midtrans.is_3ds', true);

            $orderCodeClean = str_replace('#', '', $purchase->order_code);
            $midtransStatus = (object) \Midtrans\Transaction::status($orderCodeClean);

            $expectedAmount = (int) $purchase->total_harga;
            $paidAmount = isset($midtransStatus->gross_amount) ? (int) round((float) $midtransStatus->gross_amount) : $expectedAmount;
            if ($expectedAmount !== $paidAmount) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Nominal transaksi Midtrans tidak sesuai dengan total pesanan.',
                ], 400);
            }

            $transactionStatus = (string) ($midtransStatus->transaction_status ?? 'pending');
            $paymentType = (string) ($midtransStatus->payment_type ?? 'Midtrans');
            $fraudStatus = (string) ($midtransStatus->fraud_status ?? 'accept');
            $transactionId = isset($midtransStatus->transaction_id) ? (string) $midtransStatus->transaction_id : null;

            PaymentCallbackController::applyTransactionStatus(
                $purchase,
                $transactionStatus,
                $paymentType,
                $fraudStatus,
                $transactionId
            );

            $purchase->refresh();

            return response()->json([
                'status'             => 'success',
                'transaction_status' => $transactionStatus,
                'order_status'       => $purchase->status,
                'paid'               => !empty($purchase->paid_at),
                'message'            => !empty($purchase->paid_at)
                    ? 'Pembayaran berhasil diverifikasi via Midtrans!'
                    : 'Status pembayaran saat ini: ' . $purchase->status,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Midtrans Sync Status Info for ' . $purchase->order_code . ': ' . $e->getMessage());
            return response()->json([
                'status'       => 'pending',
                'order_status' => $purchase->status,
                'paid'         => !empty($purchase->paid_at),
                'message'      => 'Transaksi belum diselesaikan di Midtrans. Silakan klik "Bayar Sekarang" untuk melanjutkan.',
            ]);
        }
    }
}
