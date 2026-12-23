<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('laporan.index', $data);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $data = $this->buildReportData($request);
        $tanggalAwal = $data['tanggalAwal'];
        $tanggalAkhir = $data['tanggalAkhir'];

        $transaksis = TransaksiLaundry::with(['pelanggan', 'detailTransaksi', 'pembayaran'])
            ->whereBetween(DB::raw('DATE(tanggal_terima)'), [$tanggalAwal, $tanggalAkhir])
            ->orderBy('tanggal_terima')
            ->get();

        $filename = "laporan_laundry_{$tanggalAwal}_sd_{$tanggalAkhir}.csv";

        return response()->streamDownload(function () use ($data, $transaksis, $tanggalAwal, $tanggalAkhir) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN OPERASIONAL SIM LAUNDRY']);
            fputcsv($out, ['Periode', "{$tanggalAwal} s.d. {$tanggalAkhir}"]);
            fputcsv($out, ['Jumlah Transaksi', $data['jumlahTransaksi']]);
            fputcsv($out, ['Nilai Pesanan (Tagihan)', number_format((float) $data['nilaiPesanan'], 2, '.', '')]);
            fputcsv($out, ['Penerimaan Aktual (Terverifikasi)', number_format((float) $data['penerimaanAktual'], 2, '.', '')]);
            fputcsv($out, ['Pembayaran Menunggu Verifikasi', number_format((float) $data['menungguVerifikasi'], 2, '.', '')]);
            fputcsv($out, ['Pembayaran Ditolak', number_format((float) $data['ditolakVerifikasi'], 2, '.', '')]);
            fputcsv($out, ['Total Berat (kg)', number_format((float) $data['totalKg'], 2, '.', '')]);
            fputcsv($out, ['Total Jumlah (pcs)', number_format((float) $data['totalPcs'], 0, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, [
                'No. Resi',
                'Tanggal Terima (WIB)',
                'Pelanggan',
                'Status Proses',
                'Status Bayar',
                'Berat (kg)',
                'Jumlah (pcs)',
                'Nilai Tagihan (Rp)',
                'Terbayar Terverifikasi (Rp)',
            ]);

            foreach ($transaksis as $trx) {
                $kg = $trx->detailTransaksi->where('jenis_satuan', 'kg')->sum('jumlah_berat');
                $pcs = $trx->detailTransaksi->where('jenis_satuan', 'pcs')->sum('jumlah_berat');
                $terbayar = $trx->pembayaran->where('status_verifikasi', 'terverifikasi')->sum('jumlah');

                fputcsv($out, array_map([$this, 'safeCsvCell'], [
                    $trx->no_resi,
                    $trx->tanggal_terima?->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                    $trx->pelanggan->nama ?? '-',
                    $trx->status_proses,
                    $trx->status_bayar,
                    number_format((float) $kg, 2, '.', ''),
                    number_format((float) $pcs, 0, '.', ''),
                    number_format((float) $trx->total_biaya, 2, '.', ''),
                    number_format((float) $terbayar, 2, '.', ''),
                ]));
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah CSV formula injection saat berkas dibuka di Excel/Sheets.
     */
    private function safeCsvCell($value): string
    {
        $value = (string) $value;

        if ($value !== '' && preg_match('/^[\s]*[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    private function buildReportData(Request $request): array
    {
        $request->validate([
            'tanggal_awal' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_awal'],
        ]);

        $tanggalAwal = $this->dateFilter($request, 'tanggal_awal') ?? now()->startOfMonth()->toDateString();
        $tanggalAkhir = $this->dateFilter($request, 'tanggal_akhir') ?? now()->toDateString();

        $transaksiQuery = TransaksiLaundry::whereBetween(
            DB::raw('DATE(tanggal_terima)'),
            [$tanggalAwal, $tanggalAkhir]
        );

        $jumlahTransaksi = (clone $transaksiQuery)->count();
        $nilaiPesanan = (clone $transaksiQuery)->sum('total_biaya');

        $detailStats = DB::table('detail_transaksi')
            ->join('transaksi_laundry', 'detail_transaksi.transaksi_id', '=', 'transaksi_laundry.id')
            ->whereBetween(DB::raw('DATE(transaksi_laundry.tanggal_terima)'), [$tanggalAwal, $tanggalAkhir])
            ->selectRaw("
                SUM(CASE WHEN detail_transaksi.jenis_satuan = 'kg' THEN detail_transaksi.jumlah_berat ELSE 0 END) as total_kg,
                SUM(CASE WHEN detail_transaksi.jenis_satuan = 'pcs' THEN detail_transaksi.jumlah_berat ELSE 0 END) as total_pcs
            ")
            ->first();

        $totalKg = (float) ($detailStats->total_kg ?? 0);
        $totalPcs = (float) ($detailStats->total_pcs ?? 0);

        $penerimaanAktual = (float) Pembayaran::where('status_verifikasi', 'terverifikasi')
            ->whereBetween(DB::raw('DATE(tanggal_bayar)'), [$tanggalAwal, $tanggalAkhir])
            ->sum('jumlah');

        $menungguVerifikasi = (float) Pembayaran::where('status_verifikasi', 'menunggu')
            ->whereBetween(DB::raw('DATE(tanggal_bayar)'), [$tanggalAwal, $tanggalAkhir])
            ->sum('jumlah');

        $ditolakVerifikasi = (float) Pembayaran::where('status_verifikasi', 'ditolak')
            ->whereBetween(DB::raw('DATE(tanggal_bayar)'), [$tanggalAwal, $tanggalAkhir])
            ->sum('jumlah');

        $diffDays = Carbon::parse($tanggalAwal)->diffInDays(Carbon::parse($tanggalAkhir));
        $breakdown = null;

        if ($diffDays <= 31) {
            $breakdown = DB::table('transaksi_laundry')
                ->whereBetween(DB::raw('DATE(tanggal_terima)'), [$tanggalAwal, $tanggalAkhir])
                ->selectRaw('DATE(tanggal_terima) as tanggal, COUNT(*) as jumlah, SUM(total_biaya) as total')
                ->groupBy(DB::raw('DATE(tanggal_terima)'))
                ->orderBy('tanggal')
                ->get();
        }

        return compact(
            'tanggalAwal',
            'tanggalAkhir',
            'jumlahTransaksi',
            'nilaiPesanan',
            'totalKg',
            'totalPcs',
            'penerimaanAktual',
            'menungguVerifikasi',
            'ditolakVerifikasi',
            'breakdown'
        );
    }
}
