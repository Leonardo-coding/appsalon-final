<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppointmentRequest;
use App\Http\Resources\CitaResource;
use App\Mail\CitaNotificacion;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Support\Disponibilidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CitaController extends Controller
{
    /** Citas de un usuario: solo las propias, salvo que seas administrador. */
    public function porUsuario(Request $request, User $usuario)
    {
        abort_unless(
            $request->user()->id === $usuario->id || $request->user()->admin,
            403,
            'No puedes ver las citas de otro usuario.'
        );

        $citas = Appointment::with('services')
            ->where('usuarioId', $usuario->id)
            ->orderByDesc('fecha')->orderByDesc('hora')
            ->get();

        return CitaResource::collection($citas);
    }

    /** Horas libres para una fecha y unos servicios. */
    public function disponibilidad(Request $request)
    {
        $request->validate([
            'fecha'       => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'servicios'   => ['required', 'array', 'min:1'],
            'servicios.*' => ['integer', 'exists:servicios,id'],
        ]);

        $duracion = (int) Service::whereIn('id', $request->servicios)->sum('duracion');

        return response()->json([
            'fecha'            => $request->fecha,
            'duracion_minutos' => $duracion,
            'abierto'          => (bool) Disponibilidad::horarioDelDia($request->fecha),
            'horas'            => Disponibilidad::horasLibres($request->fecha, $duracion),
        ]);
    }

    /** Crea una cita para el usuario del token. */
    public function store(AppointmentRequest $request)
    {
        $servicios = Service::whereIn('id', $request->servicios)->get();

        $cita = DB::transaction(function () use ($request, $servicios) {
            // Bloquea las citas del día y vuelve a comprobar, por si otra persona reservó a la vez
            Appointment::where('fecha', $request->fecha)->lockForUpdate()->get();
            if (! Disponibilidad::estaLibre($request->fecha, $request->hora, (int) $servicios->sum('duracion'))) {
                return null;
            }

            $cita = Appointment::create([
                'fecha'     => $request->fecha,
                'hora'      => $request->hora,
                'usuarioId' => $request->user()->id,
                'total'     => $servicios->sum('precio'),
                'duracion'  => $servicios->sum('duracion'),
                'estado'    => 'confirmada',
            ]);
            $cita->services()->attach($servicios->pluck('id'));

            return $cita;
        });

        if (! $cita) {
            return response()->json([
                'message' => 'Ese horario acaba de ser reservado. Elige otra hora.',
                'errors'  => ['hora' => ['Ese horario acaba de ser reservado. Elige otra hora.']],
            ], 422);
        }

        $this->enviarCorreo($cita, 'confirmada');

        return (new CitaResource($cita->load('services')))->response()->setStatusCode(201);
    }

    /** Modifica fecha, hora y servicios de una cita propia. */
    public function update(AppointmentRequest $request, Appointment $cita)
    {
        $this->autorizar($request, $cita);

        if (! $cita->puedeModificarse()) {
            return response()->json(['message' => 'Esta cita ya no se puede modificar.'], 409);
        }

        $servicios = Service::whereIn('id', $request->servicios)->get();

        $ok = DB::transaction(function () use ($request, $cita, $servicios) {
            Appointment::where('fecha', $request->fecha)->lockForUpdate()->get();
            if (! Disponibilidad::estaLibre($request->fecha, $request->hora, (int) $servicios->sum('duracion'), $cita->id)) {
                return false;
            }

            $cita->update([
                'fecha'    => $request->fecha,
                'hora'     => $request->hora,
                'total'    => $servicios->sum('precio'),
                'duracion' => $servicios->sum('duracion'),
            ]);
            $cita->services()->sync($servicios->pluck('id'));

            return true;
        });

        if (! $ok) {
            return response()->json([
                'message' => 'Ese horario acaba de ser reservado. Elige otra hora.',
                'errors'  => ['hora' => ['Ese horario acaba de ser reservado. Elige otra hora.']],
            ], 422);
        }

        $this->enviarCorreo($cita->fresh(), 'modificada');

        return new CitaResource($cita->fresh()->load('services'));
    }

    /** Cancela una cita (no se borra: queda en el historial como "cancelada"). */
    public function cancel(Request $request, Appointment $cita)
    {
        $this->autorizar($request, $cita);

        if (! $cita->puedeModificarse()) {
            return response()->json(['message' => 'Esta cita ya no se puede cancelar.'], 409);
        }

        $cita->update(['estado' => 'cancelada']);
        $this->enviarCorreo($cita, 'cancelada');

        return new CitaResource($cita->load('services'));
    }

    /** Solo el dueño de la cita (o un administrador) puede cambiarla. */
    private function autorizar(Request $request, Appointment $cita): void
    {
        abort_unless($cita->usuarioId === $request->user()->id || $request->user()->admin, 403, 'Esta cita no es tuya.');
    }

    /** Un fallo del correo no debe impedir que la cita quede guardada. */
    private function enviarCorreo(Appointment $cita, string $tipo): void
    {
        try {
            $cita->load(['user', 'services']);
            Mail::to($cita->user->email)->send(new CitaNotificacion($cita, $tipo));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
