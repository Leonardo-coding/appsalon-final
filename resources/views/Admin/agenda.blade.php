@extends('layouts.app')

@section('titulo', 'Agenda - AppSalon')

@section('contenido')
@include('admin._menu')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">
        Agenda:
        {{ $vista === 'semana' ? 'semana del ' . $desde->format('d/m') . ' al ' . $hasta->format('d/m/Y') : $fecha->format('d/m/Y') }}
    </h1>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.agenda', ['vista' => $vista, 'fecha' => $anterior->toDateString()]) }}">&laquo; Anterior</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.agenda', ['vista' => $vista]) }}">Hoy</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.agenda', ['vista' => $vista, 'fecha' => $siguiente->toDateString()]) }}">Siguiente &raquo;</a>
        <a class="btn btn-sm {{ $vista === 'dia' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.agenda', ['vista' => 'dia', 'fecha' => $fecha->toDateString()]) }}">Día</a>
        <a class="btn btn-sm {{ $vista === 'semana' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.agenda', ['vista' => 'semana', 'fecha' => $fecha->toDateString()]) }}">Semana</a>
    </div>
</div>

@foreach ($dias as $dia)
    @php $lista = $citas->get($dia->toDateString(), collect()); @endphp
    <div class="card mb-3 shadow-sm">
        <div class="card-header bg-white fw-semibold">{{ ucfirst($dia->locale('es')->isoFormat('dddd D [de] MMMM')) }}</div>
        @if ($lista->isEmpty())
            <div class="card-body text-muted">Sin citas.</div>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @foreach ($lista as $c)
                            <tr>
                                <td class="text-nowrap">{{ substr($c->hora, 0, 5) }} – {{ $c->inicio()->addMinutes($c->duracion)->format('H:i') }}</td>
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
@endforeach
@endsection