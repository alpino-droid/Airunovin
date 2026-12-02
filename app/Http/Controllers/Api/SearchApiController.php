<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\Marketplace;
use App\Models\Product;
use App\Models\event;
use App\Models\Forum;
use Illuminate\Http\Request;

class SearchApiController extends Controller
{
    /**
     * Endpoint saran live search (AJAX preview untuk navbar/search bar)
     */
    public function searchSuggest(Request $request)
    {
        $q = trim((string) ($request->input('q') ?? ''));
        if (strlen($q) < 2) {
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'events'   => [],
                    'clubs'    => [],
                    'products' => [],
                ]
            ]);
        }

        $events = event::with('kota')
            ->where('status', 'diterima')
            ->where(function ($query) use ($q) {
                $query->where('nama', 'like', "%{$q}%")
                      ->orWhereHas('kota', fn($kq) => $kq->where('kota', 'like', "%{$q}%"));
            })
            ->take(3)
            ->get(['id', 'nama', 'id_kota', 'tanggal'])
            ->map(fn($e) => [
                'id'    => $e->id,
                'type'  => 'event',
                'title' => $e->nama,
                'sub'   => ($e->kota ? (string) $e->kota : '-') . ($e->tanggal ? ' • ' . $e->tanggal->format('d M Y') : ''),
                'url'   => '/event/' . $e->id,
                'icon'  => 'bi-calendar-event'
            ]);

        $clubs = Club::where('status', 'diterima')
            ->where(function ($query) use ($q) {
                $query->where('nama', 'like', "%{$q}%")
                      ->orWhere('city', 'like', "%{$q}%");
            })
            ->take(3)
            ->get(['id', 'nama', 'city', 'induk_organisasi'])
            ->map(fn($c) => [
                'id'    => $c->id,
                'type'  => 'club',
                'title' => $c->nama,
                'sub'   => $c->city . ' • ' . $c->induk_organisasi,
                'url'   => '/club/' . $c->id,
                'icon'  => 'bi-shield-shaded'
            ]);

        $products = Product::where('status', 'diterima')
            ->where(function ($query) use ($q) {
                $query->where('nama', 'like', "%{$q}%")
                      ->orWhere('merk', 'like', "%{$q}%");
            })
            ->take(3)
            ->get(['id', 'nama', 'harga', 'merk'])
            ->map(fn($p) => [
                'id'    => $p->id,
                'type'  => 'product',
                'title' => $p->nama,
                'sub'   => 'Rp ' . number_format($p->harga, 0, ',', '.') . ' • ' . $p->merk,
                'url'   => '/marketplace/' . $p->id,
                'icon'  => 'bi-box-seam'
            ]);

        $forums = Forum::where(function ($query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                      ->orWhere('content', 'like', "%{$q}%");
            })
            ->take(3)
            ->get(['id', 'title', 'category'])
            ->map(fn($f) => [
                'id'    => $f->id,
                'type'  => 'forum',
                'title' => $f->title,
                'sub'   => 'Forum • ' . ucfirst($f->category),
                'url'   => '/forum?q=' . urlencode($f->title),
                'icon'  => 'bi-chat-square-dots'
            ]);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'events'   => $events,
                'clubs'    => $clubs,
                'products' => $products,
                'forums'   => $forums,
            ]
        ]);
    }

    /**
     * Endpoint routing pintar pencarian global
     */
    public function globalSearch(Request $request)
    {
        $q = trim((string) ($request->input('q') ?? $request->input('search') ?? ''));

        if (empty($q)) {
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'target' => 'event',
                    'query'  => '',
                    'url'    => '/event'
                ]
            ]);
        }

        $lower = strtolower($q);

        // 1. Kamus Kata Kunci Niat (Explicit Intent Keywords)
        $eventKeywords = [
            'event', 'acara', 'turnamen', 'tournament', 'lomba', 'kompetisi', 'competition',
            'cup', 'championship', 'tanding', 'skirmish', 'milsim', 'gathering', 'gath',
            'jadwal', 'tiket', 'htm', 'walikota', 'bupati', 'gubernur', 'challenge', 'piala'
        ];

        $clubKeywords = [
            'club', 'klub', 'komunitas', 'community', 'team', 'tim', 'squad', 'regiment',
            'divisi', 'batalyon', 'roster', 'organisasi', 'fai', 'porgasi', 'inassoc', 'inasoc',
            'airsofter', 'anggota', 'member', 'brotherhood', 'troops', 'troopers'
        ];

        $marketKeywords = [
            'produk', 'product', 'marketplace', 'market', 'toko', 'shop', 'store', 'seller',
            'beli', 'jual', 'harga', 'stok', 'unit', 'sparepart', 'part', 'aksesoris', 'aksesori',
            'kondisi', 'baru', 'bekas', 'second', 'rifle', 'shootgun', 'shotgun', 'macinegun',
            'machinegun', 'sniper', 'handgun', 'pistol', 'aeg', 'gbb', 'gbbr', 'spring', 'co2',
            'inbar', 'gearbox', 'hopup', 'hop up', 'scope', 'red dot', 'vest', 'mag', 'magazine',
            'bb', 'patch', 'tactical', 'helm', 'kacamata', 'goggle', 'holster', 'sling'
        ];

        $eventScore = 0;
        $clubScore = 0;
        $marketScore = 0;

        foreach ($eventKeywords as $kw) {
            if (preg_match('/\b' . preg_quote($kw, '/') . '\b/i', $lower)) {
                $eventScore += 100;
            }
        }

        foreach ($clubKeywords as $kw) {
            if (preg_match('/\b' . preg_quote($kw, '/') . '\b/i', $lower)) {
                $clubScore += 100;
            }
        }

        foreach ($marketKeywords as $kw) {
            if (preg_match('/\b' . preg_quote($kw, '/') . '\b/i', $lower)) {
                $marketScore += 100;
            }
        }

        // 2. Cek Kecocokan Data Aktual di Database (Real Records Matching)
        $stopWords = ['airsoft', 'airsoftgun', 'gun', 'dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada'];
        $rawTerms = array_filter(explode(' ', $lower), fn($t) => strlen($t) >= 2);
        $significantTerms = array_values(array_diff($rawTerms, $stopWords));

        // A. Event DB Matches
        $eventExact = event::where('status', 'diterima')->where('nama', 'like', "%{$q}%")->count();
        $eventTermMatches = 0;
        if (!empty($significantTerms)) {
            $eventTermMatches = event::where('status', 'diterima')->where(function ($sub) use ($significantTerms) {
                foreach ($significantTerms as $t) {
                    $sub->orWhere('nama', 'like', "%{$t}%")
                        ->orWhereHas('kota', fn($kq) => $kq->where('kota', 'like', "%{$t}%"))
                        ->orWhere('penyelenggara', 'like', "%{$t}%");
                }
            })->count();
        }
        $eventScore += ($eventExact * 80) + ($eventTermMatches * 25);

        // B. Club DB Matches
        $clubExact = Club::where('status', 'diterima')->where('nama', 'like', "%{$q}%")->count();
        $clubTermMatches = 0;
        if (!empty($significantTerms)) {
            $clubTermMatches = Club::where('status', 'diterima')->where(function ($sub) use ($significantTerms) {
                foreach ($significantTerms as $t) {
                    $sub->orWhere('nama', 'like', "%{$t}%")
                        ->orWhere('city', 'like', "%{$t}%")
                        ->orWhere('induk_organisasi', 'like', "%{$t}%");
                }
            })->count();
        }
        $clubScore += ($clubExact * 80) + ($clubTermMatches * 25);

        // C. Product & Marketplace DB Matches
        $marketExact = Product::where('status', 'diterima')->where('nama', 'like', "%{$q}%")->count();
        $marketTermMatches = 0;
        if (!empty($significantTerms)) {
            $marketTermMatches = Product::where('status', 'diterima')->where(function ($sub) use ($significantTerms) {
                foreach ($significantTerms as $t) {
                    $sub->orWhere('nama', 'like', "%{$t}%")
                        ->orWhere('merk', 'like', "%{$t}%")
                        ->orWhere('unit', 'like', "%{$t}%")
                        ->orWhere('sparepart', 'like', "%{$t}%")
                        ->orWhere('aksesoris', 'like', "%{$t}%");
                }
            })->count();
        }
        $storeMatches = Marketplace::where('status', 'diterima')->where('nama', 'like', "%{$q}%")->count();
        $marketScore += ($marketExact * 80) + ($marketTermMatches * 25) + ($storeMatches * 50);

        // Bersihkan awalan kata pengenal kategori untuk filter yang lebih bersih bila ada
        $cleanSearch = $q;
        $cleanSearch = preg_replace('/^(event|acara|turnamen|lomba)\s+/i', '', $cleanSearch);
        $cleanSearch = preg_replace('/^(club|klub|komunitas)\s+/i', '', $cleanSearch);
        $cleanSearch = preg_replace('/^(produk|product|toko|marketplace|beli|jual)\s+/i', '', $cleanSearch);
        $cleanSearch = trim($cleanSearch);
        $searchTerm = !empty($cleanSearch) ? $cleanSearch : $q;

        // 3. Evaluasi Skor
        $target = 'event';
        $url = '/event?search=' . urlencode($searchTerm);

        if ($eventScore > $clubScore && $eventScore > $marketScore) {
            $target = 'event';
            $url = '/event?search=' . urlencode($searchTerm);
        } elseif ($clubScore > $eventScore && $clubScore > $marketScore) {
            $target = 'club';
            $url = '/club?search=' . urlencode($searchTerm);
        } elseif ($marketScore > $eventScore && $marketScore > $clubScore) {
            $target = 'marketplace';
            $url = '/marketplace?q=' . urlencode($searchTerm);
        } elseif ($eventExact > 0 && $eventExact >= $clubExact && $eventExact >= $marketExact) {
            $target = 'event';
            $url = '/event?search=' . urlencode($searchTerm);
        } elseif ($clubExact > 0 && $clubExact >= $marketExact) {
            $target = 'club';
            $url = '/club?search=' . urlencode($searchTerm);
        } elseif ($marketExact > 0) {
            $target = 'marketplace';
            $url = '/marketplace?q=' . urlencode($searchTerm);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'target' => $target,
                'query'  => $searchTerm,
                'url'    => $url,
            ]
        ]);
    }
}
