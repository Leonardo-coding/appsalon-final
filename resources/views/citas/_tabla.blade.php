@php
    $colores = ['pendiente' => 'warning text-dark', 'confirmada' => 'primary', 'completada' => 'success', 'cancelada' => 'secondary'];
@endphp

@if ($lista->isEmpty())
    <div class="alert alert-light border">No hay citas en esta sección.</div>
@else
    <div class="table-responsive">
        <table class="table table-sm align-middle bg-white border">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th><th>Hora</th><th>Servicios</th><th>Duración</th>
                    <th>Total</th><th>Estado</th><th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lista as $c)
                    <tr>
                        <td>{{ $c->fecha }}</td>
                        <td>{{ substr($c->hora, 0, 5) }}</td>
                        <td>{{ $c->services->pluck('nombre')->implode(', ') }}</td>
                        <td>{{ $c->duracion }} min</td>
                        <td>${{ number_format($c->total, 2) }}</td>
                        <td><span class="badge bg-{{ $colores[$c->estado] ?? 'secondary' }}">{{ ucfirst($c->estado) }}</span></td>
                        <td class="text-end">
                            @if ($c->puedeModificarse())
                                <a href="{{ route('citas.edit', $c) }}" class="btn btn-sm btn-outline-primary">Modificar</a>
                                <form method="POST" action="{{ route('citas.cancel', $c) }}" class="d-inline"
                                      onsubmit="return confirm('¿Cancelar esta cita?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-danger">Cancelar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif