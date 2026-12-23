@extends('layouts.pelanggan')

@section('title', 'Detail Transaksi ' . $transaksi->no_resi)

@section('content')
@php
    $steps = [
        'antre' => ['label' => 'Antre', 'desc' => 'Cucian telah diterima dan masuk antrean.'],
        'cuci' => ['label' => 'Cuci', 'desc' => 'Cucian sedang dalam proses pencucian.'],
        'setrika' => ['label' => 'Setrika', 'desc' => 'Cucian sedang disetrika dan dirapikan.'],
        'siap_diambil' => ['label' => 'Siap Diambil', 'desc' => 'Cucian sudah selesai dan siap diserahkan.'],
    ];
    if ($transaksi->pakaiKurir()) {
        $steps['diantar'] = ['label' => 'Diantar', 'desc' => 'Cucian sedang dalam perjalanan bersama kurir.'];
        $selesaiDesc = 'Cucian telah sampai ke alamat pelanggan.';
    } else {
        $selesaiDesc = 'Cucian telah diserahkan langsung ke pelanggan di laundry.';
    }
    $steps['selesai'] = ['label' => 'Selesai', 'desc' => $selesaiDesc];
    $stepKeys = array_keys($steps);
    $currentIdx = array_search($transaksi->status_proses, $stepKeys);
    $sisaTagihan = $transaksi->sisaTagihan();
    $sisaTersedia = $sisaTersedia ?? $transaksi->sisaTersedia();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="text-muted small">No. Resi:</span>
        <span class="fw-bold fs-5 ms-1">{{ $transaksi->no_resi }}</span>
    </div>
    <div class="d-flex gap-2">
        @if($transaksi->bisaChat())
            <a href="{{ route('pelanggan.chat.show', $transaksi) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-chat-dots me-1"></i>Chat Kasir
            </a>
        @endif
        <a href="{{ route('pelanggan.transaksi.nota', $transaksi) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Lihat Nota
        </a>
        <a href="{{ route('pelanggan.transaksi.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

