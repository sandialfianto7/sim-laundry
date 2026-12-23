<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransaksiRequest;
use App\Models\DetailTransaksi;
use App\Models\PaketLayanan;
use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use App\Services\PricingService;
use App\Services\StatusTransaksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    protected const STATUS_SEQUENCE = StatusTransaksiService::URUTAN;

    public function __construct(
        private readonly PricingService $pricingService,
        private readonly StatusTransaksiService $statusService
    ) {
    }

    public function index(Request $request): View
    {
        $query = TransaksiLaundry::with(['pelanggan'])->latest('tanggal_terima');

        if ($q = $this->stringFilter($request, 'q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('no_resi', 'like', "%{$q}%")
                    ->orWhereHas('pelanggan', function ($pq) use ($q) {
                        $pq->where('nama', 'like', "%{$q}%")
                            ->orWhere('no_telepon', 'like', "%{$q}%");
                    });
            });
        }

        if ($status = $this->stringFilter($request, 'status')) {
            $query->where('status_proses', $status);
        }

        if ($statusBayar = $this->stringFilter($request, 'status_bayar')) {
            $query->where('status_bayar', $statusBayar);
        }

        if ($paketId = $this->stringFilter($request, 'paket_id')) {
            $query->whereHas('detailTransaksi', fn ($dq) => $dq->where('paket_id', $paketId));
        }

        if ($tanggalAwal = $this->dateFilter($request, 'tanggal_awal')) {
            $query->whereDate('tanggal_terima', '>=', $tanggalAwal);
        }

        if ($tanggalAkhir = $this->dateFilter($request, 'tanggal_akhir')) {
            $query->whereDate('tanggal_terima', '<=', $tanggalAkhir);
        }

        $transaksis = $query->paginate(15)->withQueryString();
        $pakets = PaketLayanan::orderBy('nama_paket')->get();
        $siapDiambilCount = TransaksiLaundry::where('status_proses', 'siap_diambil')->count();

        return view('transaksi.index', compact('transaksis', 'status', 'pakets', 'siapDiambilCount'));
    }

    public function create(): View
    {
        $pakets = PaketLayanan::aktif()->orderBy('nama_paket')->get();
        $pelanggans = Pelanggan::orderBy('nama')->get();

        return view('transaksi.create', compact('pakets', 'pelanggans'));
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'biaya_tambahan' => ['nullable', 'numeric', 'min:0'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.paket_id' => ['required', 'integer', 'distinct', 'exists:paket_layanan,id'],
            'details.*.jumlah_berat' => ['required', 'numeric', 'gt:0'],
        ]);

        $paketIds = collect($validated['details'])->pluck('paket_id')->unique()->toArray();
        $pakets = PaketLayanan::aktif()->whereIn('id', $paketIds)->get()->keyBy('id');

        if ($pakets->count() !== count($paketIds)) {
            return response()->json(['message' => 'Terdapat paket yang tidak aktif.'], 422);
        }

        $calc = $this->pricingService->calculate(
            $validated['details'],
            $pakets,
            (float) ($validated['diskon'] ?? 0),
            (float) ($validated['biaya_tambahan'] ?? 0),
            now()
        );

        return response()->json([
            'items' => $calc['items'],
            'subtotal_awal' => $calc['subtotal_awal'],
            'diskon' => $calc['diskon'],
            'biaya_tambahan' => $calc['biaya_tambahan'],
            'total_biaya' => $calc['total_biaya'],
            'estimasi_selesai' => $calc['estimasi_selesai']->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') . ' WIB',
            'aturan' => $calc['aturan'],
        ]);
    }

    public function store(StoreTransaksiRequest $request): RedirectResponse
    {
        $transaksi = DB::transaction(function () use ($request) {
            $paketIds = collect($request->details)->pluck('paket_id')->unique()->toArray();
            $pakets = PaketLayanan::aktif()->whereIn('id', $paketIds)->get()->keyBy('id');

            if ($pakets->count() !== count($paketIds)) {
                throw ValidationException::withMessages([
                    'details' => 'Terdapat paket yang tidak aktif. Silakan muat ulang halaman.',
                ]);
            }

            $tanggalTerima = now();
            $calc = $this->pricingService->calculate(
                $request->details,
                $pakets,
                (float) $request->input('diskon', 0),
                (float) $request->input('biaya_tambahan', 0),
                $tanggalTerima
            );

            $transaksi = new TransaksiLaundry([
                'pelanggan_id' => $request->pelanggan_id,
                'user_id' => auth()->id(),
                'tanggal_terima' => $tanggalTerima,
                'estimasi_selesai' => $calc['estimasi_selesai'],
                'status_proses' => 'antre',
                'subtotal_awal' => $calc['subtotal_awal'],
                'diskon' => $calc['diskon'],
                'biaya_tambahan' => $calc['biaya_tambahan'],
                'total_biaya' => $calc['total_biaya'],
                'status_bayar' => 'belum_lunas',
                'catatan' => $request->catatan,
            ]);
            $transaksi->no_resi = $this->generateNoResi();
            $transaksi->save();

            foreach ($calc['items'] as $item) {
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->id,
                    'paket_id' => $item['paket_id'],
                    'nama_paket' => $item['nama_paket'],
                    'jenis_satuan' => $item['jenis_satuan'],
                    'jumlah_asli' => $item['jumlah_asli'],
                    'harga_satuan' => $item['harga_satuan'],
                    'jumlah_berat' => $item['jumlah_berat'],
                    'subtotal' => $item['subtotal'],
                    'catatan_pakaian' => $item['catatan_pakaian'],
                ]);
            }

            $this->statusService->catatAwal($transaksi);

            AuditService::log(
                'transaksi_dibuat',
                $transaksi,
                "Membuat transaksi baru {$transaksi->no_resi}",
                null,
                [
                    'no_resi' => $transaksi->no_resi,
                    'pelanggan_id' => $transaksi->pelanggan_id,
                    'total_biaya' => (float) $transaksi->total_biaya,
                ]
            );

            return $transaksi;
        });

        return redirect()->route('transaksi.show', $transaksi)
            ->with('success', "Transaksi {$transaksi->no_resi} berhasil dibuat.");
    }

    public function show(TransaksiLaundry $transaksi): View
    {
        $transaksi->load(['pelanggan', 'user', 'detailTransaksi', 'pembayaran.verifikator', 'keluhan', 'serahTerima.petugas', 'riwayatStatus.user']);

        return view('transaksi.show', compact('transaksi'));
    }

    public function updateStatus(Request $request, TransaksiLaundry $transaksi): JsonResponse|RedirectResponse
    {
        $transaksi->refresh();
        $nextStatus = $this->statusService->nextStatus($transaksi);

        if ($nextStatus === null) {
            $message = 'Status tidak dapat diubah, transaksi sudah selesai.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        if ($request->has('status_proses') && $request->status_proses !== $nextStatus) {
            $message = "Transisi status tidak valid. Status berikutnya yang diizinkan adalah '{$nextStatus}'.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $newStatus = $this->statusService->lanjutkan($transaksi);

        if ($request->expectsJson()) {
            return response()->json(['status_proses' => $newStatus], 200);
        }

        return back()->with('success', 'Status transaksi berhasil diperbarui.');
    }

    public function nota(TransaksiLaundry $transaksi): View
    {
        $transaksi->load(['pelanggan', 'user', 'detailTransaksi']);

        return view('transaksi.nota', compact('transaksi'));
    }

    private function generateNoResi(): string
    {
        $today = now()->format('Ymd');
        $prefix = "LDR-{$today}-";

        $latest = TransaksiLaundry::where('no_resi', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('no_resi')
            ->first();

        $nextNum = $latest
            ? ((int) substr($latest->no_resi, -4)) + 1
            : 1;

        return $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
    }
}
