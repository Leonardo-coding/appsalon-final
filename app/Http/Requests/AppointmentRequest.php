<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Support\Disponibilidad;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el acceso lo controla el middleware "auth" y el controlador
    }

    public function rules(): array
    {
        return [
            'servicios'   => ['required', 'array', 'min:1'],
            'servicios.*' => ['integer', Rule::exists('servicios', 'id')->where('activo', true)],
            'fecha'       => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora'        => ['required', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'servicios.required'     => 'Selecciona al menos un servicio.',
            'servicios.min'          => 'Selecciona al menos un servicio.',
            'servicios.*.exists'     => 'Uno de los servicios elegidos no está disponible.',
            'fecha.required'         => 'Elige una fecha.',
            'fecha.date_format'      => 'La fecha no es válida.',
            'fecha.after_or_equal'   => 'La fecha no puede ser anterior a hoy.',
            'hora.required'          => 'Elige una hora disponible.',
            'hora.date_format'       => 'La hora no es válida.',
        ];
    }

    /** Comprobación final: el horario elegido debe estar libre. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $duracion = (int) Service::whereIn('id', $this->servicios)->sum('duracion');
                $ignorar = $this->route('cita')?->id; // al modificar, la propia cita no cuenta

                if (! Disponibilidad::estaLibre($this->fecha, $this->hora, $duracion, $ignorar)) {
                    $validator->errors()->add('hora', 'Ese horario no está disponible. Elige otra hora.');
                }
            },
        ];
    }
}
