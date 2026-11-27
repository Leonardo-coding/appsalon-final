@extends('layouts.app')

@section('titulo', isset($cita) ? 'Modificar cita' : 'Reservar cita')

@section('contenido')
@php
    $seleccionados = array_map('intval', old('servicios', isset($cita) ? $cita->services->pluck('id')->all() : []));
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">{{ isset($cita) ? 'Modificar cita' : 'Reservar cita' }}</h1>

                <form method="POST" novalidate
                      action="{{ isset($cita) ? route('citas.update', $cita) : route('citas.store') }}">
                    @csrf
                    @if (isset($cita))
                        @method('PUT')
                    @endif

                    {{-- 1. Servicios (selección múltiple) --}}
                    <h2 class="h6">1. Elige uno o más servicios</h2>
                    <div class="mb-2 @error('servicios') is-invalid @enderror">
                        @foreach ($servicios as $s)
                            <div class="form-check">
                                <input class="form-check-input srv" type="checkbox" name="servicios[]"
                                       id="s{{ $s->id }}" value="{{ $s->id }}"
                                       data-duracion="{{ $s->duracion }}" data-precio="{{ $s->precio }}"
                                       @checked(in_array($s->id, $seleccionados))>
                                <label class="form-check-label" for="s{{ $s->id }}">
                                    {{ $s->nombre }} — ${{ number_format($s->precio, 2) }} · {{ $s->duracion }} min
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('servicios') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    @error('servicios.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    <p id="resumen" class="fw-semibold text-success mt-2"></p>

                    {{-- 2. Fecha (calendario del navegador) --}}
                    <h2 class="h6 mt-4">2. Elige la fecha</h2>
                    <input type="date" id="fecha" name="fecha" min="{{ now()->toDateString() }}"
                           value="{{ old('fecha', $cita->fecha ?? '') }}"
                           class="form-control w-auto @error('fecha') is-invalid @enderror">
                    @error('fecha') <div class="invalid-feedback">{{ $message }}</div> @enderror

                    {{-- 3. Hora (solo se muestran las horas libres) --}}
                    <h2 class="h6 mt-4">3. Elige la hora</h2>
                    <input type="hidden" id="hora" name="hora"
                           value="{{ old('hora', isset($cita) ? substr($cita->hora, 0, 5) : '') }}">
                    <div id="slots" class="d-flex flex-wrap gap-2"></div>
                    @error('hora') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary">{{ isset($cita) ? 'Guardar cambios' : 'Reservar cita' }}</button>
                        <a href="{{ route('citas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const checks = document.querySelectorAll('.srv');
    const fecha = document.getElementById('fecha');
    const horaInput = document.getElementById('hora');
    const slots = document.getElementById('slots');
    const resumen = document.getElementById('resumen');
    const citaId = {{ isset($cita) ? $cita->id : 'null' }};

    const seleccionados = () => [...checks].filter(c => c.checked);

    function actualizarResumen() {
        const sel = seleccionados();
        const dur = sel.reduce((s, c) => s + Number(c.dataset.duracion), 0);
        const total = sel.reduce((s, c) => s + Number(c.dataset.precio), 0);
        resumen.textContent = sel.length
            ? `${sel.length} servicio(s) · ${dur} min · Total $${total.toFixed(2)}`
            : 'Selecciona al menos un servicio.';
    }

    function marcarHora() {
        slots.querySelectorAll('button').forEach(b => {
            b.className = 'btn btn-sm ' + (b.textContent === horaInput.value ? 'btn-primary' : 'btn-outline-primary');
        });
    }

    async function cargarHoras() {
        slots.innerHTML = '';
        const sel = seleccionados();
        if (!sel.length || !fecha.value) {
            slots.innerHTML = '<p class="text-muted mb-0">Elige los servicios y una fecha para ver las horas disponibles.</p>';
            return;
        }

        const params = new URLSearchParams({ fecha: fecha.value });
        sel.forEach(c => params.append('servicios[]', c.value));
        if (citaId) params.append('cita', citaId);

        try {
            const r = await fetch(`{{ route('citas.disponibilidad') }}?${params}`, { headers: { 'Accept': 'application/json' } });
            if (!r.ok) {
                slots.innerHTML = '<p class="text-danger mb-0">No se pudo consultar la disponibilidad. Revisa la fecha.</p>';
                return;
            }
            const data = await r.json();

            if (!data.abierto) {
                horaInput.value = '';
                slots.innerHTML = '<p class="text-danger mb-0">El salón no atiende ese día. Elige otra fecha.</p>';
                return;
            }
            if (!data.horas.length) {
                horaInput.value = '';
                slots.innerHTML = '<p class="text-danger mb-0">No hay horas disponibles ese día para esa duración.</p>';
                return;
            }
            if (!data.horas.includes(horaInput.value)) horaInput.value = '';

            data.horas.forEach(h => {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = h;
                b.addEventListener('click', () => { horaInput.value = h; marcarHora(); });
                slots.appendChild(b);
            });
            marcarHora();
        } catch (e) {
            slots.innerHTML = '<p class="text-danger mb-0">Error de conexión al consultar la disponibilidad.</p>';
        }
    }

    checks.forEach(c => c.addEventListener('change', () => { actualizarResumen(); cargarHoras(); }));
    fecha.addEventListener('change', cargarHoras);
    actualizarResumen();
    cargarHoras();
</script>
@endpush