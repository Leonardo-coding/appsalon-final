<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServicioResource;
use App\Models\Service;

class ServicioController extends Controller
{
    public function index()
    {
        return ServicioResource::collection(
            Service::where('activo', true)->orderBy('nombre')->get()
        );
    }
}
