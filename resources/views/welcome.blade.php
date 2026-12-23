@extends('layouts.public')

@section('title', 'Beranda')

@section('content')
    <section class="sim-public-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 sim-reveal">
                    <span class="sim-eyebrow"><span class="sim-pulse-dot"></span>Laundry modern & transparan</span>
                    <h1 class="sim-public-title mt-4">
                        Cucian rapi,<br><span class="sim-gradient-text">tanpa drama.</span>
                    </h1>
                    <p class="sim-public-lead mt-3">
                        Pesan laundry dalam hitungan detik, pantau status cucian secara real-time, dan terima notifikasi saat pesanan siap dijemput. Semua dari satu dashboard yang nyaman.
                    </p>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        @if(auth()->check() && auth()->user()->isPelanggan())
                            <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-primary btn-lg">
                                <i class="bi bi-bag-plus me-2"></i>Pesan Sekarang
                            </a>
                        @else
                            <button type="button" class="btn btn-primary btn-lg" data-open-auth="signin" aria-haspopup="dialog">
                                <i class="bi bi-bag-plus me-2"></i>Pesan Sekarang
                            </button>
                        @endif
                        <a href="#layanan" class="btn btn-lg btn-outline-light">
                            <i class="bi bi-arrow-down-circle me-2"></i>Lihat Layanan
                        </a>
                    </div>

                    <form action="{{ route('public.track') }}" method="GET" class="mt-4 d-flex flex-column flex-sm-row gap-2" style="max-width: 520px">
                        <label for="resi" class="visually-hidden">Nomor resi</label>
                        <input type="text" class="form-control" id="resi" name="resi" value="{{ request('resi') }}" placeholder="Lacak resi, contoh: LDR-20261125-0001" required>
                        <button type="submit" class="btn btn-outline-primary flex-shrink-0">
                            <i class="bi bi-search me-1"></i>Lacak Status
                        </button>
                    </form>
                    <div class="text-muted small mt-2"><i class="bi bi-info-circle me-1"></i>Cek pesanan tanpa perlu masuk akun.</div>

                    <div class="d-flex flex-wrap gap-4 mt-5">
                        <div>
                            <div class="h4 mb-0 sim-tabular"><i class="bi bi-stopwatch me-2 text-primary"></i>24 Jam</div>
                            <div class="small text-muted">Proses express</div>
                        </div>
                        <div>
                            <div class="h4 mb-0 sim-tabular"><i class="bi bi-geo-alt me-2 text-primary"></i>Real-time</div>
                            <div class="small text-muted">Lacak cucian</div>
                        </div>
                        <div>
                            <div class="h4 mb-0 sim-tabular"><i class="bi bi-shield-check me-2 text-primary"></i>Aman</div>
                            <div class="small text-muted">Data terlindungi</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 sim-reveal" style="--reveal-delay: 120ms">
                    <div class="sim-public-orb-wrap">
                        <div class="sim-public-orb-ring" aria-hidden="true"></div>
                        <div class="sim-public-orb">
                            <i class="bi bi-droplet-fill" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="sim-public-section pb-0" id="bukti">
        <div class="container">
            <div class="row g-3 text-center">
                <div class="col-6 col-lg-3 sim-reveal">
                    <div class="card sim-glass-card p-3 h-100">
                        <div class="h3 mb-1 sim-tabular text-primary">{{ number_format($stats['selesai']) }}</div>
                        <div class="small text-muted">Pesanan selesai</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 sim-reveal" style="--reveal-delay: 60ms">
                    <div class="card sim-glass-card p-3 h-100">
                        <div class="h3 mb-1 sim-tabular text-primary">{{ number_format($stats['pelanggan']) }}</div>
                        <div class="small text-muted">Pelanggan terdaftar</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 sim-reveal" style="--reveal-delay: 120ms">
                    <div class="card sim-glass-card p-3 h-100">
                        <div class="h3 mb-1 sim-tabular text-primary">{{ $stats['rata_jam'] }}<span class="fs-6 text-muted"> jam</span></div>
                        <div class="small text-muted">Rata-rata estimasi</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 sim-reveal" style="--reveal-delay: 180ms">
                    <div class="card sim-glass-card p-3 h-100">
                        <div class="h3 mb-1 sim-tabular text-primary">{{ $stats['paket'] }}</div>
                        <div class="small text-muted">Paket aktif tersedia</div>
                    </div>
                </div>
            </div>
            <p class="text-center text-muted small mt-3 mb-0">
                <i class="bi bi-shield-check me-1"></i>Angka diambil langsung dari data operasional SIM Laundry.
            </p>
        </div>
    </section>

    <section class="sim-public-section" id="layanan">
        <div class="container">
            <div class="text-center mb-5 sim-reveal">
                <div class="sim-section-kicker">Paket pilihan</div>
                <h2 class="sim-section-title mt-2">Layanan yang <span class="sim-gradient-text">sesuai kebutuhan</span></h2>
                <p class="text-muted mx-auto" style="max-width: 580px">Pilih paket yang paling pas. Harga transparan, tanpa biaya tersembunyi.</p>
            </div>

            <div class="row g-4">
                @forelse($packages as $index => $package)
                    <div class="col-12 col-md-6 col-lg-3 sim-reveal" style="--reveal-delay: {{ $index * 80 }}ms">
                        <div class="card sim-glass-card sim-service-card sim-depth-card" @if($index === 0) data-4d data-4d-label="true" @endif>
                            <div class="sim-service-icon mb-3"><i class="bi bi-stars"></i></div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle small mb-2">
                                <i class="bi bi-shield-check me-1"></i>Tanpa biaya tersembunyi
                            </span>
                            <h3 class="h5 fw-bold">{{ $package->nama_paket }}</h3>
                            <p class="text-muted small mb-3">
                                Estimasi {{ $package->estimasi_waktu }} jam · per {{ $package->jenis_satuan }}
                            </p>
                            <div class="sim-service-price">
                                Rp {{ number_format($package->tarif, 0, ',', '.') }}
                                <span class="fs-6 text-muted">/ {{ $package->jenis_satuan }}</span>
                            </div>
                            @if(auth()->check() && auth()->user()->isPelanggan())
                                <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-outline-primary btn-sm w-100 mt-3">
                                    <i class="bi bi-bag-plus me-1"></i>Pesan Custom
                                </a>
                            @else
                                <button type="button" class="btn btn-outline-primary btn-sm w-100 mt-3" data-open-auth="signin">
                                    <i class="bi bi-bag-plus me-1"></i>Pesan Paket Ini
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card sim-glass-card sim-depth-card text-center p-4" data-4d>
                            <i class="bi bi-stars fs-1 text-primary"></i>
                            <p class="text-muted mt-3 mb-0">Paket layanan sedang disiapkan. Silakan hubungi kami untuk informasi tarif.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="sim-public-section pt-0" id="cara-kerja">
        <div class="container">
            <div class="text-center mb-5 sim-reveal">
                <div class="sim-section-kicker">Alur pemesanan</div>
                <h2 class="sim-section-title mt-2">Empat langkah, <span class="sim-gradient-text">selesai.</span></h2>
            </div>
            <div class="row g-4">
                @foreach([
                    ['01', 'bi-person-plus', 'Buat Akun', 'Daftar dengan email, lalu isi alamat pengantaran.'],
                    ['02', 'bi-bag-check', 'Pilih Layanan', 'Tentukan paket, berat cucian, dan jadwal penjemputan.'],
                    ['03', 'bi-eye', 'Pantau Proses', 'Lihat status cucian langsung dari dashboard pelanggan.'],
                    ['04', 'bi-truck', 'Terima Cucian', 'Cucian bersih sampai di tangan Anda tepat waktu.'],
                ] as $index => $step)
                    <div class="col-12 col-md-6 col-lg-3 sim-reveal" style="--reveal-delay: {{ $index * 90 }}ms">
                        <div class="card sim-glass-card p-4 h-100 sim-depth-card">
                            <div class="sim-step-number">{{ $step[0] }}</div>
                            <div class="sim-service-icon my-3"><i class="bi {{ $step[1] }}"></i></div>
                            <h3 class="h5 fw-bold">{{ $step[2] }}</h3>
                            <p class="text-muted small mb-0">{{ $step[3] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="sim-public-section pt-0" id="keunggulan">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-5 sim-reveal">
                    <div class="sim-section-kicker">Kenapa kami</div>
                    <h2 class="sim-section-title mt-2">Dibuat untuk <span class="sim-gradient-text">hari yang sibuk.</span></h2>
                    <p class="text-muted">Tidak perlu telepon berkali-kali. Semua informasi pesanan tersaji jelas, kapan saja, dari perangkat apa saja.</p>
                    <ul class="list-unstyled mt-4">
                        <li class="d-flex align-items-start gap-2 mb-3"><i class="bi bi-check-circle-fill text-primary mt-1"></i><span>Status cucian diperbarui secara berkala.</span></li>
                        <li class="d-flex align-items-start gap-2 mb-3"><i class="bi bi-check-circle-fill text-primary mt-1"></i><span>Riwayat transaksi dan pembayaran terdokumentasi.</span></li>
                        <li class="d-flex align-items-start gap-2"><i class="bi bi-check-circle-fill text-primary mt-1"></i><span>Keluhan bisa dikirim langsung dari dashboard.</span></li>
                    </ul>
                </div>
                <div class="col-lg-7 sim-reveal" style="--reveal-delay: 120ms">
                    <div class="sim-public-cta sim-depth-card" data-4d data-4d-label="true">
                        <h3 class="fw-bold mb-3">Siap mencuci tanpa repot?</h3>
                        <p class="text-white-50 mx-auto mb-4" style="max-width: 460px">Masuk atau buat akun untuk mulai memesan. Alamat pengantaran bisa diisi setelah itu.</p>
                        @if(auth()->check() && auth()->user()->isPelanggan())
                            <a href="{{ route('pelanggan.pesanan.create') }}" class="btn btn-light btn-lg">
                                <i class="bi bi-bag-plus me-2"></i>Pesan Sekarang
                            </a>
                        @else
                            <button type="button" class="btn btn-light btn-lg" data-open-auth="signin">
                                <i class="bi bi-bag-plus me-2"></i>Pesan Sekarang
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
