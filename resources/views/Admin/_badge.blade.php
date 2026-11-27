@php
    $colores = ['pendiente' => 'warning text-dark', 'confirmada' => 'primary', 'completada' => 'success', 'cancelada' => 'secondary'];
@endphp
<span class="badge bg-{{ $colores[$estado] ?? 'secondary' }}">{{ ucfirst($estado) }}</span>