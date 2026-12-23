@if($status === 'lunas')
    <span class="badge sim-badge sim-badge-neon bg-success-subtle text-success border border-success-subtle">
        <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
        <span>Lunas</span>
    </span>
@else
    <span class="badge sim-badge sim-badge-neon bg-danger-subtle text-danger border border-danger-subtle">
        <i class="bi bi-clock-fill" aria-hidden="true"></i>
        <span>Belum Lunas</span>
    </span>
@endif
