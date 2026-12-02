<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\event;
use App\Models\Club;
use App\Models\Product;
use App\Models\Marketplace;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $data = Cache::remember('api_home_data', 60, function () {
            $mapEvent = function ($evt) {
                $posters = $evt->poster ?? [];
                $firstPoster = (!empty($posters) && is_array($posters)) ? $posters[0] : null;
                $evt->poster_url = $firstPoster
                    ? asset('storage/' . $firstPoster)
                    : asset('img/balnkLogo.png');
                return $evt;
            };

            $eventsTerbaru = event::where('status', 'diterima')
                ->latest('created_at')
                ->take(6)
                ->get()
                ->map($mapEvent);

            $events = event::where('status', 'diterima')
                ->orderBy('tanggal', 'desc')
                ->take(6)
                ->get()
                ->map($mapEvent);

            $clubs = Club::where('status', 'diterima')
                ->latest()
                ->take(6)
                ->get()
                ->map(function ($club) {
                    $club->logo_url = $club->logo_url ?? asset('img/balnkLogo.png');
                    return $club;
                });

            $products = Product::where('status', 'diterima')
                ->orderBy('merk', 'desc')
                ->take(6)
                ->get()
                ->map(function ($p) {
                    $p->gambar_url = $p->gambar
                        ? asset('storage/' . $p->gambar)
                        : asset('img/balnkLogo.png');
                    return $p;
                });

            $marketplaces = Marketplace::where('status', 'diterima')
                ->with('user')
                ->withCount('products')
                ->latest()
                ->take(6)
                ->get()
                ->map(function ($m) {
                    $m->logo_url = $m->logo_url ?? asset('img/balnkLogo.png');
                    return $m;
                });

            return [
                'eventsTerbaru' => $eventsTerbaru,
                'events'        => $events,
                'clubs'         => $clubs,
                'products'      => $products,
                'marketplaces'  => $marketplaces,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $data
        ]);
    }
}
