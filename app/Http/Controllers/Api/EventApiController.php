<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\event;
use App\Models\Provinsi;
use App\Models\Kota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class EventApiController extends Controller
{
    public function index(Request $request)
    {
        $provinsi = Cache::remember('provinsi_list', 86400, fn() => Provinsi::orderBy('provinsi')->get());
        $query = event::query()->where('status', 'diterima');

        if ($request->filled('province')) {
            $query->where('id_provinsi', $request->integer('province'));
        }
        if ($request->filled('city')) {
            $cityVal = $request->string('city');
            if (is_numeric((string) $cityVal)) {
                $query->where('id_kota', (int) $cityVal);
            } else {
                $query->whereHas('kota', function ($q) use ($cityVal) {
                    $q->where('kota', $cityVal);
                });
            }
        }

        if ($request->filled('search') || $request->filled('q')) {
            $search = trim((string) ($request->input('search') ?? $request->input('q')));
            $terms = array_filter(explode(' ', $search), fn($t) => strlen($t) >= 2);

            $query->where(function ($q) use ($search, $terms) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%")
                  ->orWhere('penyelenggara', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%")
                  ->orWhereHas('kota', function ($kq) use ($search) {
                      $kq->where('kota', 'like', "%{$search}%");
                  });

                foreach ($terms as $term) {
                    $q->orWhere('nama', 'like', "%{$term}%")
                      ->orWhere('deskripsi', 'like', "%{$term}%")
                      ->orWhereHas('kota', function ($kq) use ($term) {
                          $kq->where('kota', 'like', "%{$term}%");
                      });
                }
            });
        }

        $events = $query->with(['kota', 'provinsi'])->orderBy('tanggal', 'desc')->get()->map(function ($evt) {
            $posters = $evt->poster ?? [];
            $firstPoster = (!empty($posters) && is_array($posters)) ? $posters[0] : null;
            $evt->poster_url = $firstPoster
                ? asset('storage/' . $firstPoster)
                : asset('img/balnkLogo.png');
            return $evt;
        });

        $cities = Cache::remember('event_cities', 600, fn() => Kota::whereHas('events', function ($q) {
            $q->where('status', 'diterima');
        })->orderBy('kota')->pluck('kota'));

        return response()->json([
            'status' => 'success',
            'data'   => [
                'events'   => $events,
                'provinsi' => $provinsi,
                'cities'   => $cities,
            ]
        ]);
    }

    public function show($id)
    {
        if (!is_numeric($id)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Event tidak ditemukan.',
            ], 404);
        }

        $event = event::with(['user', 'kota', 'provinsi'])->find($id);
        if (!$event) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Event tidak ditemukan.',
            ], 404);
        }

        $posters = $event->poster ?? [];
        $posterUrls = [];
        if (is_array($posters)) {
            foreach ($posters as $p) {
                $posterUrls[] = asset('storage/' . $p);
            }
        }
        $event->poster_urls = $posterUrls;
        $event->main_poster_url = !empty($posterUrls)
            ? $posterUrls[0]
            : asset('img/balnkLogo.png');

        if ($event->user) {
            $event->user->profile_picture_url = $event->user->profile_picture_url;
        }

        $otherEvents = event::where('status', 'diterima')
            ->where('id', '!=', $event->id)
            ->orderBy('tanggal', 'desc')
            ->take(6)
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
                'event'       => $event,
                'otherEvents' => $otherEvents,
            ]
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'              => 'required|string|max:255',
            'tanggal'           => 'required|date|after_or_equal:today',
            'penyelenggara'     => 'required|string|max:255',
            'lokasi'            => 'nullable|string|max:255',
            'id_provinsi'       => 'required|integer',
            'id_kota'           => 'nullable|integer',
            'kota'              => 'nullable|string|max:255',
            'sumber'            => 'nullable|string|max:255',
            'gform_link'        => 'nullable|string|max:255',
            'htm'               => 'nullable|numeric|min:0',
            'kelasPertandingan' => 'nullable|string|max:255',
            'deskripsi'         => 'nullable|string|max:1000',
            'poster'            => ['nullable', 'array', 'max:' . event::MAX_POSTERS],
            'poster.*'          => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $idKota = $request->input('id_kota');
        if (!$idKota && $request->filled('kota')) {
            $kotaName = trim((string) $request->input('kota'));
            $kotaRecord = Kota::where('kota', $kotaName)->first();
            if (!$kotaRecord && $request->id_provinsi) {
                $kotaRecord = Kota::create([
                    'id_provinsi' => $request->id_provinsi,
                    'kota' => $kotaName,
                ]);
            }
            $idKota = $kotaRecord?->id;
        }

        $posterPaths = [];
        if ($request->hasFile('poster')) {
            foreach ($request->file('poster') as $file) {
                $posterPaths[] = $file->store('PosterEvent', 'public');
            }
        }

        $event = event::create([
            'id_user'           => $request->user()->id,
            'nama'              => $request->nama,
            'tanggal'           => $request->tanggal,
            'penyelenggara'     => $request->penyelenggara,
            'lokasi'            => $request->lokasi,
            'id_provinsi'       => $request->id_provinsi,
            'id_kota'           => $idKota,
            'sumber'            => $request->sumber,
            'gform_link'        => $request->gform_link,
            'htm'               => $request->htm,
            'kelasPertandingan' => $request->kelasPertandingan,
            'deskripsi'         => $request->deskripsi,
            'poster'            => $posterPaths ?: null,
            'status'            => 'pending',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Event berhasil diajukan!',
            'event'   => $event
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        $event = event::where('id', $id)->firstOrFail();

        if ($event->id_user !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk mengubah event ini.'
            ], 403);
        }

        $validated = $request->validate([
            'nama'              => 'required|string|max:255',
            'tanggal'           => 'required|date',
            'penyelenggara'     => 'required|string|max:255',
            'lokasi'            => 'nullable|string|max:255',
            'id_provinsi'       => 'required|integer',
            'id_kota'           => 'nullable|integer',
            'kota'              => 'nullable|string|max:255',
            'sumber'            => 'nullable|string|max:255',
            'gform_link'        => 'nullable|string|max:255',
            'htm'               => 'nullable|numeric|min:0',
            'kelasPertandingan' => 'nullable|string|max:255',
            'deskripsi'         => 'nullable|string|max:1000',
            'poster'            => ['nullable', 'array', 'max:' . event::MAX_POSTERS],
            'poster.*'          => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $idKota = $request->input('id_kota');
        if (!$idKota && $request->filled('kota')) {
            $kotaName = trim((string) $request->input('kota'));
            $kotaRecord = Kota::where('kota', $kotaName)->first();
            if (!$kotaRecord && $request->id_provinsi) {
                $kotaRecord = Kota::create([
                    'id_provinsi' => $request->id_provinsi,
                    'kota' => $kotaName,
                ]);
            }
            $idKota = $kotaRecord?->id;
        }

        $validated['id_kota'] = $idKota;
        unset($validated['kota']);

        if ($request->hasFile('poster')) {
            $oldPosters = $event->poster ?? [];
            if (is_array($oldPosters)) {
                foreach ($oldPosters as $old) {
                    if (Storage::disk('public')->exists($old)) {
                        Storage::disk('public')->delete($old);
                    }
                }
            }

            $newPosters = [];
            foreach ($request->file('poster') as $file) {
                $newPosters[] = $file->store('PosterEvent', 'public');
            }
            $validated['poster'] = $newPosters;
        }

        $event->update($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Event berhasil diperbarui!',
            'event'   => $event
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $event = event::where('id', $id)->firstOrFail();

        if ($event->id_user !== $user->id && !$user->isAdmin()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk menghapus event ini.'
            ], 403);
        }

        $posters = $event->poster ?? [];
        if (is_array($posters)) {
            foreach ($posters as $poster) {
                if (Storage::disk('public')->exists($poster)) {
                    Storage::disk('public')->delete($poster);
                }
            }
        }

        $event->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Event berhasil dihapus!'
        ]);
    }
}

