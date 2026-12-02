<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\ProductPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentCallbackController extends Controller
{
    /**
     * Webhook Callback Handler untuk Notifikasi Midtrans
     */
    public function handle(Request $request)
    {
        $serverKey = config('midtrans.server_key');

        if (empty($serverKey)) {
            Log::warning('Midtrans Callback: Server Key belum dikonfigurasi di .env');
            return response()->json(['message' => 'Server key not configured'], 500);
        }

        $orderId = $request->order_id;
        $statusCode = $request->status_code;
        $grossAmount = $request->gross_amount;
        $signatureKey = $request->signature_key;

        // Validasi Signature Key Kriptografis dari Midtrans
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if ($signatureKey !== $expectedSignature) {
            Log::error("Midtrans Callback: Invalid signature for Order {$orderId}");
            return response()->json(['message' => 'Invalid signature key'], 403);
        }

        $purchase = ProductPurchase::where('order_code', $orderId)->first();

        if (!$purchase) {
            Log::error("Midtrans Callback: Order {$orderId} tidak ditemukan di database");
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Validasi apakah nominal callback sesuai dengan total_harga di database
        $expectedAmount = (int) $purchase->total_harga;
        $paidAmount = (int) round((float) $grossAmount);
        if ($expectedAmount !== $paidAmount) {
            Log::critical("Midtrans Callback: Nominal mismatch untuk Order {$orderId}! Expected: {$expectedAmount}, Received: {$paidAmount}");
            return response()->json(['message' => 'Gross amount mismatch'], 400);
        }

        $transactionStatus = $request->transaction_status;
        $paymentType = $request->payment_type ?? 'Midtrans';
        $fraudStatus = $request->fraud_status ?? 'accept';

        Log::info("Midtrans Callback diterima untuk Order {$orderId}: Status={$transactionStatus}, Type={$paymentType}");

        self::applyTransactionStatus(
            $purchase,
            (string) $transactionStatus,
            (string) $paymentType,
            (string) $fraudStatus,
            $request->transaction_id
        );

        return response()->json(['status' => 'success', 'message' => 'Notification processed successfully']);
    }

    /**
     * Terapkan status transaksi Midtrans secara idempoten (digunakan oleh Webhook maupun Sync Status)
     */
    public static function applyTransactionStatus(
        ProductPurchase $purchase,
        string $transactionStatus,
        string $paymentType = 'Midtrans',
        string $fraudStatus = 'accept',
        ?string $transactionId = null
    ): void {
        // Evaluasi Status Transaksi
        if ($transactionStatus === 'capture') {
            if ($fraudStatus === 'challenge') {
                $purchase->update([
                    'status'         => 'Menunggu Konfirmasi',
                    'payment_type'   => $paymentType,
                    'transaction_id' => $transactionId,
                ]);
            } elseif ($fraudStatus === 'accept') {
                self::markAsPaid($purchase, $paymentType, $transactionId);
            }
        } elseif ($transactionStatus === 'settlement') {
            // Pembayaran Lunas (QRIS, VA, E-Wallet, Kartu Kredit)
            self::markAsPaid($purchase, $paymentType, $transactionId);
        } elseif ($transactionStatus === 'pending') {
            $currentStatus = strtolower(trim($purchase->status ?? ''));
            // Jangan timpa jika pesanan sudah diproses atau dibatalkan
            if (!in_array($currentStatus, ['diproses', 'proses', 'siap diambil', 'dikirim', 'selesai', 'success', 'dibatalkan'])) {
                $purchase->update([
                    'status'         => 'Menunggu Pembayaran',
                    'payment_type'   => $paymentType,
                    'transaction_id' => $transactionId,
                ]);
            }
        } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'])) {
            // Pembayaran Gagal / Kadaluwarsa / Dibatalkan
            $currentStatus = strtolower(trim($purchase->status ?? ''));
            // Hanya batalkan jika pesanan memang belum dibayar / belum diproses
            if (!in_array($currentStatus, ['diproses', 'proses', 'siap diambil', 'dikirim', 'selesai', 'success', 'dibatalkan'])) {
                $alasan = match ($transactionStatus) {
                    'expire' => 'Pembayaran kadaluwarsa (batas waktu pembayaran berakhir).',
                    'deny'   => 'Pembayaran ditolak oleh penyedia pembayaran / bank.',
                    'cancel' => 'Pembayaran dibatalkan di portal Midtrans.',
                    default  => 'Pembayaran gagal via Midtrans (' . $transactionStatus . ').',
                };

                $purchase->update([
                    'status'          => 'Dibatalkan',
                    'transaction_id'  => $transactionId,
                    'alasan_batal'    => $alasan,
                    'dibatalkan_oleh' => 'system',
                ]);

                // Kembalikan stok produk jika transaksi dibatalkan
                if ($purchase->product) {
                    $purchase->product->increment('stok', $purchase->jumlah);
                }
            }
        }
    }

    /**
     * Tandai pesanan sebagai lunas dan kirim notifikasi
     */
    private static function markAsPaid(ProductPurchase $purchase, string $paymentType, ?string $transactionId): void
    {
        $currentStatus = strtolower(trim($purchase->status ?? ''));
        $alreadyAdvanced = in_array($currentStatus, ['diproses', 'proses', 'siap diambil', 'dikirim', 'selesai', 'success']);

        $updateData = [
            'metode_pembayaran' => 'Midtrans (' . strtoupper($paymentType) . ')',
            'payment_type'      => $paymentType,
            'transaction_id'    => $transactionId,
            'paid_at'           => $purchase->paid_at ?? now(),
        ];

        // Jangan downgrade status jika penjual sudah memproses atau mengirim barang
        if (!$alreadyAdvanced) {
            $updateData['status'] = 'Diproses';
        }

        $purchase->update($updateData);

        // Jangan kirim notifikasi berulang jika webhook retry terjadi
        if ($alreadyAdvanced) {
            return;
        }

        try {
            // Notifikasi ke Pembeli
            Notification::create([
                'id_user'  => $purchase->id_user,
                'title'    => 'Pembayaran Berhasil Diterima',
                'message'  => "Pembayaran untuk pesanan {$purchase->order_code} telah diverifikasi via {$paymentType}. Pesanan kini sedang diproses penjual.",
                'type'     => 'Marketplace',
                'category' => 'buyer',
                'link'     => route('dashboard'),
                'icon'     => 'bi-patch-check-fill',
            ]);

            // Notifikasi ke Penjual
            $sellerId = $purchase->id_seller ?? ($purchase->product?->id_user ?? null);
            if ($sellerId) {
                Notification::create([
                    'id_user'  => $sellerId,
                    'title'    => 'Pesanan Lunas Siap Dikirim',
                    'message'  => "Pesanan {$purchase->order_code} telah dibayar lunas. Silakan siapkan dan kirimkan barang ke pembeli.",
                    'type'     => 'Marketplace',
                    'category' => 'seller',
                    'link'     => route('dashboardMarketplace'),
                    'icon'     => 'bi-box-seam-fill',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal membuat notifikasi payment callback: ' . $e->getMessage());
        }
    }
}
