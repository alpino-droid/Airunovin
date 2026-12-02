<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Forum;
use App\Models\ForumComment;
use App\Models\User;
use App\Models\Club;
use Carbon\Carbon;

class ForumSeeder extends Seeder
{
    public function run(): void
    {
        if (User::count() === 0) {
            $this->call(userSeeder::class);
        }

        if (Club::count() === 0) {
            $this->call(clubSeeder::class);
        }

        if (Forum::count() > 0) {
            return;
        }

        $users = User::take(6)->get();
        if ($users->isEmpty()) {
            return;
        }

        $admin = $users->first();
        $club = Club::first();

        $posts = [
            [
                'id_user' => $admin->id,
                'id_club' => $club ? $club->id : null,
                'content' => '[PANDUAN UTAMA] Aturan Keselamatan & Etika Bermain Airsoft di Indonesia (Zero Orange Tip & Eye Protection)' . "\n\n" . 'Wajib dibaca oleh seluruh airsofter! Sesuai arahan federasi resmi, seluruh unit airsoft hanya boleh dimainkan di arena skirmish resmi dengan kacamata berstandar ANSI Z87.1. Dilarang keras menenteng unit di tempat umum atau mengubah mekanisme menjadi peluru tajam. Jaga integritas komunitas kita!',
                'category' => 'qna',
                'pinned' => true,
                'likes' => 148,
                'created_at' => Carbon::now()->subHours(2),
                'comments' => [
                    ['text' => 'Siap min, safety first adalah nomor satu di setiap skirmish.', 'time' => Carbon::now()->subHours(1)],
                    ['text' => 'Sangat setuju min, sosialisasi ke pemain pemula di lapangan harus terus digalakkan.', 'time' => Carbon::now()->subMinutes(45)],
                    ['text' => 'Mantap, gunbag tertutup mutlak hukumnya saat bawa unit keluar rumah.', 'time' => Carbon::now()->subMinutes(15)],
                ]
            ],
            [
                'id_user' => $users->get(1, $admin)->id,
                'id_club' => null,
                'content' => 'Rekomendasi Upgrade Inner Barrel & Hop-Up Rubber untuk AEG M4 CQB agar FPS Stabil di 350?' . "\n\n" . 'Halo agan-agan tuner, mau tanya setup inner barrel merk apa yang paling presisi untuk panjang 275mm? Saat ini pakai chamber standar plastik dan grouping di jarak 25 meter agak menyebar. Apakah ganti Maple Leaf Macaron 60° sudah cukup atau perlu ganti chamber metal sekalian?',
                'category' => 'unit',
                'pinned' => false,
                'likes' => 45,
                'created_at' => Carbon::now()->subHours(3),
                'comments' => [
                    ['text' => 'Pakai inner barrel Prometheus EG 6.03mm panjang 275mm dipadu Maple Leaf Macaron 60° dan omega nub. Dijamin grouping rapat!', 'time' => Carbon::now()->subHours(2)],
                    ['text' => 'Chamber ganti Prowin atau Maxx Model juga om biar kompresi kedap.', 'time' => Carbon::now()->subHours(1)],
                ]
            ],
            [
                'id_user' => $users->get(2, $admin)->id,
                'id_club' => null,
                'content' => 'Review GBB Tokyo Marui Hi-Capa 5.1 Gold Match setelah 1 Tahun Pemakaian Rutin' . "\n\n" . 'Slide bawaan plastik ABS khas Jepang ternyata awet banget asalkan selalu pakai gas low-pressure (134a/Puff Dino 1100). Recoil renyah, trigger pull sangat responsif untuk speedsoft. Maintenance cukup bersihkan slide rail dan lumasi silicone oil 100% setiap selesai bermain.',
                'category' => 'gear',
                'pinned' => false,
                'likes' => 62,
                'created_at' => Carbon::now()->subHours(5),
                'comments' => [
                    ['text' => 'TM Hi-Capa emang king of GBB om, cycling-nya kenceng banget.', 'time' => Carbon::now()->subHours(3)],
                    ['text' => 'Pernah coba ganti slide metal gak om? Berpengaruh ke efisiensi gas gak?', 'time' => Carbon::now()->subHours(2)],
                ]
            ],
            [
                'id_user' => $users->get(3, $admin)->id,
                'id_club' => $club ? $club->id : null,
                'content' => 'Persiapan Milsim Operasi Hutan 24 Jam: Roster & Checklist Perlengkapan Wajib' . "\n\n" . 'Untuk rekan-rekan squad yang sudah terdaftar pada agenda milsim bulan depan, mohon perhatikan pembatasan amunisi real-cap/mid-cap (maksimal 300 BB), hydration pack 2 liter, dan dead rag merah untuk night operation. Briefing taktis dimulai Sabtu pukul 08:00 WIB.',
                'category' => 'event',
                'pinned' => false,
                'likes' => 54,
                'created_at' => Carbon::now()->subHours(8),
                'comments' => [
                    ['text' => 'Siap kapten, radio HT Baofeng frekuensi squad sudah di-sync.', 'time' => Carbon::now()->subHours(6)],
                    ['text' => 'Baterai LiPo cadangan dan goggle night vision siap bertugas!', 'time' => Carbon::now()->subHours(4)],
                ]
            ],
            [
                'id_user' => $users->get(4, $admin)->id,
                'id_club' => null,
                'content' => 'Share Rekomendasi Goggle & Mesh Mask yang Nyaman dan Anti-Fog untuk Pemain Berkacamata Minus?' . "\n\n" . 'Ijin bertanya para suhu, saya mata minus 4.5 dan kesulitan saat main indoor karena kacamata selalu berembun parah dalam 10 menit. Ada saran goggle yang ada fan blower atau model full face mask yang muat frame kacamata?',
                'category' => 'qna',
                'pinned' => false,
                'likes' => 29,
                'created_at' => Carbon::now()->subDays(1),
                'comments' => [
                    ['text' => 'Bisa coba goggle ESS Profile NVG dengan insert rx optik khusus minus, atau masker Dye i4/i5 yang busanya luas dan anti-fog thermal lens.', 'time' => Carbon::now()->subHours(20)],
                    ['text' => 'Pakai fan blower kecil yang dipasang di atas goggle juga ampuh om, dijamin embun hilang.', 'time' => Carbon::now()->subHours(18)],
                ]
            ],
            [
                'id_user' => $users->get(5, $admin)->id,
                'id_club' => null,
                'content' => 'Momen Paling Berkesan & Lucu Saat Skirmish Pertama Kali? Yuk Cerita!' . "\n\n" . 'Hal paling seru sehabis main seharian adalah kumpul bareng squad di coffee shop basecamp, saling berbagi cerita lucu saat salah flanking atau kena ricochet BB sendiri. Apa momen paling berkesan agan-agan waktu pertama kali main?',
                'category' => 'lounge',
                'pinned' => false,
                'likes' => 38,
                'created_at' => Carbon::now()->subDays(1),
                'comments' => [
                    ['text' => 'Momen paling lucu waktu flanking musuh dari belakang, pas mau nembak mag-nya malah copot jatuh ke semak-semak wkwk.', 'time' => Carbon::now()->subHours(22)],
                    ['text' => 'Kena hit di ujung telinga karena nekat intip barrier tanpa pelindung kuping, langsung kapok dan beli mesh mask full!', 'time' => Carbon::now()->subHours(20)],
                ]
            ],
        ];

        foreach ($posts as $item) {
            $comments = $item['comments'];
            unset($item['comments']);

            $forum = Forum::create($item);

            foreach ($comments as $index => $c) {
                $commentUser = $users->get(($index + 1) % $users->count(), $admin);
                ForumComment::create([
                    'id_forum' => $forum->id,
                    'id_user' => $commentUser->id,
                    'comment' => $c['text'],
                    'created_at' => $c['time'],
                    'updated_at' => $c['time'],
                ]);
            }
        }
    }
}
