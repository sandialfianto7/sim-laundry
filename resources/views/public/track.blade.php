@extends('layouts.public')

@section('title', 'Lacak Pesanan')

@section('content')
    <section class="sim-public-section py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="text-center mb-4 sim-reveal">
                        <span class="sim-eyebrow"><span class="sim-pulse-dot"></span>Lacak tanpa login</span>
                        <h1 class="sim-section-title mt-3">Status cucian Anda</h1>
                        <p class="text-muted">Masukkan nomor resi dan 4 digit terakhir nomor telepon dari nota untuk melihat tahap proses terkini.</p>
                    </div>

                    <div class="card sim-glass-card p-4 p-md-5 sim-depth-card sim-reveal" data-4d data-4d-label="true">
                        <form action="{{ route('public.track') }}" method="GET" class="d-flex flex-column flex-sm-row gap-2">
                            <label for="resi" class="visually-hidden">Nomor resi</label>
                            <input type="text" class="form-control form-control-lg" id="resi" name="resi" value="{{ $resi }}" placeholder="LDR-YYYYMMDD-0001" required autofocus>
                            <label for="telepon" class="visually-hidden">4 digit terakhir telepon</label>
                            <input type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" class="form-control form-control-lg" id="telepon" name="telepon" value="{{ $telepon }}" placeholder="4 digit telepon" required>
                            <button type="submit" class="btn btn-primary btn-lg flex-shrink-0">
                                <i class="bi bi-search me-2"></i>Lacak
                            </button>
                        </form>

                        @include('partials.error-summary', ['errorScope' => 'track'])

                        @if($error)
                            <div class="alert alert-warning mt-4 mb-0" role="alert">
                                <i class="bi bi-exclamation-circle me-2"></i>{{ $error }}
                            </div>
                        @endif

                        @if($transaksi)
                            <div class="mt-4 pt-3 border-top">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <div class="small text-muted">Nomor Resi</div>
                                        <div class="h5 mb-0 sim-tabular">{{ $transaksi->no_resi }}</div>
                                    </div>
                                    @include('partials.status-badge', ['status' => $transaksi->status_proses])
                                </div>

                                <ul class="sim-timeline">
                                    @php
                                        $steps = [
                                            'antre'        => ['Antre', 'Cucian diterima dan menunggu proses.'],
                                            'cuci'         => ['Cuci', 'Cucian sedang dalam proses pencucian.'],
                                            'setrika'      => ['Setrika', 'Cucian sedang disetrika.'],
                                            'siap_diambil' => ['Siap Diambil', 'Cucian siap untuk diserahkan.'],
                                        ];
                                        if ($transaksi->pakaiKurir()) {
                                            $steps['diantar'] = ['Diantar', 'Cucian sedang dalam perjalanan bersama kurir.'];
                                        }
                                        $steps['selesai'] = ['Selesai', 'Pesanan telah selesai.'];
                                        $keys = array_keys($steps);
                                        $currentIdx = max(0, array_search($transaksi->status_proses, $keys, true));
                                    @endphp
                                    @foreach($steps as $key => $info)
                                        @php
                                            $index = $loop->index;
                                            $state = $index < $currentIdx ? 'completed' : ($index === $currentIdx ? 'current' : '');
                                        @endphp
                                        <li class="sim-timeline-item {{ $state }}" @if($state === 'current') aria-current="step" @endif>
                                            <span class="sim-timeline-dot" aria-hidden="true"></span>
                                            <div class="fw-semibold {{ $state === 'current' ? 'text-primary' : '' }}">
                                                {{ $info[0] }}
                                                @if($state === 'completed')<span class="visually-hidden"> — Selesai</span>
                                                @elseif($state === 'current')<span class="visually-hidden"> — Saat ini</span>@endif
                                            </div>
                                            <div class="small text-muted">{{ $info[1] }}</div>
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="row g-3 mt-3 small">
                                    <div class="col-sm-6">
                                        <div class="text-muted">Tanggal Terima</div>
                                        <div class="fw-medium">{{ $transaksi->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="text-muted">Estimasi Selesai</div>
                                        <div class="fw-medium">{{ $transaksi->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</div>
                                    </div>
                                    @foreach($transaksi->detailTransaksi as $detail)
                                        <div class="col-sm-6">
                                            <div class="text-muted">{{ $detail->nama_paket }}</div>
                                            <div class="fw-medium">{{ $detail->jumlah_berat }} {{ $detail->jenis_satuan }}</div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="alert alert-info mt-4 mb-0 small" role="status">
                                    <i class="bi bi-person-lock me-2"></i>Detail lengkap dan pembayaran hanya tersedia setelah masuk ke akun pelanggan.
                                    <button type="button" class="btn btn-sm btn-outline-primary ms-2" data-open-auth="signin">Masuk</button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
