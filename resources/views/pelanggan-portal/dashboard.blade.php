@extends('layouts.pelanggan')

@section('title', 'Pesanan Saya')

@section('content')
<div class="sim-hero-banner sim-hero-signal p-4 mb-4">
    <span class="sim-hero-ring"></span><span class="sim-hero-spark sim-hero-spark-a"></span><span class="sim-hero-spark sim-hero-spark-b"></span>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 1;">
        <div>
            <div class="small text-white-50 mb-1">
                <i class="bi bi-geo-alt me-1"></i>Portal Pelanggan • {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}
            </div>
            <h1 class="h4 fw-bold mb-1">Halo, {{ $pelanggan->nama ?? auth()->user()->name }}!</h1>
            <p class="small text-white-50 mb-0">Pantau progres cucian Anda secara real-time, unggah bukti transfer, atau ajukan keluhan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-primary fw-semibold btn-sm">
                <i class="bi bi-bag-plus me-1"></i>Buat Pesanan
            </a>
            <a href="{{ route('pelanggan.transaksi.index') }}" class="btn btn-warning fw-semibold text-dark btn-sm">
                <i class="bi bi-clock-history me-1"></i>Riwayat Transaksi
            </a>
            <a href="{{ route('pelanggan.keluhan.index') }}" class="btn btn-outline-light btn-sm">
                <i class="bi bi-chat-left-text me-1"></i>Keluhan Saya
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-basket me-2 text-primary"></i>Pesanan Aktif ({{ $aktifOrders->count() }})
        </h2>
    </div>
    <div class="card-body sim-perspective-stage">
        @forelse($aktifOrders as $order)
            <div class="border rounded-3 p-3 p-md-4 mb-3 sim-depth-card sim-glass-card sim-reveal bg-white {{ $loop->last ? 'mb-0' : '' }}" data-tilt>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <span class="fw-bold text-primary fs-6">{{ $order->no_resi }}</span>
                        <span class="text-muted small ms-2">
                            <i class="bi bi-calendar-event me-1"></i>Diterima: {{ $order->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }} WIB
                        </span>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        @include('partials.status-badge', ['status' => $order->status_proses])
                        @include('partials.bayar-badge', ['status' => $order->status_bayar])
                    </div>
                </div>

                @php
                    $sisaTagihan = isset($order->total_terbayar)
                        ? max(0, (float) $order->total_biaya - (float) $order->total_terbayar)
                        : $order->sisaTagihan();
                @endphp
                <div class="row g-2 small text-muted mb-3 bg-light rounded-3 p-2">
                    <div class="col-md-4">
                        Estimasi Selesai: <strong class="text-dark">{{ $order->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</strong>
                    </div>
                    <div class="col-md-4">
                        Total Biaya: <strong class="text-dark">Rp {{ number_format($order->total_biaya, 0, ',', '.') }}</strong>
                    </div>
                    <div class="col-md-4">
                        Sisa Tagihan: <strong class="{{ $sisaTagihan > 0 ? 'text-danger' : 'text-success' }}">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('pelanggan.transaksi.show', $order) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-eye me-1"></i>Lacak & Detail
                    </a>
                    <a href="{{ route('pelanggan.transaksi.nota', $order) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-printer me-1"></i>Lihat Nota
                    </a>
                </div>
            </div>
        @empty
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2 text-primary opacity-50"></i>
                <div class="fw-medium mb-1">Tidak ada cucian yang sedang diproses saat ini.</div>
                <div class="small mb-3">Seluruh pesanan selesai dapat dilihat pada menu Riwayat Transaksi.</div>
                <a href="{{ route('pelanggan.transaksi.index') }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-clock-history me-1"></i>Lihat Riwayat Transaksi
                </a>
            </div>
        @endforelse
    </div>
</div>
@endsection
