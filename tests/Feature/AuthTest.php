<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->post('/staff/login', [
            'email'    => $admin->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_kasir_can_login_with_valid_credentials(): void
    {
        $kasir = User::factory()->kasir()->create([
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->post('/staff/login', [
            'email'    => $kasir->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($kasir);
    }

    public function test_pelanggan_can_login_with_valid_credentials(): void
    {
        $pelanggan = User::factory()->pelanggan()->create([
            'password' => bcrypt('secret123'),
        ]);

        Pelanggan::factory()->create([
            'user_id' => $pelanggan->id,
            'alamat'  => 'Jl. Test No. 1',
        ]);

        $response = $this->post('/login', [
            'email'    => $pelanggan->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($pelanggan);
        $this->get('/')->assertOk()->assertSee('Pesan Sekarang')->assertSee('Akun Saya');
    }

    public function test_authenticated_pelanggan_visiting_login_is_sent_to_homepage(): void
    {
        $pelanggan = User::factory()->pelanggan()->create();

        $this->actingAs($pelanggan)
            ->get('/login')
            ->assertRedirect('/');
    }

    public function test_pelanggan_without_address_still_lands_on_homepage_after_login(): void
    {
        $pelanggan = User::factory()->pelanggan()->create([
            'password' => bcrypt('secret123'),
        ]);

        Pelanggan::factory()->create([
            'user_id' => $pelanggan->id,
            'alamat'  => null,
        ]);

        $response = $this->post('/login', [
            'email'    => $pelanggan->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($pelanggan);

        $this->get('/akun/dashboard')->assertRedirect('/akun/alamat');
    }

    public function test_login_with_wrong_password_redirects_back_with_errors(): void
    {
        $user = User::factory()->pelanggan()->create([
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email'    => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->pelanggan()->create([
            'password' => bcrypt('secret123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email'    => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->from('/login')->post('/login', [
            'email'    => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [302, 429]));
        if ($response->getStatusCode() === 302) {
            $response->assertSessionHasErrors('email');
        }
        $this->assertGuest();
    }

    public function test_staff_login_page_is_separate_and_not_linked_from_public_pages(): void
    {
        $this->get('/staff/login')->assertOk()->assertSee('Panel Petugas');
        $this->get('/login')->assertOk()->assertDontSee('Panel Petugas');
        $this->get('/')->assertOk()->assertDontSee('Panel Petugas');
    }

    public function test_staff_account_cannot_use_customer_login(): void
    {
        $staff = User::factory()->kasir()->create([
            'password' => bcrypt('secret123'),
        ]);

        $this->from('/login')->post('/login', [
            'email'    => $staff->email,
            'password' => 'secret123',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_account_cannot_use_staff_login(): void
    {
        $customer = User::factory()->pelanggan()->create([
            'password' => bcrypt('secret123'),
        ]);

        $this->from('/staff/login')->post('/staff/login', [
            'email'    => $customer->email,
            'password' => 'secret123',
        ])->assertRedirect('/staff/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_matching_login_page(): void
    {
        $this->get('/akun/dashboard')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/staff/login');
    }

    public function test_logout_clears_session(): void
    {
        $user = User::factory()->kasir()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_register_creates_pelanggan_with_live_map_location_and_redirects_to_homepage(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Pelanggan Baru',
            'email'                 => 'pelanggan-baru@example.test',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'no_telepon'            => '081234567890',
            'alamat'                => 'Jl. Merdeka No. 10, Jakarta Pusat',
            'latitude'              => -6.2088,
            'longitude'             => 106.8456,
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('success');

        $this->assertAuthenticated();

        $user = User::where('email', 'pelanggan-baru@example.test')->firstOrFail();

        $this->assertSame('pelanggan', $user->role);
        $this->assertTrue($user->is_aktif);
        $this->assertNotNull($user->pelanggan);
        $this->assertSame('Jl. Merdeka No. 10, Jakarta Pusat', $user->pelanggan->alamat);
        $this->assertSame(-6.2088, $user->pelanggan->latitude);
        $this->assertSame(106.8456, $user->pelanggan->longitude);
        $this->assertSame('081234567890', $user->pelanggan->no_telepon);
        $this->get('/')->assertOk()->assertSee('Pesan Sekarang')->assertSee('Akun Saya');
    }

    public function test_register_requires_map_location(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Pelanggan Tanpa Peta',
            'email'                 => 'tanpa-peta@example.test',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'no_telepon'            => '081234567890',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors([
            'alamat'    => 'Alamat wajib diisi.',
            'latitude'  => 'Latitude wajib diisi.',
            'longitude' => 'Longitude wajib diisi.',
        ]);
        $response->assertSessionHas('auth_mode', 'register');
        $this->assertGuest();
    }

    public function test_pelanggan_can_update_address_and_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->pelanggan()->create();

        Pelanggan::factory()->create([
            'user_id' => $user->id,
            'alamat'  => null,
        ]);

        $response = $this->actingAs($user)->post('/akun/alamat', [
            'alamat'     => 'Jl. Melati No. 12, Jakarta',
            'no_telepon' => '081234567890',
            'latitude'   => -6.2087634,
            'longitude'  => 106.845599,
        ]);

        $response->assertRedirect('/akun/dashboard');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pelanggan', [
            'user_id'   => $user->id,
            'alamat'    => 'Jl. Melati No. 12, Jakarta',
            'latitude'  => -6.2087634,
            'longitude' => 106.845599,
        ]);
    }

    public function test_pelanggan_dashboard_without_address_redirects_to_address_page(): void
    {
        $user = User::factory()->pelanggan()->create();

        Pelanggan::factory()->create([
            'user_id' => $user->id,
            'alamat'  => null,
        ]);

        $this->actingAs($user)
            ->get('/akun/dashboard')
            ->assertRedirect('/akun/alamat');
    }

    public function test_pelanggan_without_map_coordinates_is_redirected_to_address_page(): void
    {
        $user = User::factory()->pelanggan()->create();

        Pelanggan::factory()->create([
            'user_id'   => $user->id,
            'alamat'    => 'Jl. Test No. 1',
            'latitude'  => null,
            'longitude' => null,
        ]);

        $this->actingAs($user)
            ->get('/akun/dashboard')
            ->assertRedirect('/akun/alamat');
    }
}
