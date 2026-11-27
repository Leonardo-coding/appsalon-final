<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CitaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'fecha'            => $this->fecha,
            'hora'             => substr($this->hora, 0, 5),
            'duracion_minutos' => $this->duracion,
            'total'            => (float) $this->total,
            'estado'           => $this->estado,
            'usuario_id'       => $this->usuarioId,
            'servicios'        => ServicioResource::collection($this->whenLoaded('services')),
        ];
    }
}