@extends('layouts.app')

@section('title', 'Daftar Transaksi')

@section('content')
@php
    $safeQuery = fn ($key) => is_string(request($key)) ? request($key) : '';
@endphp
@if($siapDiambilCount > 0 && $safeQuery('status') !== 'siap_diambil')
    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" role="alert">
        <div>
            <i class="bi bi-alarm-fill me-2"></i>
            Ada <strong>{{ $siapDiambilCount }}</strong> cucian berstatus <strong>Siap Diambil</strong> yang menunggu pelanggan.
        </div>
        <a href="{{ route('transaksi.index', ['status' => 'siap_diambil']) }}" class="btn btn-sm btn-success">
            Tampilkan Siap Diambil
        </a>
    </div>
@endif

<div class="card mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-search me-2 text-primary"></i>Pencarian & Filter Transaksi
        </h2>
        <a href="{{ route('transaksi.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Transaksi Baru
        </a>
    </div>
    <div class="card-body">
        <form action="{{ route('transaksi.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="transaksiKeyword" class="form-label small fw-medium mb-1">Kata Kunci (Resi / Nama / No. HP)</label>
                <input type="text" id="transaksiKeyword" name="q" value="{{ $safeQuery('q') }}" class="form-control form-control-sm" placeholder="Contoh: LDR-2026... atau Budi">
            </div>
            <div class="col-6 col-md-2">
                <label for="transaksiStatus" class="form-label small fw-medium mb-1">Status Cucian</label>
                <select id="transaksiStatus" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="antre" {{ $safeQuery('status') === 'antre' ? 'selected' : '' }}>Antre</option>
                    <option value="cuci" {{ $safeQuery('status') === 'cuci' ? 'selected' : '' }}>Cuci</option>
                    <option value="setrika" {{ $safeQuery('status') === 'setrika' ? 'selected' : '' }}>Setrika</option>
                    <option value="siap_diambil" {{ $safeQuery('status') === 'siap_diambil' ? 'selected' : '' }}>Siap Diambil</option>
                    <option value="diantar" {{ $safeQuery('status') === 'diantar' ? 'selected' : '' }}>Diantar</option>
                    <option value="selesai" {{ $safeQuery('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="transaksiStatusBayar" class="form-label small fw-medium mb-1">Status Bayar</label>
                <select id="transaksiStatusBayar" name="status_bayar" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="belum_lunas" {{ $safeQuery('status_bayar') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                    <option value="lunas" {{ $safeQuery('status_bayar') === 'lunas' ? 'selected' : '' }}>Lunas</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="transaksiPaket" class="form-label small fw-medium mb-1">Paket Layanan</label>
                <select id="transaksiPaket" name="paket_id" class="form-select form-select-sm">
                    <option value="">Semua Paket</option>
                    @foreach($pakets as $paket)
                        <option value="{{ $paket->id }}" {{ $safeQuery('paket_id') == $paket->id ? 'selected' : '' }}>
                            {{ $paket->nama_paket }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="transaksiTanggalAwal" class="form-label small fw-medium mb-1">Dari Tanggal</label>
                <input type="date" id="transaksiTanggalAwal" name="tanggal_awal" value="{{ $safeQuery('tanggal_awal') }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label for="transaksiTanggalAkhir" class="form-label small fw-medium mb-1">Sampai Tanggal</label>
                <input type="date" id="transaksiTanggalAkhir" name="tanggal_akhir" value="{{ $safeQuery('tanggal_akhir') }}" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-funnel me-1"></i>Terapkan Filter
                </button>
                <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-receipt-cutoff me-2 text-primary"></i>Daftar Transaksi Laundry ({{ $transaksis->total() }})
        </h2>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-striped mb-0">
            <thead>
                <tr>
                    <th>No. Resi</th>
                    <th>Pelanggan</th>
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
                        <td>
                            <div class="fw-medium">{{ $trx->pelanggan->nama ?? '-' }}</div>
                            <div class="small text-muted">{{ $trx->pelanggan->no_telepon ?? '-' }}</div>
                        </td>
                        <td>{{ $trx->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</td>
                        <td>
                            {{ $trx->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}
                            @if($trx->status_proses === 'siap_diambil')
                                <div class="small text-success fw-medium">
                                    <i class="bi bi-alarm me-1"></i>Siap {{ ($trx->ready_at ?? $trx->updated_at)?->timezone('Asia/Jakarta')->locale('id')->diffForHumans() }}
                                </div>
                            @endif
                        </td>
                        <td class="fw-medium">Rp {{ number_format($trx->total_biaya, 0, ',', '.') }}</td>
                        <td>@include('partials.status-badge', ['status' => $trx->status_proses])</td>
                        <td>@include('partials.bayar-badge', ['status' => $trx->status_bayar])</td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('transaksi.show', $trx) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <a href="{{ route('transaksi.nota', $trx) }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-secondary" title="Cetak Ulang Nota"
                                   aria-label="Cetak ulang nota {{ $trx->no_resi }}">
                                    <i class="bi bi-printer" aria-hidden="true"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="bi bi-search fs-1 d-block mb-2 opacity-50" aria-hidden="true"></i>
                            <div class="fw-medium">Tidak ada transaksi yang cocok dengan pencarian atau filter.</div>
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
