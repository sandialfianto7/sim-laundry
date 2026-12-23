<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_can_create_pelanggan_with_valid_data(): void
    {
        $kasir = User::factory()->kasir()->create();

        $response = $this->actingAs($kasir)->post('/pelanggan', [
            'nama'       => 'Budi Santoso',
            'no_telepon' => '081234567890',
            'alamat'     => 'Jl. Merdeka No. 10, Bandung',
        ]);

        $response->assertRedirect('/pelanggan');
        $this->assertDatabaseHas('pelanggan', [
            'nama'       => 'Budi Santoso',
            'no_telepon' => '081234567890',
            'alamat'     => 'Jl. Merdeka No. 10, Bandung',
        ]);
    }

    public function test_kasir_can_edit_pelanggan(): void
    {
        $kasir = User::factory()->kasir()->create();
        $pelanggan = Pelanggan::factory()->create();

        $response = $this->actingAs($kasir)->put("/pelanggan/{$pelanggan->id}", [
            'nama'       => 'Siti Aminah',
            'no_telepon' => '089876543210',
            'alamat'     => 'Jl. Sudirman No. 25, Jakarta',
        ]);

        $response->assertRedirect('/pelanggan');
        $this->assertDatabaseHas('pelanggan', [
            'id'         => $pelanggan->id,
            'nama'       => 'Siti Aminah',
            'no_telepon' => '089876543210',
            'alamat'     => 'Jl. Sudirman No. 25, Jakarta',
        ]);
    }
}
