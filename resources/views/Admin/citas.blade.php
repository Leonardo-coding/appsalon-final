@extends('layouts.app')

@section('titulo', 'Citas - AppSalon')

@section('contenido')
@include('admin._menu')

<h1 class="h3 mb-3">Gestión de citas</h1>

<form method="GET" action="{{ route('admin.citas') }}" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar cliente (nombre, apellido o correo)">
    </div>
    <div class="col-md-2">
        <select name="estado" class="form-select">
            <option value="">Todos los estados</option>
            @foreach ($estados as $e)
                <option value="{{ $e }}" @selected(request('estado') === $e)>{{ ucfirst($e) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control" title="Desde"></div>
    <div class="col-md-2"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control" title="Hasta"></div>
    <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-primary">Filtrar</button>
        <a href="{{ route('admin.citas') }}" class="btn btn-outline-secondary">Limpiar</a>
    </div>
</form>

@if ($citas->isEmpty())
    <div class="alert alert-light border">No se encontraron citas con esos filtros.</div>
@else
    <div class="table-responsive">
        <table class="table table-sm align-middle bg-white border">
            <thead class="table-light">
                <tr><th>Fecha</th><th>Hora</th><th>Cliente</th><th>Servicios</th><th>Total</th><th>Estado</th><th>Cambiar estado</th></tr>
            </thead>
            <tbody>
                @foreach ($citas as $c)
                    <tr>
                        <td>{{ $c->fecha }}</td>
                        <td>{{ substr($c->hora, 0, 5) }}</td>
                        <td>{{ $c->user->nombre }} {{ $c->user->apellido }}<br><small class="text-muted">{{ $c->user->email }}</small></td>
                        <td>{{ $c->services->pluck('nombre')->implode(', ') }}</td>
                        <td>${{ number_format($c->total, 2) }}</td>
                        <td>@include('admin._badge', ['estado' => $c->estado])</td>
                        <td>
                            <form method="POST" action="{{ route('admin.citas.estado', $c) }}" class="d-flex gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="estado" class="form-select form-select-sm">
                                    @foreach ($estados as $e)
                                        <option value="{{ $e }}" @selected($c->estado === $e)>{{ ucfirst($e) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary">Guardar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $citas->links() }}
@endif
@endsection