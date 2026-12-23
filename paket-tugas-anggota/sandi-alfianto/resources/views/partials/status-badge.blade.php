@php
    $map = [
        'antre' => ['class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'icon' => 'bi-hourglass-split', 'label' => 'Antre', 'pulse' => false],
        'cuci' => ['class' => 'bg-primary-subtle text-primary border border-primary-subtle', 'icon' => 'bi-droplet-fill', 'label' => 'Cuci', 'pulse' => true],
        'setrika' => ['class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'icon' => 'bi-thermometer-half', 'label' => 'Setrika', 'pulse' => true],
        'siap_diambil' => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'bi-bag-check-fill', 'label' => 'Siap Diambil', 'pulse' => false],
        'diantar' => ['class' => 'bg-info-subtle text-info-emphasis border border-info-subtle', 'icon' => 'bi-truck', 'label' => 'Diantar', 'pulse' => true],
        'selesai' => ['class' => 'bg-dark text-white', 'icon' => 'bi-check2-all', 'label' => 'Selesai', 'pulse' => false],
    ];
    $item = $map[$status] ?? ['class' => 'bg-secondary text-white', 'icon' => 'bi-circle', 'label' => ucfirst($status), 'pulse' => false];
@endphp
<span class="badge sim-badge sim-badge-neon {{ $item['class'] }}">
    @if($item['pulse'])
        <span class="sim-pulse-dot" aria-hidden="true"></span>
    @else
        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
    @endif
    <span>{{ $item['label'] }}</span>
</span>
