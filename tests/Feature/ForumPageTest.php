<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Forum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ForumPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_forum_page_displays_discussions_from_the_database(): void
    {
        $this->assertFalse(Schema::hasColumn('forum', 'title'));

        $user = User::factory()->create();
        Forum::factory()->create([
            'id_user' => $user->id,
            'id_club' => null,
            'category' => 'unit',
            'content' => 'Database-backed discussion. A persisted discussion body.',
        ]);

        $this->get(route('forum', ['page' => 'unit']))
            ->assertOk()
            ->assertSee('Database-backed discussion')
            ->assertSee('A persisted discussion body.')
            ->assertDontSee('[PANDUAN UTAMA] Aturan Keselamatan');
    }

    public function test_authenticated_users_can_create_discussions_and_comments(): void
    {
        $user = User::factory()->create();
        $forum = Forum::factory()->create([
            'id_user' => $user->id,
            'id_club' => null,
        ]);

        $this->actingAs($user)
            ->post(route('forum.store'), [
                'category' => 'qna',
                'content' => 'New web discussion. This content is saved by the web controller.',
            ])
            ->assertRedirect(route('forum'));

        $this->assertDatabaseHas('forum', [
            'id_user' => $user->id,
            'category' => 'qna',
        ]);

        $this->post(route('forum.comments.store', $forum), [
            'comment' => 'A persisted web comment.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('forum_comments', [
            'id_forum' => $forum->id,
            'id_user' => $user->id,
            'comment' => 'A persisted web comment.',
        ]);
    }

    public function test_forum_likes_are_persisted_and_can_be_toggled(): void
    {
        $user = User::factory()->create();
        $forum = Forum::factory()->create([
            'id_user' => $user->id,
            'id_club' => null,
            'likes' => 0,
        ]);

        $this->actingAs($user)
            ->post(route('forum.like', $forum))
            ->assertRedirect();
        $this->assertDatabaseHas('forum', ['id' => $forum->id, 'likes' => 1]);

        $this->post(route('forum.like', $forum))
            ->assertRedirect();
        $this->assertDatabaseHas('forum', ['id' => $forum->id, 'likes' => 0]);
    }

    public function test_forum_like_ajax_response_returns_the_updated_state_and_count(): void
    {
        $user = User::factory()->create();
        $forum = Forum::factory()->create([
            'id_user' => $user->id,
            'id_club' => null,
            'likes' => 2,
        ]);

        $this->actingAs($user)
            ->postJson(route('forum.like', $forum))
            ->assertOk()
            ->assertExactJson(['liked' => true, 'likes' => 3]);

        $this->postJson(route('forum.like', $forum))
            ->assertOk()
            ->assertExactJson(['liked' => false, 'likes' => 2]);
    }

    public function test_discussion_owner_can_update_and_delete_their_post(): void
    {
        $user = User::factory()->create();
        $forum = Forum::factory()->create([
            'id_user' => $user->id,
            'id_club' => null,
            'content' => 'Original discussion body.',
        ]);

        $this->actingAs($user)
            ->put(route('forum.update', $forum), [
                'category' => $forum->category,
                'content' => 'Updated discussion body.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('forum', [
            'id' => $forum->id,
            'content' => 'Updated discussion body.',
        ]);

        $this->delete(route('forum.destroy', $forum))->assertRedirect();
        $this->assertDatabaseMissing('forum', ['id' => $forum->id]);
    }

    public function test_public_forum_lazy_loads_randomly_without_duplicates(): void
    {
        $user = User::factory()->create();
        $created = [];
        for ($i = 1; $i <= 14; $i++) {
            $created[] = Forum::factory()->create([
                'id_user' => $user->id,
                'id_club' => null,
                'category' => 'lounge',
                'content' => "Public lazy post #{$i}",
            ]);
        }

        // Page 1 via AJAX
        $res1 = $this->getJson(route('forum', ['seed' => 12345, 'feed_page' => 1]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk();

        $res1->assertJsonStructure(['html', 'hasMore', 'nextPageUrl', 'currentPage', 'lastPage', 'total', 'seed']);
        $this->assertTrue($res1->json('hasMore'));
        $this->assertSame(14, $res1->json('total'));

        // Page 2 via nextPageUrl
        $res2 = $this->getJson($res1->json('nextPageUrl'), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk();

        $this->assertFalse($res2->json('hasMore'));

        // Verify all 14 posts appear exactly once across page 1 + page 2 (no duplicates, no omissions)
        preg_match_all('/id="post-item-(\d+)"/', $res1->json('html'), $m1);
        preg_match_all('/id="post-item-(\d+)"/', $res2->json('html'), $m2);

        $ids1 = array_map('intval', $m1[1]);
        $ids2 = array_map('intval', $m2[1]);
        $allReturned = array_merge($ids1, $ids2);

        $this->assertCount(10, $ids1);
        $this->assertCount(4, $ids2);
        $this->assertCount(14, array_unique($allReturned));
    }

    public function test_club_forum_lazy_loads_ordered_by_creation_time(): void
    {
        $owner = User::factory()->create();
        $club = Club::create([
            'id_user' => $owner->id,
            'nama' => 'Alpha Club',
            'induk_organisasi' => 'FAI',
            'deskripsi' => 'Club test',
            'status' => 'diterima',
        ]);
        $owner->update(['id_club' => $club->id, 'role_club' => 'pemilik']);

        $oldest = Forum::factory()->create([
            'id_user' => $owner->id,
            'id_club' => $club->id,
            'pinned' => true, // even if pinned, club forum orders strictly by creation time
            'content' => 'Oldest club post',
            'created_at' => now()->subHours(5),
        ]);
        $newest = Forum::factory()->create([
            'id_user' => $owner->id,
            'id_club' => $club->id,
            'pinned' => false,
            'content' => 'Newest club post',
            'created_at' => now()->subMinutes(5),
        ]);

        $res = $this->actingAs($owner)->getJson(route('club.forum', $club), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk();

        $html = $res->json('html');
        $posNewest = strpos($html, 'Newest club post');
        $posOldest = strpos($html, 'Oldest club post');

        $this->assertNotFalse($posNewest);
        $this->assertNotFalse($posOldest);
        $this->assertLessThan($posOldest, $posNewest);
    }

    public function test_admin_and_other_users_cannot_edit_or_delete_others_public_forum_posts(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $post = Forum::factory()->create([
            'id_user' => $author->id,
            'id_club' => null,
            'category' => 'lounge',
            'content' => 'Postingan pribadi milik penulis.',
        ]);

        // Admin tidak boleh edit/hapus postingan orang lain di forum umum
        $this->actingAs($admin)
            ->put(route('forum.update', $post), [
                'category' => 'lounge',
                'content' => 'Diubah oleh admin.',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('forum.destroy', $post))
            ->assertForbidden();

        // User lain juga tidak boleh edit/hapus postingan orang lain
        $this->actingAs($otherUser)
            ->put(route('forum.update', $post), [
                'category' => 'lounge',
                'content' => 'Diubah oleh user lain.',
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete(route('forum.destroy', $post))
            ->assertForbidden();

        // Pastikan postingan tetap utuh di database
        $this->assertDatabaseHas('forum', [
            'id' => $post->id,
            'content' => 'Postingan pribadi milik penulis.',
        ]);
    }

    public function test_club_forum_matches_public_forum_permissions_edit_and_like(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $club = Club::create([
            'id_user' => $owner->id,
            'nama' => 'Bravo Club',
            'induk_organisasi' => 'FAI',
            'deskripsi' => 'Club test',
            'status' => 'diterima',
        ]);
        $owner->update(['id_club' => $club->id, 'role_club' => 'pemilik']);
        $member->update(['id_club' => $club->id, 'role_club' => 'member']);

        $post = Forum::factory()->create([
            'id_user' => $member->id,
            'id_club' => $club->id,
            'category' => 'lounge',
            'content' => 'Postingan anggota club.',
            'likes' => 0,
        ]);

        // Admin & user lain (termasuk owner) tidak boleh edit/hapus postingan orang lain
        $this->actingAs($admin)->put(route('club.forum.update', [$club, $post]), [
            'category' => 'lounge',
            'content' => 'Diubah admin',
        ])->assertForbidden();

        $this->actingAs($admin)->delete(route('club.forum.destroy', [$club, $post]))->assertForbidden();
        $this->actingAs($owner)->delete(route('club.forum.destroy', [$club, $post]))->assertForbidden();

        // Pembuat postingan bisa edit, like AJAX, dan hapus postingannya sendiri
        $this->actingAs($member)->put(route('club.forum.update', [$club, $post]), [
            'category' => 'event',
            'content' => 'Postingan anggota club diperbarui.',
        ])->assertRedirect();

        $this->assertDatabaseHas('forum', [
            'id' => $post->id,
            'category' => 'event',
            'content' => 'Postingan anggota club diperbarui.',
        ]);

        $this->actingAs($member)
            ->postJson(route('club.forum.like', [$club, $post]))
            ->assertOk()
            ->assertExactJson(['liked' => true, 'likes' => 1]);

        $this->actingAs($member)
            ->delete(route('club.forum.destroy', [$club, $post]))
            ->assertRedirect();

        $this->assertDatabaseMissing('forum', ['id' => $post->id]);
    }
}
