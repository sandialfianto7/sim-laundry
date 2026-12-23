@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaksi->no_resi)

@section('content')
@php
    $steps = [
        'antre' => 'Antre',
        'cuci' => 'Cuci',
        'setrika' => 'Setrika',
        'siap_diambil' => 'Siap Diambil',
    ];
    if ($transaksi->pakaiKurir()) {
        $steps['diantar'] = 'Diantar';
    }
    $steps['selesai'] = 'Selesai';
    $stepKeys = array_keys($steps);
    $currentIdx = array_search($transaksi->status_proses, $stepKeys);
    $nextStatus = $stepKeys[$currentIdx + 1] ?? null;
    $sisaTagihan = $transaksi->sisaTagihan();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="text-muted small">No. Resi:</span>
        <span class="fw-bold fs-5 ms-1">{{ $transaksi->no_resi }}</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($transaksi->bisaChat())
            <a href="{{ route('chat.show', $transaksi) }}" class="btn btn-outline-primary">
                <i class="bi bi-chat-dots me-1"></i>Chat Pelanggan
            </a>
        @endif
        <a href="{{ route('transaksi.nota', $transaksi) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
            <i class="bi bi-printer me-1"></i>Cetak Nota
        </a>
        <a href="{{ route('transaksi.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

<!-- Status Stepper -->
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0">Progres Pengerjaan</h2>
            @if($nextStatus)
                <form action="{{ route('transaksi.update-status', $transaksi) }}" method="POST"
                      data-confirm="Ubah status cucian menjadi '{{ $steps[$nextStatus] }}'?"
                      data-loading data-loading-text="Memperbarui status...">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="bi bi-arrow-right-circle me-1"></i>Lanjut ke: {{ $steps[$nextStatus] }}
                    </button>
                </form>
            @else
                <span class="badge bg-dark text-white">Proses Selesai</span>
            @endif
        </div>

        <div class="sim-stepper">
            @foreach($steps as $key => $label)
                @php
                    $idx = $loop->index;
                    $state = $idx < $currentIdx ? 'completed' : ($idx === $currentIdx ? 'current' : '');
                @endphp
                <div class="sim-step {{ $state }}" @if($state === 'current') aria-current="step" @endif>
                    <div class="sim-step-circle" aria-hidden="true">
                        @if($state === 'completed')
                            <i class="bi bi-check-lg"></i>
                        @else
                            {{ $idx + 1 }}
                        @endif
                    </div>
                    <div class="small {{ $state === 'current' ? 'fw-bold text-primary' : 'text-muted' }}">
                        {{ $label }}
                        @if($state === 'completed')<span class="visually-hidden"> — Selesai</span>
                        @elseif($state === 'current')<span class="visually-hidden"> — Saat ini</span>@endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <!-- Detail Layanan -->
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Rincian Layanan</h2>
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
                            <th class="text-end fs-5 text-primary">Rp {{ number_format($transaksi->total_biaya, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Riwayat Pembayaran -->
        <div class="card mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Riwayat Pembayaran</h2>
                @include('partials.bayar-badge', ['status' => $transaksi->status_bayar])
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Bukti / Catatan</th>
                            <th class="text-end">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi->pembayaran as $bayar)
                            <tr>
                                <td class="small">{{ $bayar->tanggal_bayar?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</td>
                                <td class="text-uppercase small fw-semibold">{{ $bayar->metode }}</td>
                                <td class="fw-medium">Rp {{ number_format($bayar->jumlah, 0, ',', '.') }}</td>
                                <td>
                                    @if($bayar->status_verifikasi === 'terverifikasi')
                                        <span class="badge bg-success">Terverifikasi</span>
                                    @elseif($bayar->status_verifikasi === 'ditolak')
                                        <span class="badge bg-danger">Ditolak</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Menunggu</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($bayar->bukti_transfer)
                                        <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info btn-sm py-0 px-2">
                                            <i class="bi bi-image"></i> Lihat Bukti
                                        </a>
                                    @endif
                                    @if($bayar->catatan_kasir)
                                        <div class="text-danger mt-1">{{ $bayar->catatan_kasir }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($bayar->status_verifikasi === 'menunggu')
                                        <div class="d-inline-flex gap-1">
                                            <form action="{{ route('pembayaran.approve', $bayar) }}" method="POST"
                                                  data-confirm="Setujui pembayaran ini?"
                                                  data-loading data-loading-text="Menyetujui...">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="bi bi-check-lg"></i> Setujui
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal" data-bs-target="#rejectModal{{ $bayar->id }}">
                                                <i class="bi bi-x-lg"></i> Tolak
                                            </button>
                                        </div>

                                        <!-- Modal Tolak -->
                                        <div class="modal fade text-start" id="rejectModal{{ $bayar->id }}" tabindex="-1"
                                             aria-labelledby="rejectModalLabel{{ $bayar->id }}" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <form action="{{ route('pembayaran.reject', $bayar) }}" method="POST" class="modal-content"
                                                      data-loading data-loading-text="Menolak...">
                                                    @csrf
                                                    <div class="modal-header">
                                                        <h5 class="modal-title h6 fw-bold" id="rejectModalLabel{{ $bayar->id }}">Tolak Pembayaran</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <label for="catatanKasir{{ $bayar->id }}" class="form-label fw-medium">Alasan Penolakan <span class="text-danger">*</span></label>
                                                        <textarea id="catatanKasir{{ $bayar->id }}" name="catatan_kasir" rows="3" class="form-control" required
                                                                  placeholder="Contoh: Bukti transfer buram / nominal tidak sesuai"></textarea>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-danger">Tolak Pembayaran</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">Belum ada riwayat pembayaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Keluhan Terkait -->
        <div class="card">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Keluhan Terkait</h2>
            </div>
            <div class="card-body">
                @forelse($transaksi->keluhan as $k)
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <small class="text-muted">{{ $k->tanggal_keluhan?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</small>
                            <span class="badge bg-{{ $k->status === 'selesai' ? 'success' : ($k->status === 'diproses' ? 'primary' : 'warning text-dark') }}">
                                {{ ucfirst($k->status) }}
                            </span>
                        </div>
                        <p class="mb-2">{{ $k->isi_keluhan }}</p>
                        <a href="{{ route('keluhan.show', $k) }}" class="btn btn-sm btn-outline-primary">Tangani Keluhan</a>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Tidak ada keluhan untuk transaksi ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Sidebar Info & Form Pembayaran -->
    <div class="col-12 col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Informasi Transaksi</h2>
            </div>
            <div class="card-body small">
                <div class="mb-2">
                    <span class="text-muted d-block">Pelanggan</span>
                    <a href="{{ route('pelanggan.show', $transaksi->pelanggan) }}" class="fw-semibold text-decoration-none">
                        {{ $transaksi->pelanggan->nama }}
                    </a>
                    <div class="text-muted">{{ $transaksi->pelanggan->no_telepon }}</div>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Tanggal Terima</span>
                    <span class="fw-medium">{{ $transaksi->tanggal_terima?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Estimasi Selesai</span>
                    <span class="fw-medium">{{ $transaksi->estimasi_selesai?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') }}</span>
                </div>
                @if($transaksi->catatan)
                    <div class="mb-2">
                        <span class="text-muted d-block">Catatan</span>
                        <span>{{ $transaksi->catatan }}</span>
                    </div>
                @endif
                <hr>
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

        @if($sisaTagihan > 0)
            <div class="card">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Catat Pembayaran</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('pembayaran.store', $transaksi) }}" method="POST" enctype="multipart/form-data" data-loading>
                        @csrf

                        <div class="mb-3">
                            <label for="metode" class="form-label small fw-medium">Metode Pembayaran <span class="text-danger">*</span></label>
                            <select id="metode" name="metode" class="form-select @error('metode') is-invalid @enderror" required>
                                <option value="tunai" {{ old('metode') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                                <option value="transfer" {{ old('metode') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                            </select>
                            @error('metode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="jumlah" class="form-label small fw-medium">Jumlah Bayar (Rp) <span class="text-danger">*</span></label>
                            <input type="number" id="jumlah" name="jumlah"
                                   value="{{ old('jumlah', (int) $sisaTagihan) }}"
                                   min="1" step="1"
                                   class="form-control @error('jumlah') is-invalid @enderror" required>
                            @error('jumlah')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div id="buktiWrapper" class="mb-3 {{ old('metode') === 'transfer' ? '' : 'd-none' }}">
                            <label for="bukti_transfer" class="form-label small fw-medium">Bukti Transfer (JPG/PNG/PDF)</label>
                            <input type="file" id="bukti_transfer" name="bukti_transfer"
                                   class="form-control @error('bukti_transfer') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.pdf">
                            @error('bukti_transfer')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100" data-loading-text="Menyimpan...">
                            <i class="bi bi-cash-stack me-1"></i>Simpan Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Bukti Serah Terima Cucian -->
        <div class="card mt-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-box-seam me-2 text-primary"></i>Bukti Serah Terima Cucian
                </h2>
            </div>
            <div class="card-body">
                <form action="{{ route('serah-terima.store', $transaksi) }}" method="POST" enctype="multipart/form-data" class="mb-3" data-loading>
                    @csrf
                    <div class="mb-2">
                        <label for="jenis" class="form-label small fw-medium">Jenis Aktivitas</label>
                        @php
                            $bisaPenyerahan = $transaksi->status_proses === 'antre';
                            $bisaPengambilan = $transaksi->status_proses === 'siap_diambil' && $transaksi->sisaTagihan() <= 0;
                        @endphp
                        <select id="jenis" name="jenis" class="form-select form-select-sm" required>
                            <option value="penyerahan" @disabled(!$bisaPenyerahan) @selected($bisaPenyerahan)>Penyerahan Cucian Masuk</option>
                            <option value="pengambilan" @disabled(!$bisaPengambilan) @selected($bisaPengambilan)>Pengambilan Cucian Selesai</option>
                        </select>
                        @if(!$bisaPenyerahan && !$bisaPengambilan)
                            <p class="text-muted small mt-1 mb-0">Penyerahan tersedia saat status antre; pengambilan saat siap diambil dan sudah lunas.</p>
                        @endif
                    </div>
                    <div class="mb-2">
                        <label for="nama_penerima" class="form-label small fw-medium">Nama Penerima / Pengambil (Opsional)</label>
                        <input type="text" id="nama_penerima" name="nama_penerima" class="form-control form-control-sm" placeholder="Nama orang yang menyerahkan/mengambil">
                    </div>
                    <div class="mb-2">
                        <label for="catatan_serah" class="form-label small fw-medium">Catatan (Opsional)</label>
                        <textarea id="catatan_serah" name="catatan" rows="2" class="form-control form-control-sm" placeholder="Contoh: Kondisi lengkap, diterima dengan baik"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="bukti_foto" class="form-label small fw-medium">Foto / Tanda Terima (Opsional, JPG/PNG/PDF max 2MB)</label>
                        <input type="file" id="bukti_foto" name="bukti_foto" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100" data-loading-text="Mencatat..." @disabled(!$bisaPenyerahan && !$bisaPengambilan)>
                        <i class="bi bi-clipboard-check me-1"></i>Catat Serah Terima
                    </button>
                </form>

                @if($transaksi->serahTerima->isNotEmpty())
                    <hr>
                    <div class="d-flex flex-column gap-2">
                        @foreach($transaksi->serahTerima as $st)
                            <div class="border rounded-2 p-2 bg-light small">
                                <div class="d-flex justify-content-between">
                                    <strong class="text-uppercase">{{ $st->jenis }}</strong>
                                    <span class="text-muted">{{ $st->waktu_catat?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i') }} WIB</span>
                                </div>
                                <div class="text-muted">Petugas: {{ $st->petugas->name ?? '-' }} • Status: {{ $st->status_saat_catat }}</div>
                                @if($st->nama_penerima)
                                    <div>Penerima/Pengambil: <strong>{{ $st->nama_penerima }}</strong></div>
                                @endif
                                @if($st->catatan)
                                    <div class="text-muted">{{ $st->catatan }}</div>
                                @endif
                                @if($st->bukti_foto)
                                    <a href="{{ route('serah-terima.bukti', $st) }}" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0 mt-1">
                                        <i class="bi bi-file-earmark-image me-1"></i>Lihat Bukti
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const metode = document.getElementById('metode');
        const buktiWrapper = document.getElementById('buktiWrapper');
        const bukti = document.getElementById('bukti_transfer');
        if (metode && buktiWrapper) {
            const syncBukti = () => {
                const isTransfer = metode.value === 'transfer';
                buktiWrapper.classList.toggle('d-none', !isTransfer);
                if (bukti) bukti.required = isTransfer;
            };
            metode.addEventListener('change', syncBukti);
            syncBukti();
        }
    });
</script>
@endpush
