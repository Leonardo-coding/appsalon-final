<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ReportController;

Route::get('/', fn () => view('home'))->name('home');

// Catálogo público de servicios
Route::get('/servicios', [ServiceController::class, 'index'])->name('servicios.index');

// Autenticación: solo para visitantes sin sesión
Route::middleware('guest')->group(function () {
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    // Máximo 5 intentos por minuto contra fuerza bruta
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Citas del usuario autenticado
Route::middleware('auth')->prefix('citas')->name('citas.')->group(function () {
    Route::get('/', [AppointmentController::class, 'index'])->name('index');
    Route::get('/reservar', [AppointmentController::class, 'create'])->name('create');
    Route::get('/disponibilidad', [AppointmentController::class, 'disponibilidad'])->name('disponibilidad');
    Route::post('/', [AppointmentController::class, 'store'])->name('store');
    Route::get('/{cita}/editar', [AppointmentController::class, 'edit'])->name('edit');
    Route::put('/{cita}', [AppointmentController::class, 'update'])->name('update');
    Route::patch('/{cita}/cancelar', [AppointmentController::class, 'cancel'])->name('cancel');
});

// CRUD de servicios: solo administradores
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/servicios/crear', [ServiceController::class, 'create'])->name('servicios.create');
    Route::post('/servicios', [ServiceController::class, 'store'])->name('servicios.store');
    Route::get('/servicios/{servicio}/editar', [ServiceController::class, 'edit'])->name('servicios.edit');
    Route::put('/servicios/{servicio}', [ServiceController::class, 'update'])->name('servicios.update');
    Route::delete('/servicios/{servicio}', [ServiceController::class, 'destroy'])->name('servicios.destroy');
});
// Panel de administración: solo administradores
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/agenda', [AdminController::class, 'agenda'])->name('agenda');
    Route::get('/citas', [AdminController::class, 'citas'])->name('citas');
    Route::patch('/citas/{cita}/estado', [AdminController::class, 'cambiarEstado'])->name('citas.estado');
    Route::get('/usuarios', [AdminController::class, 'usuarios'])->name('usuarios');
    Route::patch('/usuarios/{usuario}/activo', [AdminController::class, 'alternarActivo'])->name('usuarios.activo');
    Route::patch('/usuarios/{usuario}/rol', [AdminController::class, 'alternarRol'])->name('usuarios.rol');
    Route::get('/horarios', [AdminController::class, 'horarios'])->name('horarios');
    Route::put('/horarios', [AdminController::class, 'guardarHorarios'])->name('horarios.guardar');
    Route::get('/reportes', [ReportController::class, 'index'])->name('reportes');
    Route::get('/reportes/csv', [ReportController::class, 'csv'])->name('reportes.csv');
    Route::get('/reportes/pdf', [ReportController::class, 'pdf'])->name('reportes.pdf');
});