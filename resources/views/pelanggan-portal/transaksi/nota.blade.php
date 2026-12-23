@extends('layouts.print')

@section('title', 'Nota ' . $transaksi->no_resi)

@section('content')
<div class="text-center mt-3 no-print">
    <button type="button" class="btn btn-primary btn-sm" data-print-nota>
        <i class="bi bi-printer me-1"></i>Cetak Nota
    </button>
    <a href="{{ route('pelanggan.transaksi.show', $transaksi) }}" class="btn btn-outline-secondary btn-sm">
        Kembali
    </a>
</div>

<div class="sim-nota-container">
    <div class="text-center mb-2">
        <div class="fw-bold fs-6">SIM LAUNDRY</div>
        <div>Jl. Kebersihan No. 10, Jakarta</div>
        <div>Telp: 0812-0000-0000</div>
    </div>

    <div class="sim-nota-divider"></div>

    <div>
        <div>No. Resi : <strong>{{ $transaksi->no_resi }}</strong></div>
        <div>Tanggal  : {{ $transaksi->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</div>
        <div>Estimasi : {{ $transaksi->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</div>
        <div>Pelanggan: {{ $transaksi->pelanggan->nama ?? '-' }}</div>
    </div>

    <div class="sim-nota-divider"></div>

    <table class="w-100" style="border-collapse: collapse;">
        <tbody>
            @foreach($transaksi->detailTransaksi as $detail)
                <tr>
                    <td colspan="2" class="fw-bold pt-1">{{ $detail->nama_paket }}</td>
                </tr>
                <tr>
                    <td>{{ rtrim(rtrim(number_format($detail->jumlah_berat, 2, ',', '.'), '0'), ',') }} {{ $detail->jenis_satuan }} x {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                    <td class="text-end">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($transaksi->isPesananCustom())
        <div class="sim-nota-divider"></div>
        <table class="w-100 small">
            <tr><td>Berat perkiraan</td><td class="text-end">{{ $transaksi->berat_total }} kg ({{ $transaksi->jumlah_item }} item)</td></tr>
            <tr><td>Cuci</td><td class="text-end">Rp {{ number_format($transaksi->biaya_cuci, 0, ',', '.') }}</td></tr>
            @if($transaksi->tambahan_setrika)
                <tr><td>Setrika</td><td class="text-end">Rp {{ number_format($transaksi->biaya_setrika, 0, ',', '.') }}</td></tr>
            @endif
            @if($transaksi->pakaiKurir())
                <tr><td>Ongkir kurir ({{ $transaksi->jarak_km }} km)</td><td class="text-end">Rp {{ number_format($transaksi->biaya_ongkir, 0, ',', '.') }}</td></tr>
            @endif
        </table>
    @endif

    <div class="sim-nota-divider"></div>

    <table class="w-100">
        @if((float) $transaksi->diskon > 0 || (float) $transaksi->biaya_tambahan > 0)
            <tr>
                <td>Subtotal</td>
                <td class="text-end">Rp {{ number_format($transaksi->subtotal_awal ?: $transaksi->total_biaya, 0, ',', '.') }}</td>
            </tr>
            @if((float) $transaksi->diskon > 0)
                <tr>
                    <td>Diskon</td>
                    <td class="text-end">- Rp {{ number_format($transaksi->diskon, 0, ',', '.') }}</td>
                </tr>
            @endif
            @if((float) $transaksi->biaya_tambahan > 0)
                <tr>
                    <td>Biaya Tambahan</td>
                    <td class="text-end">+ Rp {{ number_format($transaksi->biaya_tambahan, 0, ',', '.') }}</td>
                </tr>
            @endif
        @endif
        <tr>
            <td class="fw-bold">TOTAL</td>
            <td class="text-end fw-bold">Rp {{ number_format($transaksi->total_biaya, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Terbayar</td>
            <td class="text-end">Rp {{ number_format($transaksi->totalTerbayar(), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Sisa</td>
            <td class="text-end">Rp {{ number_format($transaksi->sisaTagihan(), 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Status Bayar</td>
            <td class="text-end text-uppercase fw-bold">{{ $transaksi->status_bayar === 'lunas' ? 'LUNAS' : 'BELUM LUNAS' }}</td>
        </tr>
    </table>

    <div class="sim-nota-divider"></div>

    <div class="text-center my-2">
        <div class="border d-inline-block p-2 small" style="border-style: dashed !important;">
            <i class="bi bi-qr-code fs-2"></i>
            <div style="font-size: 9px;">{{ $transaksi->no_resi }}</div>
        </div>
    </div>

    <div class="text-center small">
        <div>Terima kasih atas kepercayaan Anda!</div>
        <div>Simpan nota ini sebagai bukti pengambilan.</div>
    </div>
</div>
@endsection
