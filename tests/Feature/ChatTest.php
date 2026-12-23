<?php

namespace Tests\Feature;

use App\Models\ChatPesanan;
use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private function transaksiFor(User $user, string $status = 'cuci'): TransaksiLaundry
    {
        $pelanggan = $user->pelanggan()->first()
            ?? Pelanggan::factory()->create(['user_id' => $user->id]);

        return TransaksiLaundry::factory()->create([
            'pelanggan_id' => $pelanggan->id,
            'status_proses' => $status,
        ]);
    }

    public function test_pelanggan_can_chat_for_own_processing_order(): void
    {
        $user = User::factory()->pelanggan()->create();
        $transaksi = $this->transaksiFor($user);

        $response = $this->actingAs($user)->post("/akun/chat/{$transaksi->id}", [
            'pesan' => 'Mohon info estimasi selesai.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('chat_pesanan', [
            'transaksi_id' => $transaksi->id,
            'pengirim_id' => $user->id,
            'peran' => 'pelanggan',
            'pesan' => 'Mohon info estimasi selesai.',
        ]);
    }

    public function test_chat_is_closed_before_processing_and_after_completion(): void
    {
        $user = User::factory()->pelanggan()->create();
        $antre = $this->transaksiFor($user, 'antre');
        $selesai = $this->transaksiFor($user, 'selesai');

        $this->actingAs($user)
            ->post("/akun/chat/{$antre->id}", ['pesan' => 'Belum diproses'])
            ->assertStatus(403);
        $this->actingAs($user)
            ->post("/akun/chat/{$selesai->id}", ['pesan' => 'Sudah selesai'])
            ->assertStatus(403);

        $this->assertDatabaseCount('chat_pesanan', 0);
    }

    public function test_pelanggan_cannot_chat_for_others_order(): void
    {
        $userA = User::factory()->pelanggan()->create();
        Pelanggan::factory()->create(['user_id' => $userA->id]);
        $userB = User::factory()->pelanggan()->create();
        $transaksiB = $this->transaksiFor($userB);

        $this->actingAs($userA)
            ->post("/akun/chat/{$transaksiB->id}", ['pesan' => 'Pesan ilegal'])
            ->assertStatus(403);
    }

    public function test_kasir_and_admin_can_reply_to_customer(): void
    {
        $pelanggan = User::factory()->pelanggan()->create();
        $transaksi = $this->transaksiFor($pelanggan, 'setrika');

        $this->actingAs($pelanggan)->post("/akun/chat/{$transaksi->id}", [
            'pesan' => 'Apakah sudah siap?',
        ])->assertRedirect();

        $kasir = User::factory()->kasir()->create();
        $this->actingAs($kasir)->post("/chat/{$transaksi->id}", [
            'pesan' => 'Sedang disetrika, ±15 menit.',
        ])->assertRedirect();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/chat/{$transaksi->id}", [
            'pesan' => 'Kami bantu pantau ya.',
        ])->assertRedirect();

        $this->assertDatabaseHas('chat_pesanan', [
            'transaksi_id' => $transaksi->id,
            'pengirim_id' => $kasir->id,
            'peran' => 'kasir',
            'pesan' => 'Sedang disetrika, ±15 menit.',
        ]);
        $this->assertDatabaseHas('chat_pesanan', [
            'transaksi_id' => $transaksi->id,
            'pengirim_id' => $admin->id,
            'peran' => 'admin',
        ]);
    }

    public function test_chat_pages_render_for_customer_and_staff(): void
    {
        $pelanggan = User::factory()->pelanggan()->create();
        $transaksi = $this->transaksiFor($pelanggan, 'siap_diambil');
        ChatPesanan::create([
            'transaksi_id' => $transaksi->id,
            'pengirim_id' => $pelanggan->id,
            'peran' => 'pelanggan',
            'pesan' => 'Sudah bisa diambil?',
        ]);

        $this->actingAs($pelanggan)
            ->get('/akun/chat')
            ->assertOk()
            ->assertSee('Obrolan Pesanan');
        $this->actingAs($pelanggan)
            ->get("/akun/chat/{$transaksi->id}")
            ->assertOk()
            ->assertSee('data-chat-panel', false);

        $kasir = User::factory()->kasir()->create();
        $this->actingAs($kasir)->get('/chat')->assertOk()->assertSee('Daftar Obrolan');
        $this->actingAs($kasir)
            ->get("/chat/{$transaksi->id}")
            ->assertOk()
            ->assertSee('Sudah bisa diambil?');
    }

    public function test_messages_endpoint_returns_new_messages_and_marks_them_read(): void
    {
        $pelanggan = User::factory()->pelanggan()->create();
        $transaksi = $this->transaksiFor($pelanggan);
        $kasir = User::factory()->kasir()->create();

        $first = ChatPesanan::create([
            'transaksi_id' => $transaksi->id,
            'pengirim_id' => $kasir->id,
            'peran' => 'kasir',
            'pesan' => 'Halo, ada yang bisa dibantu?',
        ]);

        $response = $this->actingAs($pelanggan)
            ->getJson("/akun/chat/{$transaksi->id}/messages?after=0");

        $response->assertOk()
            ->assertJsonPath('messages.0.id', $first->id)
            ->assertJsonPath('messages.0.pesan', 'Halo, ada yang bisa dibantu?');
        $this->assertNotNull($first->fresh()->dibaca_pelanggan_at);

        $second = ChatPesanan::create([
            'transaksi_id' => $transaksi->id,
            'pengirim_id' => $pelanggan->id,
            'peran' => 'pelanggan',
            'pesan' => 'Terima kasih.',
        ]);

        $this->actingAs($kasir)
            ->getJson("/chat/{$transaksi->id}/messages?after={$first->id}")
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $second->id);
        $this->assertNotNull($second->fresh()->dibaca_petugas_at);
    }
}
