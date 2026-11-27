@extends('layouts.app')

@section('titulo', isset($servicio) ? 'Editar servicio' : 'Nuevo servicio')

@section('contenido')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h4 mb-3">{{ isset($servicio) ? 'Editar servicio' : 'Nuevo servicio' }}</h2>

                <form method="POST" novalidate
                      action="{{ isset($servicio) ? route('servicios.update', $servicio) : route('servicios.store') }}">
                    @csrf
                    @if (isset($servicio))
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $servicio->nombre ?? '') }}"
                               class="form-control @error('nombre') is-invalid @enderror">
                        @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label for="precio" class="form-label">Precio</label>
                            <input type="text" inputmode="decimal" id="precio" name="precio" value="{{ old('precio', $servicio->precio ?? '') }}"
                                   class="form-control @error('precio') is-invalid @enderror">
                            @error('precio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-6 mb-3">
                            <label for="duracion" class="form-label">Duración (minutos)</label>
                            <input type="number" id="duracion" name="duracion" min="10" max="480" step="5"
                                   value="{{ old('duracion', $servicio->duracion ?? 60) }}"
                                   class="form-control @error('duracion') is-invalid @enderror">
                            @error('duracion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción (opcional)</label>
                        <textarea id="descripcion" name="descripcion" rows="2"
                                  class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $servicio->descripcion ?? '') }}</textarea>
                        @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="activo" value="0">
                        <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"
                               @checked((bool) old('activo', $servicio->activo ?? true))>
                        <label class="form-check-label" for="activo">Disponible para reservar y visible en el catálogo</label>
                    </div>

                    <div class="d-flex gap-2">
                        <button class="btn btn-primary">Guardar</button>
                        <a href="{{ route('servicios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection