<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CitaController;
use App\Http\Controllers\Api\ServicioController;
use Illuminate\Support\Facades\Route;

// Públicas
Route::get('/servicios', [ServicioController::class, 'index']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Requieren token (Authorization: Bearer ...)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/disponibilidad', [CitaController::class, 'disponibilidad']);
    Route::get('/citas/usuario/{usuario}', [CitaController::class, 'porUsuario']);
    Route::post('/citas', [CitaController::class, 'store']);
    Route::put('/citas/{cita}', [CitaController::class, 'update']);
    Route::delete('/citas/{cita}', [CitaController::class, 'cancel']);
});