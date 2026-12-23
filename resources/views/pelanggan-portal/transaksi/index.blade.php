@extends('layouts.pelanggan')

@section('title', 'Riwayat & Lacak Cucian')

@section('content')
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h1 class="h6 fw-bold mb-0">
            <i class="bi bi-search me-2 text-primary"></i>Cari & Filter Riwayat Cucian Saya
        </h1>
    </div>
    <div class="card-body">
        <form action="{{ route('pelanggan.transaksi.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="riwayatResi" class="form-label small fw-medium mb-1">Nomor Resi</label>
                <input type="text" id="riwayatResi" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Contoh: LDR-2026...">
            </div>
            <div class="col-6 col-md-2">
                <label for="riwayatStatus" class="form-label small fw-medium mb-1">Status Cucian</label>
                <select id="riwayatStatus" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="antre" {{ request('status') === 'antre' ? 'selected' : '' }}>Antre</option>
                    <option value="cuci" {{ request('status') === 'cuci' ? 'selected' : '' }}>Cuci</option>
                    <option value="setrika" {{ request('status') === 'setrika' ? 'selected' : '' }}>Setrika</option>
                    <option value="siap_diambil" {{ request('status') === 'siap_diambil' ? 'selected' : '' }}>Siap Diambil</option>
                    <option value="diantar" {{ request('status') === 'diantar' ? 'selected' : '' }}>Diantar</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="riwayatStatusBayar" class="form-label small fw-medium mb-1">Status Bayar</label>
                <select id="riwayatStatusBayar" name="status_bayar" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="belum_lunas" {{ request('status_bayar') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                    <option value="lunas" {{ request('status_bayar') === 'lunas' ? 'selected' : '' }}>Lunas</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="riwayatTanggalAwal" class="form-label small fw-medium mb-1">Dari Tanggal</label>
                <input type="date" id="riwayatTanggalAwal" name="tanggal_awal" value="{{ request('tanggal_awal') }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Cari</button>
                <a href="{{ route('pelanggan.transaksi.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Transaksi ({{ $transaksis->total() }})
        </h2>
        <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-bag-plus me-1"></i>Buat Pesanan
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead>
                <tr>
                    <th>No. Resi</th>
                    <th>Tanggal Terima</th>
                    <th>Estimasi Selesai</th>
                    <th>Total Biaya</th>
                    <th>Status Proses</th>
                    <th>Status Bayar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksis as $trx)
                    <tr>
                        <td class="fw-semibold text-primary">{{ $trx->no_resi }}</td>
                        <td>{{ $trx->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</td>
                        <td>{{ $trx->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</td>
                        <td class="fw-medium">Rp {{ number_format($trx->total_biaya, 0, ',', '.') }}</td>
                        <td>@include('partials.status-badge', ['status' => $trx->status_proses])</td>
                        <td>@include('partials.bayar-badge', ['status' => $trx->status_bayar])</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('pelanggan.transaksi.show', $trx) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <a href="{{ route('pelanggan.transaksi.nota', $trx) }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-secondary" title="Cetak Ulang Nota"
                                   aria-label="Cetak ulang nota {{ $trx->no_resi }}">
                                    <i class="bi bi-printer" aria-hidden="true"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50" aria-hidden="true"></i>
                            <div>Tidak ada riwayat transaksi yang sesuai pencarian.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($transaksis->hasPages())
        <div class="card-footer bg-white">
            {{ $transaksis->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
