<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('forum') || !Schema::hasColumn('forum', 'title')) {
            return;
        }

        DB::table('forum')
            ->select('id', 'title', 'content')
            ->orderBy('id')
            ->chunkById(100, function ($posts) {
                foreach ($posts as $post) {
                    $content = trim($post->title . "\n\n" . $post->content);
                    DB::table('forum')->where('id', $post->id)->update(['content' => $content]);
                }
            });

        Schema::table('forum', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('forum') && !Schema::hasColumn('forum', 'title')) {
            Schema::table('forum', function (Blueprint $table) {
                $table->string('title')->nullable()->after('id_user');
            });
        }
    }
};
