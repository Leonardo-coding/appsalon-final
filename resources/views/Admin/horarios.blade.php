@extends('layouts.app')

@section('titulo', 'Horarios - AppSalon')

@section('contenido')
@include('admin._menu')

@php $nombres = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']; @endphp

<h1 class="h3 mb-1">Horarios de atención</h1>
<p class="text-muted">Estas horas definen las citas que los clientes pueden reservar. Los días desmarcados aparecen como cerrados.</p>

<form method="POST" action="{{ route('admin.horarios.guardar') }}" novalidate>
    @csrf
    @method('PUT')

    <div class="table-responsive">
        <table class="table align-middle bg-white border">
            <thead class="table-light"><tr><th>Día</th><th>Abre</th><th>Cierra</th><th>Atiende</th></tr></thead>
            <tbody>
                @foreach ($horarios as $h)
                    @php $d = $h->dia_semana; @endphp
                    <tr>
                        <td class="fw-semibold">{{ $nombres[$d] }}</td>
                        <td>
                            <input type="time" name="horarios[{{ $d }}][abre]" value="{{ old("horarios.$d.abre", substr($h->abre, 0, 5)) }}"
                                   class="form-control w-auto @error("horarios.$d.abre") is-invalid @enderror">
                            @error("horarios.$d.abre") <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </td>
                        <td>
                            <input type="time" name="horarios[{{ $d }}][cierra]" value="{{ old("horarios.$d.cierra", substr($h->cierra, 0, 5)) }}"
                                   class="form-control w-auto @error("horarios.$d.cierra") is-invalid @enderror">
                            @error("horarios.$d.cierra") <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="horarios[{{ $d }}][activo]" value="1"
                                       @checked(old("horarios.$d.activo", $h->activo))>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <button class="btn btn-primary">Guardar horarios</button>
</form>
@endsection