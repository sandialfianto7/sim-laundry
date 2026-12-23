<div class="modal fade sim-auth-modal" id="simAuthModal" tabindex="-1" aria-labelledby="simAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="sim-section-kicker">Mulai sekarang</div>
                    <h5 class="modal-title" id="simAuthModalLabel">Pesan cucian Anda</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                @include('partials.error-summary')

                <div class="sim-auth-tabs" role="tablist" aria-label="Metode masuk">
                    <button type="button" class="sim-auth-tab active" role="tab" id="authTabSignin" aria-selected="true" aria-controls="authPaneSignin" data-auth-tab="signin">Masuk</button>
                    <button type="button" class="sim-auth-tab" role="tab" id="authTabRegister" aria-selected="false" aria-controls="authPaneRegister" data-auth-tab="register">Buat Akun</button>
                </div>

                <div class="sim-auth-pane show mt-4" id="authPaneSignin" role="tabpanel" aria-labelledby="authTabSignin" data-auth-pane="signin">
                    <form action="{{ route('login.post') }}" method="POST" data-loading>
                        @csrf
                        <div class="mb-3">
                            <label for="modalEmail" class="form-label">Alamat Email</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="modalEmail" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" data-inline-rule="email" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="small text-danger mt-1" data-inline-feedback hidden></div>
                        </div>
                        <div class="mb-3">
                            <label for="modalPassword" class="form-label">Kata Sandi</label>
                            <div class="input-group">
                                <input type="password" class="form-control @error('password') is-invalid @enderror" id="modalPassword" name="password" placeholder="••••••••" autocomplete="current-password" required>
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="modalPassword" aria-label="Tampilkan kata sandi">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="modalRemember" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label small" for="modalRemember">Ingat saya</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" data-loading-text="Memeriksa...">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Masuk & Lanjut Pesan
                        </button>
                    </form>

                    <p class="text-center text-muted small mt-3 mb-0">
                        Belum punya akun?
                        <button type="button" class="btn btn-link p-0 align-baseline" data-auth-switch="register">Buat akun baru</button>
                    </p>
                </div>

                <div class="sim-auth-pane" id="authPaneRegister" role="tabpanel" aria-labelledby="authTabRegister" data-auth-pane="register">
                    @php
                        $registerStep = $errors->hasAny(['alamat', 'latitude', 'longitude']) ? 3
                            : (($errors->has('password') || $errors->has('password_confirmation')) ? 2 : 1);
                    @endphp
                    <form action="{{ route('register.post') }}" method="POST" data-loading data-register-form data-register-step="{{ $registerStep }}">
                        @csrf

                        <div class="d-flex align-items-center gap-2 mb-4" role="group" aria-label="Langkah pendaftaran">
                            <span class="sim-step-number" data-step-dot="1" aria-current="{{ $registerStep === 1 ? 'step' : 'false' }}">01</span>
                            <span class="flex-grow-1 border-top border-secondary-subtle"></span>
                            <span class="sim-step-number" data-step-dot="2" aria-current="{{ $registerStep === 2 ? 'step' : 'false' }}">02</span>
                            <span class="flex-grow-1 border-top border-secondary-subtle"></span>
                            <span class="sim-step-number" data-step-dot="3" aria-current="{{ $registerStep === 3 ? 'step' : 'false' }}">03</span>
                        </div>

                        <div data-register-step-panel="1" @if($registerStep !== 1) hidden @endif>
                            <div class="mb-3">
                                <label for="registerName" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="registerName" name="name" value="{{ old('name') }}" placeholder="Nama Anda" autocomplete="name" data-inline-rule="name" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="small text-danger mt-1" data-inline-feedback hidden></div>
                            </div>
                            <div class="mb-3">
                                <label for="registerEmail" class="form-label">Alamat Email</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="registerEmail" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" data-inline-rule="email" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="small text-danger mt-1" data-inline-feedback hidden></div>
                            </div>
                            <div class="mb-3">
                                <label for="registerPhone" class="form-label">Nomor Telepon</label>
                                <input type="tel" class="form-control @error('no_telepon') is-invalid @enderror" id="registerPhone" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="08xxxxxxxxxx" autocomplete="tel" data-inline-rule="phone" required>
                                @error('no_telepon')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="small text-danger mt-1" data-inline-feedback hidden></div>
                            </div>
                            <button type="button" class="btn btn-primary w-100" data-register-next>
                                <i class="bi bi-arrow-right me-2"></i>Lanjut ke Kata Sandi
                            </button>
                        </div>

                        <div data-register-step-panel="2" @if($registerStep !== 2) hidden @endif>
                            <div class="mb-3">
                                <label for="registerPassword" class="form-label">Kata Sandi</label>
                                <div class="input-group">
                                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="registerPassword" name="password" placeholder="Min. 8 karakter" autocomplete="new-password" required>
                                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="registerPassword" aria-label="Tampilkan kata sandi">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="progress mt-2" style="height: 4px;">
                                    <div class="progress-bar" data-strength-bar role="progressbar" style="width: 4%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="form-text small" data-strength-text aria-live="polite"></div>
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="registerConfirm" class="form-label">Ulangi Kata Sandi</label>
                                <input type="password" class="form-control @error('password_confirmation') is-invalid @enderror" id="registerConfirm" name="password_confirmation" placeholder="Ulangi kata sandi" autocomplete="new-password" data-inline-rule="confirm" required>
                                @error('password_confirmation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="small text-danger mt-1" data-inline-feedback hidden></div>
                            </div>
                            <button type="button" class="btn btn-primary w-100 mb-2" data-register-next>
                                <i class="bi bi-arrow-right me-2"></i>Lanjut ke Lokasi Pengantaran
                            </button>
                            <button type="button" class="btn btn-outline-secondary w-100" data-register-back>
                                <i class="bi bi-arrow-left me-2"></i>Kembali
                            </button>
                        </div>

                        <div data-register-step-panel="3" @if($registerStep !== 3) hidden @endif>
                            <p class="small text-muted mb-3">
                                Pilih titik alamat pengantaran di peta atau aktifkan lokasi langsung. Alamat akan terisi otomatis dan masih bisa Anda ubah.
                            </p>
                            <div class="mb-3">
                                <label for="registerAlamat" class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                                <textarea id="registerAlamat" name="alamat" rows="2" class="form-control @error('alamat') is-invalid @enderror" placeholder="Nama jalan, nomor rumah, RT/RW, kota">{{ old('alamat') }}</textarea>
                                @error('alamat')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="sim-map-frame mb-3">
                                <div id="registerMap" role="application" aria-label="Peta lokasi pengantaran"
                                     aria-describedby="registerMapHelp" data-geocode-email="{{ config('services.nominatim.contact_email') }}" data-map-id="{{ config('services.google_maps.map_id') }}" tabindex="0"></div>
                            </div>
                            <p id="registerMapHelp" class="small text-muted mb-2">
                                Geser penanda, klik peta, atau gunakan lokasi langsung untuk menentukan titik.
                            </p>
                            <button type="button" class="btn btn-outline-primary w-100" id="registerUseMyLocation" aria-pressed="false">
                                <i class="bi bi-crosshair me-2" aria-hidden="true"></i>Gunakan lokasi saya sekarang
                            </button>
                            <div class="sim-geo-status mt-3" data-geo-state="menyiapkan" role="status" aria-live="polite" aria-atomic="true">
                                <i class="bi bi-info-circle" aria-hidden="true"></i><span data-geo-status>Menyiapkan peta...</span>
                            </div>
                            <input type="hidden" id="registerLatitude" name="latitude" value="{{ old('latitude') }}">
                            <input type="hidden" id="registerLongitude" name="longitude" value="{{ old('longitude') }}">
                            @error('latitude')
                                <div class="small text-danger mt-1">{{ $message }}</div>
                            @enderror
                            @error('longitude')
                                <div class="small text-danger mt-1">{{ $message }}</div>
                            @enderror
                            <button type="button" class="btn btn-outline-secondary w-100 mt-3" data-register-back>
                                <i class="bi bi-arrow-left me-2"></i>Kembali
                            </button>
                            <button type="submit" class="btn btn-primary w-100 mt-2" data-loading-text="Membuat akun...">
                                <i class="bi bi-person-plus me-2"></i>Buat Akun & Simpan Lokasi
                            </button>
                        </div>
                    </form>

                    <p class="text-center text-muted small mt-3 mb-0">
                        Sudah punya akun?
                        <button type="button" class="btn btn-link p-0 align-baseline" data-auth-switch="signin">Masuk saja</button>
                    </p>
                </div>

                <p class="text-center text-muted small mt-4 mb-0">
                    <i class="bi bi-shield-lock me-1"></i>Data Anda aman. Alamat hanya dipakai untuk pengantaran cucian.
                </p>
            </div>
        </div>
    </div>
</div>
