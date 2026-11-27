<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte AppSalon</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #212529; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 14px 0 4px; border-bottom: 1px solid #ccc; padding-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 3px 5px; text-align: left; }
        th { background: #f1f3f5; }
        .num { text-align: right; }
        .muted { color: #6c757d; }
    </style>
</head>
<body>
    <h1>AppSalon – Reporte de citas e ingresos</h1>
    <div class="muted">Período: {{ $desde }} al {{ $hasta }} · Generado el {{ now()->format('d/m/Y H:i') }}</div>

    <h2>Resumen</h2>
    <table>
        <tr><th>Citas en el período</th><td class="num">{{ $resumen['total_citas'] }}</td>
            <th>Canceladas</th><td class="num">{{ $resumen['canceladas'] }}</td>
            <th>Clientes atendidos</th><td class="num">{{ $resumen['clientes'] }}</td></tr>
        <tr><th>Ingresos reales (completadas)</th><td class="num">${{ number_format($resumen['ingresos'], 2) }}</td>
            <th>Ingresos por cobrar</th><td class="num">${{ number_format($resumen['proyectado'], 2) }}</td>
            <th>Ticket promedio</th><td class="num">${{ number_format($resumen['ticket'], 2) }}</td></tr>
    </table>

    <h2>Citas por estado</h2>
    <table>
        <tr>
            @foreach ($porEstado as $estado => $cantidad)
                <th>{{ ucfirst($estado) }}</th><td class="num">{{ $cantidad }}</td>
            @endforeach
        </tr>
    </table>

    <h2>Ingresos por {{ $agrupar === 'mes' ? 'mes' : 'día' }}</h2>
    @if ($ingresosPorPeriodo->isEmpty())
        <p class="muted">No hay citas completadas en este período.</p>
    @else
        <table>
            <thead><tr><th>{{ $agrupar === 'mes' ? 'Mes' : 'Fecha' }}</th><th class="num">Ingresos</th></tr></thead>
            <tbody>
                @foreach ($ingresosPorPeriodo as $periodo => $monto)
                    <tr><td>{{ $periodo }}</td><td class="num">${{ number_format($monto, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Servicios más solicitados</h2>
    @if ($serviciosTop->isEmpty())
        <p class="muted">Sin datos.</p>
    @else
        <table>
            <thead><tr><th>Servicio</th><th class="num">Reservas</th></tr></thead>
            <tbody>
                @foreach ($serviciosTop as $nombre => $cantidad)
                    <tr><td>{{ $nombre }}</td><td class="num">{{ $cantidad }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Detalle de citas</h2>
    @if ($citas->isEmpty())
        <p class="muted">No hay citas en este período.</p>
    @else
        <table>
            <thead>
                <tr><th>Fecha</th><th>Hora</th><th>Cliente</th><th>Servicios</th><th>Duración</th><th class="num">Total</th><th>Estado</th></tr>
            </thead>
            <tbody>
                @foreach ($citas as $c)
                    <tr>
                        <td>{{ $c->fecha }}</td>
                        <td>{{ substr($c->hora, 0, 5) }}</td>
                        <td>{{ $c->user->nombre }} {{ $c->user->apellido }}</td>
                        <td>{{ $c->services->pluck('nombre')->implode(', ') }}</td>
                        <td>{{ $c->duracion }} min</td>
                        <td class="num">${{ number_format($c->total, 2) }}</td>
                        <td>{{ ucfirst($c->estado) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>