@if($transaksi->isPesananCustom())
    <div class="card mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Detail Pesanan Custom</h2>
        </div>
        <div class="card-body">
            <div class="row g-3 small">
                <div class="col-6 col-md-3"><span class="text-muted d-block">Berat per Item</span><strong>{{ rtrim(rtrim(number_format($transaksi->berat_per_item, 2, ',', '.'), '0'), ',') }} kg</strong></div>
                <div class="col-6 col-md-3"><span class="text-muted d-block">Jumlah Item</span><strong>{{ $transaksi->jumlah_item }}</strong></div>
                <div class="col-6 col-md-3"><span class="text-muted d-block">Total Berat</span><strong>{{ rtrim(rtrim(number_format($transaksi->berat_total, 2, ',', '.'), '0'), ',') }} kg</strong></div>
                <div class="col-6 col-md-3"><span class="text-muted d-block">Setrika</span><strong>{{ $transaksi->tambahan_setrika ? 'Ya' : 'Tidak' }}</strong></div>
                <div class="col-12 col-md-6"><span class="text-muted d-block">Metode Pengiriman</span><strong>{{ $transaksi->pakaiKurir() ? 'Antar-jemput kurir' : 'Antar sendiri' }}</strong></div>
                @if($transaksi->pakaiKurir())
                    <div class="col-12 col-md-6"><span class="text-muted d-block">Estimasi Jarak</span><strong>{{ number_format($transaksi->jarak_km, 2, ',', '.') }} km</strong></div>
                    <div class="col-12 col-md-4"><span class="text-muted d-block">Biaya Cuci</span><strong>Rp {{ number_format($transaksi->biaya_cuci, 0, ',', '.') }}</strong></div>
                    <div class="col-12 col-md-4"><span class="text-muted d-block">Biaya Setrika</span><strong>Rp {{ number_format($transaksi->biaya_setrika, 0, ',', '.') }}</strong></div>
                    <div class="col-12 col-md-4"><span class="text-muted d-block">Biaya Ongkir</span><strong>Rp {{ number_format($transaksi->biaya_ongkir, 0, ',', '.') }}</strong></div>
                @endif
            </div>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <!-- Detail Paket -->
        <div class="card mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Rincian Cucian</h2>
                @include('partials.bayar-badge', ['status' => $transaksi->status_bayar])
            </div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Paket Layanan</th>
                            <th>Harga Satuan</th>
                            <th>Jumlah</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaksi->detailTransaksi as $detail)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $detail->nama_paket }}</div>
                                    @if($detail->catatan_pakaian)
                                        <small class="text-muted">{{ $detail->catatan_pakaian }}</small>
                                    @endif
                                </td>
                                <td>Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }} / {{ $detail->jenis_satuan }}</td>
                                <td>{{ rtrim(rtrim(number_format($detail->jumlah_berat, 2, ',', '.'), '0'), ',') }} {{ $detail->jenis_satuan }}</td>
                                <td class="text-end fw-medium">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="3" class="text-end">Total Biaya</th>
                            <th class="text-end text-primary fs-5">Rp {{ number_format($transaksi->total_biaya, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Riwayat Pembayaran -->
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Riwayat Pembayaran</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Catatan</th>
                            <th class="text-end">Bukti</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi->pembayaran as $bayar)
                            <tr>
                                <td class="small">{{ $bayar->tanggal_bayar?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</td>
                                <td class="text-uppercase small fw-semibold">{{ $bayar->metode }}</td>
                                <td>Rp {{ number_format($bayar->jumlah, 0, ',', '.') }}</td>
                                <td>
                                    @if($bayar->status_verifikasi === 'terverifikasi')
                                        <span class="badge bg-success">Terverifikasi</span>
                                    @elseif($bayar->status_verifikasi === 'ditolak')
                                        <span class="badge bg-danger">Ditolak</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
                                    @endif
                                </td>
                                <td class="small text-danger">{{ $bayar->catatan_kasir ?? '-' }}</td>
                                <td class="text-end">
                                    @if($bayar->bukti_transfer)
                                        <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener"
                                           class="btn btn-sm btn-outline-secondary"
                                           aria-label="Lihat bukti transfer {{ $bayar->tanggal_bayar?->translatedFormat('d F Y') }}">
                                            <i class="bi bi-paperclip me-1"></i>Lihat
                                        </a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">Belum ada pembayaran tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Ajukan Keluhan -->
        <div class="card">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Keluhan untuk Pesanan Ini</h2>
                <a href="{{ route('pelanggan.keluhan.index') }}" class="btn btn-sm btn-outline-secondary">Semua Keluhan</a>
            </div>
            <div class="card-body">
                @if($transaksi->keluhan->count())
                    <div class="mb-3">
                        @foreach($transaksi->keluhan as $k)
                            <div class="border rounded-3 p-3 mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-muted">{{ $k->tanggal_keluhan?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</small>
                                    <span class="badge bg-{{ $k->status === 'selesai' ? 'success' : ($k->status === 'diproses' ? 'primary' : 'warning text-dark') }}">
                                        {{ ucfirst($k->status) }}
                                    </span>
                                </div>
                                <p class="mb-1">{{ $k->isi_keluhan }}</p>
                                <a href="{{ route('pelanggan.keluhan.show', $k) }}" class="small text-decoration-none">Lihat detail &rarr;</a>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('pelanggan.keluhan.store', $transaksi) }}" method="POST" data-loading>
                    @csrf
                    <div class="mb-3">
                        <label for="isi_keluhan" class="form-label small fw-medium">Sampaikan Keluhan Baru</label>
                        <textarea id="isi_keluhan" name="isi_keluhan" rows="3"
                                  class="form-control @error('isi_keluhan') is-invalid @enderror"
                                  placeholder="Tuliskan keluhan Anda terkait pesanan ini..." required>{{ old('isi_keluhan') }}</textarea>
                        @error('isi_keluhan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm" data-loading-text="Mengirim...">
                        <i class="bi bi-send me-1"></i>Kirim Keluhan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Timeline Status & Upload Bukti Transfer -->
    <div class="col-12 col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Lacak Status Cucian</h2>
            </div>
            <div class="card-body">
                <ul class="sim-timeline">
                    @foreach($steps as $key => $info)
                        @php
                            $idx = $loop->index;
                            $state = $idx < $currentIdx ? 'completed' : ($idx === $currentIdx ? 'current' : '');
                        @endphp
                        <li class="sim-timeline-item {{ $state }}" @if($state === 'current') aria-current="step" @endif>
                            <span class="sim-timeline-dot" aria-hidden="true"></span>
                            <div class="fw-semibold {{ $state === 'current' ? 'text-primary' : '' }}">
                                {{ $info['label'] }}
                                @if($state === 'completed')<span class="visually-hidden"> — Selesai</span>
                                @elseif($state === 'current')<span class="visually-hidden"> — Saat ini</span>@endif
                            </div>
                            <div class="small text-muted">{{ $info['desc'] }}</div>
                        </li>
                    @endforeach
                </ul>

                <hr>
                <div class="small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Tanggal Terima</span>
                        <span class="fw-medium">{{ $transaksi->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Estimasi Selesai</span>
                        <span class="fw-medium">{{ $transaksi->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Total Terbayar</span>
                        <span class="fw-semibold text-success">Rp {{ number_format($transaksi->totalTerbayar(), 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Sisa Tagihan</span>
                        <span class="fw-bold text-danger">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Riwayat Perubahan Status</h2>
            </div>
            <div class="card-body">
                @forelse($transaksi->riwayatStatus as $riwayat)
                    <div class="border-start border-2 ps-3 pb-3 mb-3 @if($loop->last) border-primary @else border-light @endif">
                        <div class="d-flex flex-wrap justify-content-between gap-1">
                            <span class="fw-semibold small">{{ $riwayat->label_status_dari }} <i class="bi bi-arrow-right mx-1 text-muted"></i> {{ $riwayat->label_status_ke }}</span>
                            <span class="text-muted small">{{ $riwayat->waktu?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i') }} WIB</span>
                        </div>
                        @if($riwayat->keterangan)
                            <div class="small text-muted mt-1">{{ $riwayat->keterangan }}</div>
                        @endif
                        @if($riwayat->user)
                            <div class="small text-muted mt-1"><i class="bi bi-person me-1"></i>{{ $riwayat->user->name }}</div>
                        @endif
                    </div>
                @empty
                    <div class="small text-muted mb-0">
                        Pesanan diterima pada {{ $transaksi->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i') }} WIB.
                    </div>
                @endforelse
            </div>
        </div>

        @if($sisaTersedia > 0)
            <div class="card">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Unggah Bukti Transfer</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('pelanggan.pembayaran.store', $transaksi) }}" method="POST" enctype="multipart/form-data" data-loading>
                        @csrf
                        <input type="hidden" name="metode" value="transfer">

                        <div class="mb-3">
                            <label for="jumlah" class="form-label small fw-medium">Jumlah Transfer (Rp) <span class="text-danger">*</span></label>
                            <input type="number" id="jumlah" name="jumlah"
                                   value="{{ old('jumlah', (int) $sisaTersedia) }}"
                                   min="1" step="1"
                                   class="form-control @error('jumlah') is-invalid @enderror" required>
                            @error('jumlah')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="bukti_transfer" class="form-label small fw-medium">Bukti Transfer (JPG/PNG/PDF, maks 2MB) <span class="text-danger">*</span></label>
                            <input type="file" id="bukti_transfer" name="bukti_transfer"
                                   class="form-control @error('bukti_transfer') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.pdf" required>
                            @error('bukti_transfer')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100" data-loading-text="Mengunggah...">
                            <i class="bi bi-upload me-1"></i>Kirim Bukti Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        @elseif($sisaTagihan > 0)
            <div class="card">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Pembayaran Menunggu Verifikasi</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-0">
                        Bukti transfer sudah dikirim dan sedang diverifikasi kasir.
                        Unggah bukti baru tidak diperlukan sampai status pembayaran diperbarui.
                    </p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
