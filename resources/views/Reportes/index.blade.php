@extends('layouts.app')

@section('titulo', 'Reportes - AppSalon')

@section('contenido')
@include('admin._menu')

<h1 class="h3 mb-3">Reportes de citas e ingresos</h1>

<form method="GET" action="{{ route('admin.reportes') }}" class="row g-2 align-items-end mb-3">
    <div class="col-6 col-md-3">
        <label class="form-label small mb-1" for="desde">Desde</label>
        <input type="date" id="desde" name="desde" value="{{ $desde }}" class="form-control">
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label small mb-1" for="hasta">Hasta</label>
        <input type="date" id="hasta" name="hasta" value="{{ $hasta }}" class="form-control @error('hasta') is-invalid @enderror">
        @error('hasta') <div class="invalid-feedback">La fecha final no puede ser anterior a la inicial.</div> @enderror
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small mb-1" for="agrupar">Ingresos por</label>
        <select id="agrupar" name="agrupar" class="form-select">
            <option value="dia" @selected($agrupar === 'dia')>Día</option>
            <option value="mes" @selected($agrupar === 'mes')>Mes</option>
        </select>
    </div>
    <div class="col-6 col-md-4 d-flex flex-wrap gap-2">
        <button class="btn btn-primary">Generar</button>
        <a class="btn btn-outline-danger" href="{{ route('admin.reportes.pdf', request()->query()) }}">Exportar PDF</a>
        <a class="btn btn-outline-success" href="{{ route('admin.reportes.csv', request()->query()) }}">Exportar CSV</a>
    </div>
</form>

<p class="text-muted">Período: {{ $desde }} al {{ $hasta }}. Los ingresos reales cuentan solo las citas <strong>completadas</strong>.</p>

<div class="row g-3 mb-4">
    @foreach ([
        ['Citas en el período', $resumen['total_citas'], 'primary'],
        ['Canceladas', $resumen['canceladas'], 'secondary'],
        ['Clientes atendidos', $resumen['clientes'], 'success'],
        ['Ingresos reales', '$' . number_format($resumen['ingresos'], 2), 'info'],
        ['Ingresos por cobrar', '$' . number_format($resumen['proyectado'], 2), 'warning'],
        ['Ticket promedio', '$' . number_format($resumen['ticket'], 2), 'dark'],
    ] as [$titulo, $valor, $color])
        <div class="col-6 col-lg-2">
            <div class="card border-{{ $color }} h-100">
                <div class="card-body p-2">
                    <div class="text-muted small">{{ $titulo }}</div>
                    <div class="fs-5 fw-semibold">{{ $valor }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div id="aviso-chart" class="alert alert-warning d-none">No se encontró la librería de gráficas (public/js/chart.umd.js). Las tablas siguen disponibles.</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6">Ingresos por {{ $agrupar === 'mes' ? 'mes' : 'día' }}</h2>
            <div style="position:relative;height:260px"><canvas id="grafIngresos"></canvas></div>
            @if ($ingresosPorPeriodo->isEmpty()) <p class="text-muted small mb-0 mt-2">No hay citas completadas en este período.</p> @endif
        </div></div>
    </div>
    <div class="col-lg-3">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6">Citas por estado</h2>
            <div style="position:relative;height:260px"><canvas id="grafEstados"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-3">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6">Servicios más solicitados</h2>
            <div style="position:relative;height:260px"><canvas id="grafServicios"></canvas></div>
            @if ($serviciosTop->isEmpty()) <p class="text-muted small mb-0 mt-2">Sin datos.</p> @endif
        </div></div>
    </div>
</div>

<h2 class="h5">Detalle de citas</h2>
@if ($citas->isEmpty())
    <div class="alert alert-light border">No hay citas en este período.</div>
@else
    <div class="table-responsive">
        <table class="table table-sm align-middle bg-white border">
            <thead class="table-light">
                <tr><th>Fecha</th><th>Hora</th><th>Cliente</th><th>Servicios</th><th>Duración</th><th class="text-end">Total</th><th>Estado</th></tr>
            </thead>
            <tbody>
                @foreach ($citas as $c)
                    <tr>
                        <td>{{ $c->fecha }}</td>
                        <td>{{ substr($c->hora, 0, 5) }}</td>
                        <td>{{ $c->user->nombre }} {{ $c->user->apellido }}</td>
                        <td>{{ $c->services->pluck('nombre')->implode(', ') }}</td>
                        <td>{{ $c->duracion }} min</td>
                        <td class="text-end">${{ number_format($c->total, 2) }}</td>
                        <td>@include('admin._badge', ['estado' => $c->estado])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/chart.umd.js') }}"></script>
<script>
    if (typeof Chart === 'undefined') {
        document.getElementById('aviso-chart').classList.remove('d-none');
    } else {
        const ingresos = @json($ingresosPorPeriodo);
        const estados = @json($porEstado);
        const servicios = @json($serviciosTop);
        const opciones = { responsive: true, maintainAspectRatio: false };

        new Chart(document.getElementById('grafIngresos'), {
            type: 'bar',
            data: { labels: Object.keys(ingresos), datasets: [{ label: 'Ingresos ($)', data: Object.values(ingresos), backgroundColor: '#198754' }] },
            options: { ...opciones, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });

        new Chart(document.getElementById('grafEstados'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(estados).map(e => e.charAt(0).toUpperCase() + e.slice(1)),
                datasets: [{ data: Object.values(estados), backgroundColor: ['#ffc107', '#0d6efd', '#198754', '#6c757d'] }]
            },
            options: { ...opciones, plugins: { legend: { position: 'bottom' } } }
        });

        new Chart(document.getElementById('grafServicios'), {
            type: 'bar',
            data: { labels: Object.keys(servicios), datasets: [{ label: 'Reservas', data: Object.values(servicios), backgroundColor: '#0d6efd' }] },
            options: { ...opciones, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
</script>
@endpush