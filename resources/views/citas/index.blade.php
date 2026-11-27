@extends('layouts.app')

@section('titulo', 'Mis citas - AppSalon')

@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Mis citas</h1>
    <a href="{{ route('citas.create') }}" class="btn btn-primary">Reservar cita</a>
</div>

<h2 class="h5 mt-4">Próximas citas</h2>
@include('citas._tabla', ['lista' => $proximas])

<h2 class="h5 mt-4">Historial</h2>
@include('citas._tabla', ['lista' => $historial])
@endsection