<h2>Hola, {{ $cita->user->nombre }}</h2>

<p>
    @if ($tipo === 'cancelada')
        Tu cita fue <strong>cancelada</strong>.
    @elseif ($tipo === 'modificada')
        Tu cita fue <strong>modificada</strong>. Estos son los nuevos datos:
    @else
        Tu cita quedó <strong>confirmada</strong>. Te esperamos:
    @endif
</p>

<ul>
    <li>Fecha: {{ $cita->fecha }}</li>
    <li>Hora: {{ substr($cita->hora, 0, 5) }}</li>
    <li>Servicios: {{ $cita->services->pluck('nombre')->implode(', ') }}</li>
    <li>Duración: {{ $cita->duracion }} minutos</li>
    <li>Total: ${{ number_format($cita->total, 2) }}</li>
</ul>

<p>Gracias por elegir AppSalon.</p>