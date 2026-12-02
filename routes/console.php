<?php

use App\Models\Notification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Command untuk menguji koneksi dan pengiriman SMTP Gmail
 */
Artisan::command('mail:test {to : Alamat email tujuan pengujian}', function (string $to) {
    $mailer = config('mail.default');
    $host = config('mail.mailers.smtp.host');
    $port = config('mail.mailers.smtp.port');
    $username = config('mail.mailers.smtp.username');

    if ($mailer === 'smtp' && (empty($username) || empty(config('mail.mailers.smtp.password')))) {
        $this->error('MAIL_USERNAME atau MAIL_PASSWORD belum diisi di file .env.');
        $this->line('Silakan isi alamat Gmail & 16 karakter App Password Google di .env, lalu jalankan: php artisan config:clear');
        return 1;
    }

    $this->info("Mengirim email uji coba ke {$to} melalui {$mailer} ({$host}:{$port})...");

    try {
        Mail::raw(
            "Halo!\n\nIni adalah email pengujian dari platform Airunovin.\nJika Anda menerima pesan ini, konfigurasi SMTP Gmail sudah aktif dan siap digunakan untuk Reset Password serta Verifikasi Email.\n\nWaktu kirim: " . now()->toDateTimeString(),
            function ($message) use ($to) {
                $message->to($to)->subject('Uji Konfigurasi SMTP - Airunovin');
            }
        );

        $this->info('Email uji coba berhasil dikirim! Silakan periksa kotak masuk / folder spam tujuan.');
        return 0;
    } catch (\Throwable $e) {
        $this->error('Gagal mengirim email: ' . $e->getMessage());
        return 1;
    }
})->purpose('Kirim email uji coba untuk memverifikasi konfigurasi SMTP');

/**
 * Command untuk menghapus notifikasi yang sudah dibaca lebih dari 1 minggu dari database
 */
Artisan::command('notifications:prune', function () {
    $deleted = Notification::pruneReadOlderThanOneWeek();
    $this->info("Berhasil menghapus {$deleted} notifikasi yang sudah dibaca lebih dari 1 minggu dari database.");
})->purpose('Hapus notifikasi yang sudah dibaca lebih dari 1 minggu dari database');

// Jadwalkan pembersihan otomatis setiap hari
Schedule::command('notifications:prune')->daily();
Schedule::command('model:prune', ['--model' => [Notification::class]])->daily();
