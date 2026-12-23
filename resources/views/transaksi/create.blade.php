@extends('layouts.app')

@section('title', 'Buat Transaksi Baru')

@section('content')
<form action="{{ route('transaksi.store') }}" method="POST" data-loading>
    @csrf

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Informasi Pelanggan</h2>
                    <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Kembali
                    </a>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="pelangganSearch" class="form-label small fw-medium">Cari pelanggan</label>
                        <input type="text" id="pelangganSearch" class="form-control form-control-sm mb-2" placeholder="Ketik nama atau nomor telepon untuk memfilter...">
                        <label for="pelanggan_id" class="form-label fw-medium">Pilih Pelanggan <span class="text-danger">*</span></label>
                        <select id="pelanggan_id" name="pelanggan_id" class="form-select @error('pelanggan_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            @foreach($pelanggans as $pelanggan)
                                <option value="{{ $pelanggan->id }}" {{ old('pelanggan_id') == $pelanggan->id ? 'selected' : '' }}>
                                    {{ $pelanggan->nama }} ({{ $pelanggan->no_telepon }})
                                </option>
                            @endforeach
                        </select>
                        @error('pelanggan_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label for="catatan" class="form-label fw-medium">Catatan Transaksi (Opsional)</label>
                        <textarea id="catatan" name="catatan" rows="2" class="form-control @error('catatan') is-invalid @enderror"
                                  placeholder="Contoh: Pisahkan pakaian putih, jangan pakai pemutih...">{{ old('catatan') }}</textarea>
                        @error('catatan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Detail Paket Layanan</h2>
                    <button type="button" id="addDetailRow" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Baris
                    </button>
                </div>
                <div class="card-body">
                    @error('details')
                        <div class="alert alert-danger small" role="alert">{{ $message }}</div>
                    @enderror

                    <div id="detailRows" class="d-flex flex-column gap-3">
                        <div class="detail-row border rounded-3 p-3 bg-light">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-5">
                                    <label for="detailPaket0" class="form-label small fw-medium">Paket Layanan <span class="text-danger">*</span></label>
                                    <select id="detailPaket0" name="details[0][paket_id]" class="form-select paket-select" required>
                                        <option value="" data-tarif="0" data-satuan="-" data-estimasi="0">-- Pilih Paket --</option>
                                        @foreach($pakets as $paket)
                                            <option value="{{ $paket->id }}"
                                                    data-tarif="{{ $paket->tarif }}"
                                                    data-satuan="{{ $paket->jenis_satuan }}"
                                                    data-estimasi="{{ $paket->estimasi_waktu }}">
                                                {{ $paket->nama_paket }} (Rp {{ number_format($paket->tarif, 0, ',', '.') }}/{{ $paket->jenis_satuan }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-6 col-md-3">
                                    <label for="detailBerat0" class="form-label small fw-medium">Jumlah / Berat <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" id="detailBerat0" name="details[0][jumlah_berat]" class="form-control qty-input" min="0.1" step="0.1" value="1" required>
                                        <span class="input-group-text satuan-label">-</span>
                                    </div>
                                </div>

                                <div class="col-6 col-md-3">
                                    <label for="detailSubtotal0" class="form-label small fw-medium">Subtotal</label>
                                    <input type="text" id="detailSubtotal0" class="form-control subtotal-display bg-white fw-semibold" value="Rp 0" readonly>
                                </div>

                                <div class="col-12 col-md-1 text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-row" title="Hapus baris" aria-label="Hapus baris" disabled>
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div class="col-12">
                                    <input type="text" name="details[0][catatan_pakaian]" class="form-control form-control-sm"
                                           placeholder="Catatan pakaian (opsional, misal: 5 kemeja, 2 celana)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card sticky-top" style="top: 84px;">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Ringkasan Order</h2>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Subtotal Layanan</span>
                        <span id="subtotalAwalDisplay" class="fw-semibold">Rp 0</span>
                    </div>
                    <div class="mb-2">
                        <label for="diskon" class="form-label small text-muted mb-1">Diskon (Rp)</label>
                        <input type="number" id="diskon" name="diskon" value="{{ old('diskon', 0) }}" min="0" step="1" class="form-control form-control-sm pricing-input">
                    </div>
                    <div class="mb-3">
                        <label for="biaya_tambahan" class="form-label small text-muted mb-1">Biaya Tambahan (Rp)</label>
                        <input type="number" id="biaya_tambahan" name="biaya_tambahan" value="{{ old('biaya_tambahan', 0) }}" min="0" step="1" class="form-control form-control-sm pricing-input">
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Estimasi Durasi</span>
                        <span id="estimasiJamDisplay" class="fw-semibold">0 jam</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Perkiraan Selesai</span>
                        <span id="estimasiSelesaiDisplay" class="small fw-medium text-primary" aria-live="polite">-</span>
                    </div>
                    <div class="alert alert-light border small py-2 px-3 mb-3">
                        <i class="bi bi-calculator me-1 text-primary"></i>
                        Aturan aktif: min. <strong>{{ config('laundry.min_berat_kg', 1) }} kg</strong>/layanan kiloan,
                        pembulatan berat <strong>{{ config('laundry.pembulatan_berat_mode', 'none') }}</strong>.
                        Nilai final dihitung oleh server.
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold fs-6">Total Biaya</span>
                        <span id="grandTotalDisplay" class="fw-bold fs-4 text-primary" aria-live="polite">Rp 0</span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" data-loading-text="Menyimpan Transaksi...">
                        <i class="bi bi-check-circle me-2"></i>Buat Transaksi
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    // app.js is a deferred module; provide the same formatter for this early inline script.
    window.formatRupiah = window.formatRupiah || ((angka) => `Rp ${new Intl.NumberFormat('id-ID').format(Math.round(Number(angka) || 0))}`);

    document.addEventListener('DOMContentLoaded', () => {
        const pelangganSearch = document.getElementById('pelangganSearch');
        const pelangganSelect = document.getElementById('pelanggan_id');
        if (pelangganSearch && pelangganSelect) {
            const allOptions = Array.from(pelangganSelect.options);
            pelangganSearch.addEventListener('input', () => {
                const q = pelangganSearch.value.toLowerCase();
                pelangganSelect.innerHTML = '';
                allOptions.forEach((opt) => {
                    if (opt.value === '' || opt.text.toLowerCase().includes(q)) {
                        pelangganSelect.appendChild(opt);
                    }
                });
            });
        }

        const container = document.getElementById('detailRows');
        const addBtn = document.getElementById('addDetailRow');
        const reindexRows = () => {
            const rows = [...container.querySelectorAll('.detail-row')];
            rows.forEach((row, index) => {
                row.querySelectorAll('[id]').forEach((el) => {
                    el.id = el.id.replace(/\d+$/, String(index));
                });
                row.querySelectorAll('label[for]').forEach((label) => {
                    label.setAttribute('for', label.getAttribute('for').replace(/\d+$/, String(index)));
                });
                row.querySelectorAll('[name]').forEach((el) => {
                    el.name = el.name.replace(/\[\d+\]/, `[${index}]`);
                });
            });
        };

        const recalculate = () => {
            let grandTotal = 0;
            let maxEstimasi = 0;
            const rows = container.querySelectorAll('.detail-row');

            rows.forEach((row) => {
                const select = row.querySelector('.paket-select');
                const qtyInput = row.querySelector('.qty-input');
                const satuanLabel = row.querySelector('.satuan-label');
                const subtotalDisplay = row.querySelector('.subtotal-display');
                const removeBtn = row.querySelector('.remove-row');

                const selected = select.options[select.selectedIndex];
                const tarif = Number(selected?.dataset.tarif || 0);
                const satuan = selected?.dataset.satuan || '-';
                const estimasi = Number(selected?.dataset.estimasi || 0);
                const qty = Number(qtyInput.value || 0);

                satuanLabel.textContent = satuan;
                const subtotal = Math.round(tarif * qty);
                subtotalDisplay.value = window.formatRupiah(subtotal);

                grandTotal += subtotal;
                if (estimasi > maxEstimasi) maxEstimasi = estimasi;

                removeBtn.disabled = rows.length === 1;
            });

            document.getElementById('subtotalAwalDisplay').textContent = window.formatRupiah(grandTotal);
            const diskon = Math.max(0, Number(document.getElementById('diskon')?.value || 0));
            const tambahan = Math.max(0, Number(document.getElementById('biaya_tambahan')?.value || 0));
            const totalEstimasi = Math.max(0, grandTotal - diskon + tambahan);

            document.getElementById('grandTotalDisplay').textContent = window.formatRupiah(totalEstimasi);
            document.getElementById('estimasiJamDisplay').textContent = maxEstimasi + ' jam';

            if (maxEstimasi > 0) {
                const estDate = new Date(Date.now() + maxEstimasi * 3600 * 1000);
                document.getElementById('estimasiSelesaiDisplay').textContent = estDate.toLocaleString('id-ID', {
                    day: '2-digit',
                    month: 'long',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } else {
                document.getElementById('estimasiSelesaiDisplay').textContent = '-';
            }

            syncServerPreview();
        };

        let previewTimer = null;
        let previewSeq = 0;
        const syncServerPreview = () => {
            clearTimeout(previewTimer);
            const seq = ++previewSeq;
            previewTimer = setTimeout(async () => {
                const details = [];
                container.querySelectorAll('.detail-row').forEach((row) => {
                    const paketId = row.querySelector('.paket-select')?.value;
                    const qty = row.querySelector('.qty-input')?.value;
                    if (paketId && Number(qty) > 0) {
                        details.push({ paket_id: Number(paketId), jumlah_berat: Number(qty) });
                    }
                });
                if (!details.length) return;
                try {
                    const res = await fetch("{{ route('transaksi.preview') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            diskon: Number(document.getElementById('diskon')?.value || 0),
                            biaya_tambahan: Number(document.getElementById('biaya_tambahan')?.value || 0),
                            details
                        })
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (seq !== previewSeq) return;
                    document.getElementById('subtotalAwalDisplay').textContent = window.formatRupiah(data.subtotal_awal);
                    document.getElementById('grandTotalDisplay').textContent = window.formatRupiah(data.total_biaya);
                    if (data.estimasi_selesai) {
                        document.getElementById('estimasiSelesaiDisplay').textContent = data.estimasi_selesai;
                    }
                } catch {}
            }, 250);
        };

        document.querySelectorAll('.pricing-input').forEach((el) => {
            el.addEventListener('input', recalculate);
        });

        container.addEventListener('change', (e) => {
            if (e.target.classList.contains('paket-select')) recalculate();
        });
        container.addEventListener('input', (e) => {
            if (e.target.classList.contains('qty-input')) recalculate();
        });
        container.addEventListener('click', (e) => {
            const btn = e.target.closest('.remove-row');
            if (btn && !btn.disabled) {
                btn.closest('.detail-row').remove();
                reindexRows();
                recalculate();
            }
        });

        addBtn.addEventListener('click', () => {
            const template = container.querySelector('.detail-row').cloneNode(true);
            template.querySelectorAll('select, input').forEach((el) => {
                if (el.classList.contains('paket-select')) el.selectedIndex = 0;
                if (el.classList.contains('qty-input')) el.value = '1';
                if (el.classList.contains('subtotal-display')) el.value = 'Rp 0';
                if (el.type === 'text' && !el.classList.contains('subtotal-display')) el.value = '';
            });
            template.querySelector('.satuan-label').textContent = '-';
            container.appendChild(template);
            reindexRows();
            recalculate();
        });

        recalculate();
    });
</script>
@endpush
