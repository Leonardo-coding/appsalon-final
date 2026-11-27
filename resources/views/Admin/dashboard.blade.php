@extends('layouts.app')

@section('titulo', 'Panel de administración - AppSalon')

@section('contenido')
@include('admin._menu')

<h1 class="h3 mb-3">Panel de administración</h1>

<div class="row g-3 mb-4">
    @foreach ([
        ['Citas de hoy', $stats['citas_hoy'], 'primary'],
        ['Citas pendientes', $stats['pendientes'], 'warning'],
        ['Clientes activos', $stats['clientes'], 'success'],
        ['Ingresos del mes', '$' . number_format($stats['ingresos_mes'], 2), 'info'],
        ['Por cobrar (citas futuras)', '$' . number_format($stats['por_cobrar'], 2), 'secondary'],
    ] as [$titulo, $valor, $color])
        <div class="col-6 col-lg">
            <div class="card border-{{ $color }} h-100">
                <div class="card-body">
                    <div class="text-muted small">{{ $titulo }}</div>
                    <div class="fs-3 fw-semibold">{{ $valor }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <h2 class="h5">Citas de hoy</h2>
        @if ($citasHoy->isEmpty())
            <div class="alert alert-light border">No hay citas para hoy.</div>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle bg-white border">
                    <thead class="table-light"><tr><th>Hora</th><th>Cliente</th><th>Servicios</th><th>Estado</th></tr></thead>
                    <tbody>
                        @foreach ($citasHoy as $c)
                            <tr>
                                <td>{{ substr($c->hora, 0, 5) }}</td>
                                <td>{{ $c->user->nombre }} {{ $c->user->apellido }}</td>
                                <td>{{ $c->services->pluck('nombre')->implode(', ') }}</td>
                                <td>@include('admin._badge', ['estado' => $c->estado])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="col-lg-4">
        <h2 class="h5">Servicios más reservados</h2>
        <ul class="list-group">
            @forelse ($masReservados as $s)
                <li class="list-group-item d-flex justify-content-between">
                    {{ $s->nombre }} <span class="badge bg-dark">{{ $s->total }}</span>
                </li>
            @empty
                <li class="list-group-item text-muted">Aún no hay datos.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection