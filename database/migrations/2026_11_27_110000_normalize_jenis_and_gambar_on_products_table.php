<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jenis_products')) {
            Schema::create('jenis_products', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 100)->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('gambar_products')) {
            Schema::create('gambar_products', function (Blueprint $table) {
                $table->id();
                $table->string('path');
                $table->timestamps();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'id_jenis')) {
                $table->foreignId('id_jenis')->nullable()->after('aksesoris')->constrained('jenis_products')->nullOnDelete();
            }
            if (!Schema::hasColumn('products', 'id_gambar')) {
                $table->foreignId('id_gambar')->nullable()->after('deskripsi')->constrained('gambar_products')->nullOnDelete();
            }
        });

        // Migrasi data lama dari kolom jenis dan gambar ke tabel relasi baru
        if (Schema::hasColumn('products', 'jenis') || Schema::hasColumn('products', 'gambar')) {
            $now = now();
            $products = DB::table('products')->select('id', 'jenis', 'gambar')->get();

            foreach ($products as $prod) {
                $update = [];

                if (!empty($prod->jenis)) {
                    $jenisName = trim((string) $prod->jenis);
                    $existingJenis = DB::table('jenis_products')->where('nama', $jenisName)->first();
                    if ($existingJenis) {
                        $update['id_jenis'] = $existingJenis->id;
                    } else {
                        $update['id_jenis'] = DB::table('jenis_products')->insertGetId([
                            'nama' => $jenisName,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }

                if (!empty($prod->gambar)) {
                    $gambarPath = trim((string) $prod->gambar);
                    $update['id_gambar'] = DB::table('gambar_products')->insertGetId([
                        'path' => $gambarPath,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                if (!empty($update)) {
                    DB::table('products')->where('id', $prod->id)->update($update);
                }
            }
        }

        // Hapus kolom lama jenis dan gambar dari tabel products
        if (Schema::hasColumn('products', 'jenis')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('jenis');
            });
        }

        if (Schema::hasColumn('products', 'gambar')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('gambar');
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'jenis')) {
                $table->string('jenis')->nullable()->after('aksesoris');
            }
            if (!Schema::hasColumn('products', 'gambar')) {
                $table->string('gambar')->nullable()->after('deskripsi');
            }
        });

        if (Schema::hasColumn('products', 'id_jenis') || Schema::hasColumn('products', 'id_gambar')) {
            $products = DB::table('products')->select('id', 'id_jenis', 'id_gambar')->get();
            foreach ($products as $prod) {
                $update = [];
                if (!empty($prod->id_jenis)) {
                    $j = DB::table('jenis_products')->where('id', $prod->id_jenis)->first();
                    if ($j) {
                        $update['jenis'] = $j->nama;
                    }
                }
                if (!empty($prod->id_gambar)) {
                    $g = DB::table('gambar_products')->where('id', $prod->id_gambar)->first();
                    if ($g) {
                        $update['gambar'] = $g->path;
                    }
                }
                if (!empty($update)) {
                    DB::table('products')->where('id', $prod->id)->update($update);
                }
            }
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'id_jenis')) {
                $table->dropConstrainedForeignId('id_jenis');
            }
            if (Schema::hasColumn('products', 'id_gambar')) {
                $table->dropConstrainedForeignId('id_gambar');
            }
        });

        Schema::dropIfExists('gambar_products');
        Schema::dropIfExists('jenis_products');
    }
};
