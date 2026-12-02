<?php

namespace Database\Seeders;

use App\Models\Kota;
use App\Models\Provinsi;
use Illuminate\Database\Seeder;

class KotaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Provinsi::count() === 0) {
            $this->call(ProvinsiSeeder::class);
        }

        $data = [
            'DKI Jakarta' => [
                'Jakarta Pusat', 'Jakarta Selatan', 'Jakarta Barat', 'Jakarta Timur', 'Jakarta Utara', 'Kepulauan Seribu'
            ],
            'Jawa Barat' => [
                'Bandung', 'Bekasi', 'Bogor', 'Cimahi', 'Cirebon', 'Depok', 'Sukabumi', 'Tasikmalaya', 'Banjar',
                'Kabupaten Bandung', 'Kabupaten Bandung Barat', 'Kabupaten Bekasi', 'Kabupaten Bogor', 'Kabupaten Ciamis',
                'Kabupaten Cianjur', 'Kabupaten Cirebon', 'Kabupaten Garut', 'Kabupaten Indramayu', 'Kabupaten Karawang',
                'Kabupaten Kuningan', 'Kabupaten Majalengka', 'Kabupaten Pangandaran', 'Kabupaten Purwakarta',
                'Kabupaten Subang', 'Kabupaten Sukabumi', 'Kabupaten Sumedang', 'Kabupaten Tasikmalaya'
            ],
            'Jawa Tengah' => [
                'Semarang', 'Surakarta', 'Magelang', 'Pekalongan', 'Salatiga', 'Tegal', 'Banyumas', 'Batang',
                'Blora', 'Boyolali', 'Brebes', 'Cilacap', 'Demak', 'Grobogan', 'Jepara', 'Karanganyar', 'Kebumen',
                'Kendal', 'Klaten', 'Kudus', 'Pati', 'Purbalingga', 'Purworejo', 'Rembang', 'Sragen', 'Sukoharjo',
                'Temanggung', 'Wonogiri', 'Wonosobo'
            ],
            'DI Yogyakarta' => [
                'Yogyakarta', 'Bantul', 'Sleman', 'Kulon Progo', 'Gunungkidul'
            ],
            'Jawa Timur' => [
                'Surabaya', 'Malang', 'Batu', 'Blitar', 'Kediri', 'Madiun', 'Mojokerto', 'Pasuruan', 'Probolinggo',
                'Sidoarjo', 'Gresik', 'Banyuwangi', 'Jember', 'Bojonegoro', 'Jombang', 'Lamongan', 'Lumajang',
                'Magetan', 'Nganjuk', 'Ngawi', 'Pacitan', 'Pamekasan', 'Ponorogo', 'Sampang', 'Situbondo',
                'Sumenep', 'Trenggalek', 'Tuban', 'Tulungagung'
            ],
            'Banten' => [
                'Serang', 'Cilegon', 'Tangerang', 'Tangerang Selatan', 'Lebak', 'Pandeglang', 'Kabupaten Serang', 'Kabupaten Tangerang'
            ],
            'Bali' => [
                'Denpasar', 'Badung', 'Bangli', 'Buleleng', 'Gianyar', 'Jembrana', 'Karangasem', 'Klungkung', 'Tabanan'
            ],
            'Kalimantan Tengah' => [
                'Palangka Raya', 'Pangkalan Bun', 'Sampit', 'Kotawaringin Barat', 'Kotawaringin Timur', 'Kapuas', 'Barito Selatan',
                'Barito Utara', 'Katingan', 'Seruyan', 'Sukamara', 'Lamandau', 'Gunung Mas', 'Pulang Pisau', 'Murung Raya'
            ],
            'Kalimantan Timur' => [
                'Samarinda', 'Balikpapan', 'Bontang', 'Kutai Kartanegara', 'Kutai Barat', 'Kutai Timur', 'Berau', 'Penajam Paser Utara', 'Paser', 'Mahakam Ulu'
            ],
            'Kalimantan Barat' => [
                'Pontianak', 'Singkawang', 'Sambas', 'Mempawah', 'Sanggau', 'Ketapang', 'Sintang', 'Kapuas Hulu', 'Bengkayang', 'Landak', 'Sekadau', 'Melawi', 'Kayong Utara', 'Kubu Raya'
            ],
            'Kalimantan Selatan' => [
                'Banjarmasin', 'Banjarbaru', 'Banjar', 'Barito Kuala', 'Tapin', 'Hulu Sungai Selatan', 'Hulu Sungai Tengah', 'Hulu Sungai Utara', 'Tabalong', 'Tanah Laut', 'Tanah Bumbu', 'Kotabaru'
            ],
            'Sumatera Utara' => [
                'Medan', 'Binjai', 'Pematangsiantar', 'Tebing Tinggi', 'Tanjungbalai', 'Sibolga', 'Padangsidimpuan', 'Gunungsitoli', 'Deli Serdang', 'Karo', 'Simalungun', 'Asahan'
            ],
            'Sumatera Barat' => [
                'Padang', 'Bukittinggi', 'Payakumbuh', 'Pariaman', 'Solok', 'Sawahlunto', 'Padang Panjang', 'Agam', 'Tanah Datar'
            ],
            'Riau' => [
                'Pekanbaru', 'Dumai', 'Kampar', 'Bengkalis', 'Indragiri Hilir', 'Indragiri Hulu', 'Pelalawan', 'Rokan Hilir', 'Rokan Hulu', 'Siak', 'Kepulauan Meranti'
            ],
            'Sulawesi Selatan' => [
                'Makassar', 'Parepare', 'Palopo', 'Gowa', 'Maros', 'Pangkajene dan Kepulauan', 'Barru', 'Bone', 'Soppeng', 'Wajo'
            ],
            'Sumatera Selatan' => [
                'Palembang', 'Prabumulih', 'Pagar Alam', 'Lubuklinggau', 'Banyuasin', 'Ogan Ilir', 'Ogan Komering Ilir', 'Muara Enim', 'Lahat'
            ],
        ];

        foreach ($data as $provName => $cities) {
            $prov = Provinsi::where('provinsi', $provName)->first();
            if (!$prov) {
                continue;
            }

            foreach ($cities as $cityName) {
                Kota::firstOrCreate(
                    [
                        'id_provinsi' => $prov->id,
                        'kota' => $cityName,
                    ]
                );
            }
        }
    }
}
