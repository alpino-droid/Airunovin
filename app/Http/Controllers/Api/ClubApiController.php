<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\Provinsi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ClubApiController extends Controller
{
    public function index(Request $request)
    {
        $provinsi = Cache::remember('provinsi_list', 86400, fn() => Provinsi::orderBy('provinsi')->get());
        $query = Club::query()->where('status', 'diterima');

        if ($request->filled('province')) {
            $query->where('id_provinsi', $request->integer('province'));
        }
        if ($request->filled('city')) {
            $query->where('city', $request->string('city'));
        }

        if ($request->filled('search') || $request->filled('q')) {
            $search = trim((string) ($request->input('search') ?? $request->input('q')));
            $terms = array_filter(explode(' ', $search), fn($t) => strlen($t) >= 2);

            $query->where(function ($q) use ($search, $terms) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%")
                  ->orWhere('induk_organisasi', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");

                foreach ($terms as $term) {
                    $q->orWhere('nama', 'like', "%{$term}%")
                      ->orWhere('deskripsi', 'like', "%{$term}%")
                      ->orWhere('city', 'like', "%{$term}%");
                }
            });
        }

        $clubs = $query->latest()->get()->map(function ($club) {
            $club->logo_url = $club->logo_url ?? asset('img/balnkLogo.png');
            return $club;
        });

        $cities = Cache::remember('club_cities', 600, fn() => Club::query()
            ->where('status', 'diterima')
            ->whereNotNull('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city'));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'clubs'    => $clubs,
                'provinsi' => $provinsi,
                'cities'   => $cities,
            ]
        ]);
    }

    public function show($id)
    {
        $club = Club::with('user')->findOrFail($id);
        $club->logo_url = $club->logo_url ?? asset('img/balnkLogo.png');
        $provinsi = Provinsi::find($club->id_provinsi);

        $relatedClubs = Club::where('status', 'diterima')
            ->where('id', '!=', $club->id)
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get()
            ->map(function ($c) {
                $c->logo_url = $c->logo_url ?? asset('img/balnkLogo.png');
                return $c;
            });

        return response()->json([
            'status' => 'success',
            'data'   => [
                'club'         => $club,
                'provinsi'     => $provinsi,
                'relatedClubs' => $relatedClubs,
            ]
        ]);
    }
}
