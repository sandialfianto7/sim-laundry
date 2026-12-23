@extends('layouts.app')

@section('title', auth()->user()->isAdmin() ? 'Dashboard Admin' : 'Dashboard Kasir')

@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $waktu = now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y • H:i');
    $ribuan = fn ($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');

    $metrics = $isAdmin ? [
        [
            'label' => 'Penerimaan Bulan Ini',
            'value' => $ribuan($omzetBulanIni),
            'note'  => 'Hari ini: ' . $ribuan($penerimaanHariIni),
            'icon'  => 'bi-cash-stack',
            'tone'  => 'primary',
            'href'  => route('laporan.index'),
        ],
        [
            'label' => 'Nilai Pesanan',
            'value' => $ribuan($nilaiPesananBulanIni),
            'note'  => 'Order baru hari ini: ' . $baruHariIni,
            'icon'  => 'bi-receipt',
            'tone'  => 'violet',
            'href'  => route('transaksi.index'),
        ],
        [
            'label' => 'Dalam Proses',
            'value' => $dalamProses,
            'note'  => 'Siap diambil: ' . $siapDiambil,
            'icon'  => 'bi-arrow-repeat',
            'tone'  => 'info',
            'href'  => route('transaksi.index'),
        ],
        [
            'label' => 'Perlu Perhatian',
            'value' => $menungguVerifikasiCount + $keluhanAktifCount,
            'note'  => $menungguVerifikasiCount . ' transfer • ' . $keluhanAktifCount . ' keluhan',
            'icon'  => 'bi-exclamation-octagon',
            'tone'  => 'warning',
            'href'  => route('transaksi.index', ['status_bayar' => 'belum_lunas']),
        ],
    ] : [
        [
            'label' => 'Antrean',
            'value' => $antreCount,
            'note'  => 'Cuci & setrika: ' . $cuciSetrikaCount,
            'icon'  => 'bi-hourglass-split',
            'tone'  => 'primary',
            'href'  => route('transaksi.index', ['status' => 'antre']),
        ],
        [
            'label' => 'Siap Diambil',
            'value' => $siapDiambil,
            'note'  => 'Menunggu pelanggan',
            'icon'  => 'bi-bag-check-fill',
            'tone'  => 'success',
            'href'  => route('transaksi.index', ['status' => 'siap_diambil']),
        ],
        [
            'label' => 'Transfer Menunggu',
            'value' => $menungguVerifikasiCount,
            'note'  => 'Perlu verifikasi kasir',
            'icon'  => 'bi-shield-exclamation',
            'tone'  => 'warning',
            'href'  => route('transaksi.index', ['status_bayar' => 'belum_lunas']),
        ],
        [
            'label' => 'Penerimaan Hari Ini',
            'value' => $ribuan($penerimaanHariIni),
            'note'  => 'Order baru: ' . $baruHariIni,
            'icon'  => 'bi-cash-coin',
            'tone'  => 'info',
            'href'  => route('transaksi.index'),
        ],
    ];
@endphp

<div class="sim-dashboard">
    <header class="sim-dash-hero">
        <div class="sim-dash-hero__inner">
            <div class="sim-dash-hero__copy">
                <span class="sim-dash-eyebrow">
                    <span class="sim-dash-pulse" aria-hidden="true"></span>
                    {{ $isAdmin ? 'Panel Administrasi' : 'Panel Operasional' }}
                </span>
                <h2 class="sim-dash-hero__title">
                    {{ $isAdmin ? 'Ringkasan bisnis & operasional' : 'Operasional hari ini' }}
                </h2>
                <p class="sim-dash-hero__lead">
                    {{ $isAdmin
                        ? 'Pantau performa keuangan, beban operasional, dan aktivitas tim dalam satu layar.'
                        : 'Fokus pada antrean cucian, konfirmasi pembayaran, dan penyerahan pesanan.' }}
                </p>
                <div class="sim-dash-hero__meta">
                    <span><i class="bi bi-calendar3" aria-hidden="true"></i>{{ $waktu }} WIB</span>
                    <span><i class="bi bi-box-seam" aria-hidden="true"></i>{{ $paketAktifCount }} paket aktif</span>
                    <span><i class="bi bi-person-badge" aria-hidden="true"></i>{{ ucfirst(auth()->user()->role) }}</span>
                </div>
            </div>

            <div class="sim-dash-hero__actions">
                @if($isAdmin)
                    <a href="{{ route('laporan.index') }}" class="btn btn-primary">
                        <i class="bi bi-graph-up-arrow me-2"></i>Buka Laporan
                    </a>
                    <a href="{{ route('audit-log.index') }}" class="btn btn-outline-light">
                        <i class="bi bi-journal-check me-2"></i>Audit Aktivitas
                    </a>
                @else
                    <form action="{{ route('transaksi.index') }}" method="GET" class="sim-dash-search" role="search">
                        <label for="dashCari" class="visually-hidden">Cari transaksi</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                            <input type="text" id="dashCari" name="q" class="form-control" placeholder="Cari resi, pelanggan, atau no. HP">
                        </div>
                        <button type="submit" class="btn btn-outline-light">Cari</button>
                    </form>
                    <a href="{{ route('transaksi.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle-fill me-2"></i>Transaksi Baru
                    </a>
                @endif
            </div>
        </div>
    </header>

    <section aria-labelledby="simDashMetrics">
        <div class="sim-dash-section-head">
            <div>
                <h3 id="simDashMetrics">Metrik Utama</h3>
                <p>Indikator kunci yang diperbarui dari data operasional terkini.</p>
            </div>
            <span class="sim-dash-chip"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i>{{ $waktu }} WIB</span>
        </div>

        <div class="row g-3">
            @foreach($metrics as $metric)
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ $metric['href'] }}" class="sim-dash-metric" data-tone="{{ $metric['tone'] }}">
                        <span class="sim-dash-metric__top">
                            <span class="sim-dash-metric__label">{{ $metric['label'] }}</span>
                            <span class="sim-dash-metric__icon"><i class="bi {{ $metric['icon'] }}" aria-hidden="true"></i></span>
                        </span>
                        <span class="sim-dash-metric__value">{{ $metric['value'] }}</span>
                        <span class="sim-dash-metric__note">{{ $metric['note'] }}</span>
                        <span class="sim-dash-metric__bar" aria-hidden="true"></span>
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    <section class="row g-3" aria-label="Panel operasional">
        <div class="col-12 col-xl-7">
            <article class="sim-dash-panel h-100">
                <div class="sim-dash-panel__head">
                    <h3 class="sim-dash-panel__title">
                        <i class="bi bi-alarm-fill text-success" aria-hidden="true"></i>
                        Cucian Siap Diambil
                        <span class="sim-dash-count">{{ $siapDiambil }}</span>
                    </h3>
                    <a href="{{ route('transaksi.index', ['status' => 'siap_diambil']) }}" class="sim-dash-link">
                        Lihat semua <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="sim-dash-panel__body">
                    @forelse($pengingatSiapDiambil as $readyTrx)
                        @php
                            $readyTime = ($readyTrx->ready_at ?? $readyTrx->updated_at)?->timezone('Asia/Jakarta');
                            $jamTunggu = $readyTime ? (int) $readyTime->diffInHours(now('Asia/Jakarta')) : 0;
                            $isLama = $jamTunggu >= (int) config('laundry.ambang_pengingat_jam', 24);
                        @endphp
                        <div class="sim-dash-row">
                            <span class="sim-dash-avatar {{ $isLama ? 'is-warning' : 'is-success' }}">
                                <i class="bi bi-bag-check-fill" aria-hidden="true"></i>
                            </span>
                            <div class="sim-dash-row__main">
                                <div class="sim-dash-row__title">
                                    <a href="{{ route('transaksi.show', $readyTrx) }}">{{ $readyTrx->no_resi }}</a>
                                    <span class="sim-dash-row__sep" aria-hidden="true">•</span>
                                    <span>{{ $readyTrx->pelanggan->nama ?? '-' }}</span>
                                </div>
                                <div class="sim-dash-row__meta">
                                    <i class="bi bi-telephone" aria-hidden="true"></i>{{ $readyTrx->pelanggan->no_telepon ?? '-' }}
                                    <span class="sim-dash-row__sep" aria-hidden="true">•</span>
                                    Siap sejak {{ $readyTime?->locale('id')->translatedFormat('d M H:i') ?? '-' }} WIB
                                </div>
                            </div>
                            <div class="sim-dash-row__side">
                                <span class="sim-dash-tag {{ $isLama ? 'is-warning' : 'is-success' }}">
                                    <i class="bi bi-hourglass-bottom" aria-hidden="true"></i>
                                    {{ $readyTime?->locale('id')->diffForHumans() ?? 'Baru siap' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="sim-dash-empty">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span>Tidak ada cucian yang menunggu pengambilan saat ini.</span>
                        </div>
                    @endforelse
                </div>
            </article>
        </div>

        <div class="col-12 col-xl-5">
            <article class="sim-dash-panel h-100">
                @if($isAdmin)
                    <div class="sim-dash-panel__head">
                        <h3 class="sim-dash-panel__title">
                            <i class="bi bi-journal-check text-primary" aria-hidden="true"></i>
                            Aktivitas Staf Terbaru
                        </h3>
                        <a href="{{ route('audit-log.index') }}" class="sim-dash-link">
                            Semua log <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div class="sim-dash-panel__body">
                        @forelse($recentAudits as $log)
                            <div class="sim-dash-row">
                                <span class="sim-dash-avatar is-initial">
                                    {{ mb_strtoupper(mb_substr($log->user->name ?? 'Sistem', 0, 1)) }}
                                </span>
                                <div class="sim-dash-row__main">
                                    <div class="sim-dash-row__title">{{ $log->keterangan ?? $log->aksi }}</div>
                                    <div class="sim-dash-row__meta">
                                        <i class="bi bi-person" aria-hidden="true"></i>{{ $log->user->name ?? 'Sistem' }}
                                        <span class="sim-dash-row__sep" aria-hidden="true">•</span>
                                        {{ $log->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i') ?? '-' }} WIB
                                    </div>
                                </div>
                                <div class="sim-dash-row__side">
                                    <span class="sim-dash-tag is-neutral">{{ $log->aksi }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="sim-dash-empty">
                                <i class="bi bi-journal-x" aria-hidden="true"></i>
                                <span>Belum ada aktivitas staf tercatat.</span>
                            </div>
                        @endforelse
                    </div>
                @else
                    <div class="sim-dash-panel__head">
                        <h3 class="sim-dash-panel__title">
                            <i class="bi bi-shield-exclamation text-warning" aria-hidden="true"></i>
                            Transfer Menunggu Verifikasi
                            <span class="sim-dash-count">{{ $menungguVerifikasiCount }}</span>
                        </h3>
                        <a href="{{ route('transaksi.index', ['status_bayar' => 'belum_lunas']) }}" class="sim-dash-link">
                            Belum lunas <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div class="sim-dash-panel__body">
                        @forelse($menungguVerifikasiList as $pay)
                            <div class="sim-dash-row">
                                <span class="sim-dash-avatar is-warning">
                                    <i class="bi bi-currency-exchange" aria-hidden="true"></i>
                                </span>
                                <div class="sim-dash-row__main">
                                    <div class="sim-dash-row__title">
                                        <a href="{{ route('transaksi.show', $pay->transaksiLaundry) }}">
                                            {{ $pay->transaksiLaundry->no_resi ?? '-' }}
                                        </a>
                                        <span class="sim-dash-row__sep" aria-hidden="true">•</span>
                                        <span>{{ $pay->transaksiLaundry->pelanggan->nama ?? '-' }}</span>
                                    </div>
                                    <div class="sim-dash-row__meta">
                                        <i class="bi bi-cash" aria-hidden="true"></i>
                                        {{ $ribuan($pay->jumlah) }}
                                        <span class="sim-dash-row__sep" aria-hidden="true">•</span>
                                        Dikirim {{ $pay->tanggal_bayar?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M H:i') ?? '-' }}
                                    </div>
                                </div>
                                <div class="sim-dash-row__side">
                                    <a href="{{ route('transaksi.show', $pay->transaksiLaundry) }}" class="btn btn-sm btn-outline-warning">
                                        Periksa
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="sim-dash-empty">
                                <i class="bi bi-patch-check" aria-hidden="true"></i>
                                <span>Semua konfirmasi transfer sudah diverifikasi.</span>
                            </div>
                        @endforelse
                    </div>
                @endif
            </article>
        </div>
    </section>

    <section class="sim-dash-panel sim-dash-table-panel" aria-labelledby="simDashRecent">
        <div class="sim-dash-panel__head">
            <div>
                <h3 class="sim-dash-panel__title" id="simDashRecent">
                    <i class="bi bi-clock-history text-primary" aria-hidden="true"></i>
                    Transaksi Terbaru
                </h3>
                <p class="sim-dash-panel__sub">10 aktivitas terakhir dari seluruh operasional laundry.</p>
            </div>
            <div class="sim-dash-actions">
                <a href="{{ route('transaksi.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Transaksi Baru
                </a>
                <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-outline-secondary">
                    Lihat Semua
                </a>
            </div>
        </div>

        <div class="sim-dash-table-wrap">
            <table class="table sim-dash-table mb-0">
                <caption class="visually-hidden">Daftar 10 transaksi terbaru</caption>
                <thead>
                    <tr>
                        <th scope="col">No. Resi</th>
                        <th scope="col">Pelanggan</th>
                        <th scope="col">Tanggal Terima</th>
                        <th scope="col">Estimasi Selesai</th>
                        <th scope="col">Total Biaya</th>
                        <th scope="col">Status Proses</th>
                        <th scope="col">Status Bayar</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($latestTransaksi as $trx)
                        <tr>
                            <td class="sim-dash-resi">{{ $trx->no_resi }}</td>
                            <td>{{ $trx->pelanggan->nama ?? '-' }}</td>
                            <td>{{ $trx->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</td>
                            <td>{{ $trx->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</td>
                            <td class="sim-dash-money">{{ $ribuan($trx->total_biaya) }}</td>
                            <td>@include('partials.status-badge', ['status' => $trx->status_proses])</td>
                            <td>@include('partials.bayar-badge', ['status' => $trx->status_bayar])</td>
                            <td class="text-end">
                                <div class="sim-dash-actions">
                                    <a href="{{ route('transaksi.show', $trx) }}" class="btn btn-sm btn-outline-primary" aria-label="Lihat detail {{ $trx->no_resi }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('transaksi.nota', $trx) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" aria-label="Cetak ulang nota {{ $trx->no_resi }}" title="Cetak Ulang Nota">
                                        <i class="bi bi-printer" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="sim-dash-empty is-table">
                                    <i class="bi bi-basket2" aria-hidden="true"></i>
                                    <div>
                                        <div class="fw-semibold mb-2">Belum ada transaksi tercatat.</div>
                                        <a href="{{ route('transaksi.create') }}" class="btn btn-sm btn-primary">
                                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Buat Transaksi Pertama
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
