<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePesananCustomRequest;
use App\Models\DetailTransaksi;
use App\Models\PaketLayanan;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use App\Services\CustomOrderPricingService;
use App\Services\StatusTransaksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function __construct(private readonly CustomOrderPricingService $pricing)
    {
    }

    public function create(): View
    {
        $pelanggan = auth()->user()->pelanggan;

        return view('pelanggan-portal.pesanan.create', [
            'pelanggan' => $pelanggan,
            'tarifCuci' => (float) config('laundry.tarif_cuci_per_kg', 7000),
            'tarifSetrika' => (float) config('laundry.tarif_setrika_per_kg', 4000),
            'tarifOngkir' => (float) config('laundry.tarif_ongkir_per_km', 2000),
            'beratPerItemMaks' => (float) config('laundry.berat_per_item_maks', 25),
            'jumlahItemMaks' => (int) config('laundry.jumlah_item_maks', 50),
        ]);
    }

    public function preview(StorePesananCustomRequest $request): JsonResponse
    {
        $pelanggan = auth()->user()->pelanggan;
        $this->assertLokasiLengkap($pelanggan);

        $calc = $this->hitung($request, $pelanggan);

        return response()->json([
            'berat_total' => $calc['berat_total'],
            'jarak_km' => $calc['jarak_km'],
            'biaya_cuci' => $calc['biaya_cuci'],
            'biaya_setrika' => $calc['biaya_setrika'],
            'biaya_ongkir' => $calc['biaya_ongkir'],
            'total_biaya' => $calc['total_biaya'],
            'estimasi_selesai' => $calc['estimasi_selesai']
                ->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') . ' WIB',
        ]);
    }

    public function store(StorePesananCustomRequest $request): RedirectResponse
    {
        $pelanggan = auth()->user()->pelanggan;
        $this->assertLokasiLengkap($pelanggan);

        $validated = $request->validated();
        $validated['tambahan_setrika'] = $request->boolean('tambahan_setrika');

        $transaksi = DB::transaction(function () use ($validated, $pelanggan) {
            $calc = $this->hitungFromValidated($validated, $pelanggan);
            $paket = $this->paketCuci();

            $transaksi = new TransaksiLaundry([
                'pelanggan_id' => $pelanggan->id,
                'user_id' => auth()->id(),
                'tanggal_terima' => now(),
                'estimasi_selesai' => $calc['estimasi_selesai'],
                'status_proses' => 'antre',
                'sumber_pesanan' => 'pelanggan',
                'metode_pengiriman' => $calc['metode_pengiriman'],
                'berat_per_item' => $calc['berat_per_item'],
                'jumlah_item' => $calc['jumlah_item'],
                'berat_total' => $calc['berat_total'],
                'tambahan_setrika' => $calc['tambahan_setrika'],
                'jarak_km' => $calc['jarak_km'] ?: null,
                'tarif_cuci_per_kg' => $calc['tarif_cuci_per_kg'],
                'tarif_setrika_per_kg' => $calc['tarif_setrika_per_kg'],
                'tarif_ongkir_per_km' => $calc['tarif_ongkir_per_km'],
                'subtotal_awal' => $calc['subtotal_awal'],
                'biaya_tambahan' => $calc['biaya_tambahan'],
                'biaya_cuci' => $calc['biaya_cuci'],
                'biaya_setrika' => $calc['biaya_setrika'],
                'biaya_ongkir' => $calc['biaya_ongkir'],
                'total_biaya' => $calc['total_biaya'],
                'status_bayar' => 'belum_lunas',
                'catatan' => $validated['catatan'] ?? null,
            ]);
            $transaksi->no_resi = $this->generateNoResi();
            $transaksi->save();

            DetailTransaksi::create([
                'transaksi_id' => $transaksi->id,
                'paket_id' => $paket->id,
                'nama_paket' => 'Cuci Custom',
                'jenis_satuan' => 'kg',
                'jumlah_asli' => $calc['berat_total'],
                'jumlah_berat' => $calc['berat_total'],
                'harga_satuan' => $calc['tarif_cuci_per_kg'],
                'subtotal' => $calc['biaya_cuci'],
                'catatan_pakaian' => $this->catatanPengiriman($calc),
            ]);

            app(StatusTransaksiService::class)->catatAwal($transaksi);

            AuditService::log(
                'pesanan_custom_dibuat',
                $transaksi,
                "Pelanggan membuat pesanan custom {$transaksi->no_resi}",
                null,
                [
                    'no_resi' => $transaksi->no_resi,
                    'metode_pengiriman' => $transaksi->metode_pengiriman,
                    'berat_total' => $calc['berat_total'],
                    'total_biaya' => $calc['total_biaya'],
                ]
            );

            return $transaksi;
        });

        return redirect()->route('pelanggan.transaksi.show', $transaksi)
            ->with('success', "Pesanan {$transaksi->no_resi} berhasil dibuat. Lacak progresnya di halaman ini.");
    }

    private function hitung(StorePesananCustomRequest $request, $pelanggan): array
    {
        return $this->hitungFromValidated([
            'berat_per_item' => $request->input('berat_per_item'),
            'jumlah_item' => $request->input('jumlah_item'),
            'tambahan_setrika' => $request->boolean('tambahan_setrika'),
            'metode_pengiriman' => $request->input('metode_pengiriman'),
        ], $pelanggan);
    }

    private function hitungFromValidated(array $validated, $pelanggan): array
    {
        return $this->pricing->calculate([
            'berat_per_item' => $validated['berat_per_item'],
            'jumlah_item' => $validated['jumlah_item'],
            'tambahan_setrika' => (bool) $validated['tambahan_setrika'],
            'metode_pengiriman' => $validated['metode_pengiriman'],
            'latitude' => $pelanggan->latitude,
            'longitude' => $pelanggan->longitude,
        ]);
    }

    private function assertLokasiLengkap($pelanggan): void
    {
        if (! $pelanggan || $pelanggan->latitude === null || $pelanggan->longitude === null) {
            throw ValidationException::withMessages([
                'alamat' => 'Lengkapi alamat dan titik lokasi terlebih dahulu sebelum memesan.',
            ]);
        }
    }

    private function paketCuci(): PaketLayanan
    {
        $paket = PaketLayanan::aktif()
            ->where('jenis_satuan', 'kg')
            ->orderByRaw("nama_paket LIKE '%cuci%' DESC")
            ->orderBy('id')
            ->first();

        if (! $paket) {
            throw ValidationException::withMessages([
                'paket' => 'Paket cuci belum tersedia. Hubungi kasir untuk informasi lebih lanjut.',
            ]);
        }

        return $paket;
    }

    private function catatanPengiriman(array $calc): string
    {
        $catatan = 'Berat perkiraan: ' . $calc['berat_total'] . ' kg.';

        if ($calc['metode_pengiriman'] === 'kurir') {
            $catatan .= ' Antar-jemput kurir ~' . $calc['jarak_km'] . ' km.';
        } else {
            $catatan .= ' Antar sendiri ke laundry.';
        }

        if ($calc['tambahan_setrika']) {
            $catatan .= ' Termasuk setrika.';
        }

        return $catatan;
    }

    private function generateNoResi(): string
    {
        $prefix = 'LDR-' . now()->format('Ymd') . '-';

        $latest = TransaksiLaundry::where('no_resi', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('no_resi')
            ->first();

        $nextNum = $latest ? ((int) substr($latest->no_resi, -4)) + 1 : 1;

        return $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
    }
}
