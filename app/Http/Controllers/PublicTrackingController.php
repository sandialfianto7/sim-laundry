<?php

namespace App\Http\Controllers;

use App\Models\TransaksiLaundry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTrackingController extends Controller
{
    public function index(Request $request): View
    {
        $rawResi = $request->query('resi', '');
        $rawTelepon = $request->query('telepon', '');
        $resi = is_string($rawResi) ? trim($rawResi) : '';
        $telepon = is_string($rawTelepon) ? trim($rawTelepon) : '';
        $transaksi = null;
        $error = null;

        if ($resi !== '' || $telepon !== '') {
            $validated = $request->validate([
                'resi' => ['required', 'string', 'max:30'],
                'telepon' => ['required', 'digits:4'],
            ]);

            $transaksi = TransaksiLaundry::where('no_resi', $validated['resi'])
                ->whereHas('pelanggan')
                ->with(['detailTransaksi', 'pelanggan'])
                ->first();

            if ($transaksi) {
                $digits = preg_replace('/\D+/', '', (string) ($transaksi->pelanggan->no_telepon ?? ''));

                if (! str_ends_with($digits, $validated['telepon'])) {
                    $transaksi = null;
                }
            }

            if (! $transaksi) {
                $error = 'Nomor resi atau 4 digit terakhir telepon tidak cocok. Periksa nota Anda.';
            }
        }

        return view('public.track', compact('resi', 'telepon', 'transaksi', 'error'));
    }
}
