<?php

namespace App\Http\Controllers;

use App\Models\event;
use App\Models\Club;
use App\Models\product;
use App\Models\Provinsi;
use App\Models\Kota;
use App\Models\Marketplace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class EventController extends Controller
{
    public function home()
    {
        $eventsTerbaru = event::with(['kota', 'provinsi'])->where('status', 'diterima')->latest('created_at')->take(6)->get();
        $events = event::with(['kota', 'provinsi'])->where('status', 'diterima')->orderBy('tanggal', 'desc')->take(6)->get();
        $clubs = Club::where('status', 'diterima')->latest()->take(6)->get();
        $products = Product::where('status', 'diterima')->orderBy('merk', 'desc')->take(6)->get();   
        $marketplaces = Marketplace::where('status', 'diterima')->with('user')->withCount('products')->latest()->take(6)->get();

        return view('pages.home', compact('eventsTerbaru', 'events', 'clubs', 'products', 'marketplaces'));
    }

    public function event(Request $request)
    {
        $provinsi = Provinsi::orderBy('provinsi')->get();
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

        $events = $query->with(['kota', 'provinsi', 'user'])->orderBy('tanggal', 'desc')->get();
        $allKota = Kota::orderBy('kota')->get();
        $cities = Kota::whereHas('events', function ($q) {
            $q->where('status', 'diterima');
        })->orderBy('kota')->pluck('kota');

        return view('pages.event', compact('events', 'provinsi', 'cities', 'allKota'));
    }

    public function isiEvent(event $event)
    {
        if ($event->status !== 'diterima') {
            if (!Auth::check() || (Auth::id() !== $event->id_user && !Auth::user()->isAdmin())) {
                abort(404, 'Event belum disetujui atau tidak tersedia.');
            }
        }

        $events = event::where('status', 'diterima')
            ->whereKeyNot($event->getKey())
            ->orderBy('tanggal', 'desc')
            ->take(6)
            ->get();

        $event->load('user');

        return view('pages.isiEvent', compact('event', 'events'));
    }

    public function eventCreate()
    {
        $provinsi = Provinsi::with('kota')->orderBy('provinsi')->get();
        $kota = Kota::orderBy('kota')->get();
        return view('pages.eventSubmit', compact('provinsi', 'kota'));
    }

    public function eventStore(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'tanggal' => 'required|date|after_or_equal:today',
            'penyelenggara' => 'required|string|max:255',
            'lokasi' => 'nullable|string|max:255',
            'id_provinsi' => 'required|integer|exists:provinsi,id',
            'id_kota' => 'nullable|integer',
            'kota' => 'nullable|string|max:255',
            'sumber' => 'nullable|string|max:255',
            'gform_link' => 'nullable|string|max:255',
            'htm' => 'nullable|numeric|min:0',
            'kelasPertandingan' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string|max:1000',
            'poster' => ['nullable', 'array', 'max:' . event::MAX_POSTERS],
            'poster.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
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
            foreach ($request->file('poster') as $file) $posterPaths[] = $file->store('PosterEvent', 'public');
        }
        event::create([
            'id_user' => Auth::id(),
            'nama' => $request->nama,
            'tanggal' => $request->tanggal,
            'penyelenggara' => $request->penyelenggara,
            'lokasi' => $request->lokasi,
            'id_provinsi' => $request->id_provinsi,
            'id_kota' => $idKota,
            'sumber' => $request->sumber,
            'gform_link' => $request->gform_link,
            'htm' => $request->htm,
            'kelasPertandingan' => $request->kelasPertandingan,
            'deskripsi' => $request->deskripsi,
            'poster' => $posterPaths ?: null,
        ]);
        return redirect()->route('event')->with('success', 'Event berhasil dibuat.');
    }

    public function eventEdit(event $event)
    {
        $event = $this->findOwnedEvent($event);
        $provinsi = Provinsi::with('kota')->orderBy('provinsi')->get();
        $kota = Kota::orderBy('kota')->get();

        return view('pages.eventSubmit', compact('event', 'provinsi', 'kota'));
    }

    public function eventUpdate(Request $request, event $event)
    {
        $event = $this->findOwnedEvent($event);
        $validated = $this->validateEvent($request);

        if ($request->hasFile('poster')) {
            foreach ($event->poster as $poster) {
                Storage::disk('public')->delete($poster);
            }

            $validated['poster'] = collect($request->file('poster'))
                ->map(fn ($file) => $file->store('PosterEvent', 'public'))
                ->all();
        }

        $event->update($validated);

        return redirect()->route('dashboard.events')->with('success', 'Event berhasil diperbarui.');
    }

    public function eventDestroy(event $event)
    {
        $event = $this->findOwnedEvent($event);

        foreach ($event->poster as $poster) {
            Storage::disk('public')->delete($poster);
        }

        $event->delete();

        return redirect()->route('dashboard.events')->with('success', 'Event berhasil dihapus.');
    }

    private function validateEvent(Request $request): array
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'penyelenggara' => 'required|string|max:255',
            'lokasi' => 'nullable|string|max:255',
            'id_provinsi' => 'required|integer|exists:provinsi,id',
            'id_kota' => 'nullable|integer',
            'kota' => 'nullable|string|max:255',
            'sumber' => 'nullable|string|max:255',
            'htm' => 'nullable|numeric|min:0',
            'kelasPertandingan' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string|max:1000',
            'poster' => ['nullable', 'array', 'max:' . event::MAX_POSTERS],
            'poster.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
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

        return $validated;
    }

    private function findOwnedEvent(event $event): event
    {
        return event::whereKey($event->getKey())
            ->where('id_user', Auth::id())
            ->firstOrFail();
    }
}