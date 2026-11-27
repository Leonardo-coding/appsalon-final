@extends('layouts.app')

@section('titulo', 'Usuarios - AppSalon')

@section('contenido')
@include('admin._menu')

<h1 class="h3 mb-3">Gestión de usuarios</h1>

<form method="GET" action="{{ route('admin.usuarios') }}" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar (nombre, apellido o correo)">
    </div>
    <div class="col-md-2">
        <select name="rol" class="form-select">
            <option value="">Todos los roles</option>
            <option value="admin" @selected(request('rol') === 'admin')>Administradores</option>
            <option value="cliente" @selected(request('rol') === 'cliente')>Clientes</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="estado" class="form-select">
            <option value="">Todos los estados</option>
            <option value="activo" @selected(request('estado') === 'activo')>Activos</option>
            <option value="inactivo" @selected(request('estado') === 'inactivo')>Inactivos</option>
        </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-primary">Filtrar</button>
        <a href="{{ route('admin.usuarios') }}" class="btn btn-outline-secondary">Limpiar</a>
    </div>
</form>

@if ($usuarios->isEmpty())
    <div class="alert alert-light border">No se encontraron usuarios.</div>
@else
    <div class="table-responsive">
        <table class="table table-sm align-middle bg-white border">
            <thead class="table-light">
                <tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Rol</th><th>Estado</th><th>Citas</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $u)
                    <tr>
                        <td>{{ $u->nombre }} {{ $u->apellido }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->telefono }}</td>
                        <td><span class="badge bg-{{ $u->admin ? 'dark' : 'info text-dark' }}">{{ $u->admin ? 'Administrador' : 'Cliente' }}</span></td>
                        <td><span class="badge bg-{{ $u->activo ? 'success' : 'secondary' }}">{{ $u->activo ? 'Activo' : 'Inactivo' }}</span></td>
                        <td>{{ $u->appointments_count }}</td>
                        <td class="text-end text-nowrap">
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.usuarios.activo', $u) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-{{ $u->activo ? 'danger' : 'success' }}">{{ $u->activo ? 'Desactivar' : 'Activar' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.usuarios.rol', $u) }}" class="d-inline"
                                      onsubmit="return confirm('¿Cambiar el rol de este usuario?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">{{ $u->admin ? 'Quitar admin' : 'Hacer admin' }}</button>
                                </form>
                            @else
                                <span class="text-muted small">Tu cuenta</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $usuarios->links() }}
@endif
@endsection