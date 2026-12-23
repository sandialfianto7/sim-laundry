@extends('layouts.pelanggan')

@section('title', 'Alamat Pengantaran')

@section('content')
    <div class="sim-hero-banner sim-hero-signal p-4 mb-4 sim-reveal" data-4d data-4d-label="true">
        <span class="sim-hero-ring" aria-hidden="true"></span>
        <span class="sim-hero-spark sim-hero-spark-a" aria-hidden="true"></span>
        <span class="sim-hero-spark sim-hero-spark-b" aria-hidden="true"></span>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="sim-eyebrow"><span class="sim-pulse-dot"></span>Langkah terakhir</span>
                <h1 class="h2 fw-bold mt-3 mb-1">Atur alamat pengantaran</h1>
                <p class="text-white-50 mb-0">Tentukan titik lokasi agar cucian sampai dengan tepat.</p>
            </div>
            <span class="sim-live-pill"><i class="bi bi-geo-alt"></i>Lokasi pengantaran</span>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <form action="{{ route('pelanggan.alamat.update') }}" method="POST" data-loading data-alamat-form>
        @csrf
        @include('partials.error-summary', ['errorScope' => 'alamat'])
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card sim-glass-card sim-depth-card p-4 h-100 sim-reveal">
                    <h5 class="fw-bold mb-1"><i class="bi bi-house-door me-2 text-primary"></i>Detail Alamat</h5>
                    <p class="text-muted small mb-4">Alamat ini akan dipakai untuk penjemputan dan pengantaran cucian.</p>

                    <div class="mb-3">
                        <label for="no_telepon" class="form-label">Nomor Telepon</label>
                        <input type="tel" class="form-control @error('no_telepon') is-invalid @enderror" id="no_telepon" name="no_telepon" value="{{ old('no_telepon', $pelanggan?->no_telepon) }}" placeholder="08xxxxxxxxxx" autocomplete="tel" required>
                        @error('no_telepon')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control @error('alamat') is-invalid @enderror" id="alamat" name="alamat" rows="4" maxlength="500" placeholder="Nama jalan, nomor rumah, RT/RW, kota..." required>{{ old('alamat', $pelanggan?->alamat) }}</textarea>
                        @error('alamat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label for="latitude" class="form-label small text-muted">Latitude</label>
                            <input type="text" class="form-control form-control-sm sim-tabular" id="latitude" name="latitude" value="{{ old('latitude', $pelanggan?->latitude) }}" readonly>
                        </div>
                        <div class="col-6">
                            <label for="longitude" class="form-label small text-muted">Longitude</label>
                            <input type="text" class="form-control form-control-sm sim-tabular" id="longitude" name="longitude" value="{{ old('longitude', $pelanggan?->longitude) }}" readonly>
                        </div>
                    </div>

                    <button type="button" class="btn btn-outline-primary w-100 mt-3" id="useMyLocation" aria-pressed="false" aria-describedby="simGeoHelp">
                        <i class="bi bi-crosshair me-2" aria-hidden="true"></i>Gunakan lokasi saya sekarang
                    </button>
                    <p id="simGeoHelp" class="text-muted small mt-2 mb-0">
                        <i class="bi bi-broadcast-pin me-1" aria-hidden="true"></i>Aktifkan lokasi langsung untuk memperbarui titik saat Anda bergerak. Tekan lagi untuk menghentikan.
                    </p>

                    @error('latitude')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror

                    <div class="sim-geo-status mt-3" data-geo-state="menyiapkan" role="status" aria-live="polite" aria-atomic="true">
                        <i class="bi bi-info-circle" aria-hidden="true"></i><span data-geo-status>Menyiapkan peta...</span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg mt-4" data-loading-text="Menyimpan alamat...">
                        <i class="bi bi-check2-circle me-2"></i>Simpan & Lanjut ke Dashboard
                    </button>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="sim-map-frame sim-reveal" style="--reveal-delay: 100ms">
                    <div id="simMap" role="application" aria-label="Peta lokasi pengantaran" aria-describedby="simMapHelp" data-geocode-email="{{ config('services.nominatim.contact_email') }}" data-map-id="{{ config('services.google_maps.map_id') }}" tabindex="0"></div>
                </div>
                <p id="simMapHelp" class="text-muted small mt-2 mb-0">
                    <i class="bi bi-hand-index me-1" aria-hidden="true"></i>Klik peta atau geser penanda untuk memilih titik secara manual. Jika Anda mengetik alamat sendiri, teks tersebut tidak akan ditimpa otomatis.
                </p>
            </div>
        </div>
    </form>
@endsection

