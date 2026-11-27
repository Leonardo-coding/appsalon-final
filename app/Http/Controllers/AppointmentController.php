<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Mail\CitaNotificacion;
use App\Models\Appointment;
use App\Models\Service;
use App\Support\Disponibilidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AppointmentController extends Controller
{
    /** Mis citas: próximas e historial. */
    public function index(Request $request)
    {
        $citas = Appointment::with('services')
            ->where('usuarioId', $request->user()->id)
            ->get();

        $proximas = $citas
            ->filter(fn ($c) => $c->estado !== 'cancelada' && $c->inicio()->isFuture())
            ->sortBy(fn ($c) => $c->fecha . $c->hora);
        $historial = $citas->diff($proximas)->sortByDesc(fn ($c) => $c->fecha . $c->hora);

        return view('citas.index', compact('proximas', 'historial'));
    }

    public function create()
    {
        $servicios = Service::where('activo', true)->orderBy('nombre')->get();

        return view('citas.form', compact('servicios'));
    }

    /** Devuelve en JSON las horas libres para los servicios y la fecha elegidos. */
    public function disponibilidad(Request $request)
    {
        $request->validate([
            'fecha'       => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'servicios'   => ['required', 'array', 'min:1'],
            'servicios.*' => ['integer', 'exists:servicios,id'],
        ]);

        // La duración se calcula en el servidor, nunca se confía en el navegador
        $duracion = (int) Service::whereIn('id', $request->servicios)->sum('duracion');

        return response()->json([
            'duracion' => $duracion,
            'abierto'  => (bool) Disponibilidad::horarioDelDia($request->fecha),
            'horas'    => Disponibilidad::horasLibres($request->fecha, $duracion, $request->integer('cita') ?: null),
        ]);
    }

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
            return back()->withInput()->withErrors(['hora' => 'Ese horario acaba de ser reservado. Elige otra hora.']);
        }

        $this->enviarCorreo($cita, 'confirmada');

        return redirect()->route('citas.index')->with('exito', 'Tu cita quedó reservada. Te enviamos un correo de confirmación.');
    }

    public function edit(Appointment $cita)
    {
        $this->autorizar($cita);

        if (! $cita->puedeModificarse()) {
            return redirect()->route('citas.index')->with('error', 'Esta cita ya no se puede modificar.');
        }

        $servicios = Service::where('activo', true)->orderBy('nombre')->get();
        $cita->load('services');

        return view('citas.form', compact('servicios', 'cita'));
    }

    public function update(AppointmentRequest $request, Appointment $cita)
    {
        $this->autorizar($cita);

        if (! $cita->puedeModificarse()) {
            return redirect()->route('citas.index')->with('error', 'Esta cita ya no se puede modificar.');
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
            return back()->withInput()->withErrors(['hora' => 'Ese horario acaba de ser reservado. Elige otra hora.']);
        }

        $this->enviarCorreo($cita->fresh(), 'modificada');

        return redirect()->route('citas.index')->with('exito', 'Tu cita fue modificada correctamente.');
    }

    public function cancel(Appointment $cita)
    {
        $this->autorizar($cita);

        if (! $cita->puedeModificarse()) {
            return redirect()->route('citas.index')->with('error', 'Esta cita ya no se puede cancelar.');
        }

        $cita->update(['estado' => 'cancelada']);
        $this->enviarCorreo($cita, 'cancelada');

        return redirect()->route('citas.index')->with('exito', 'La cita fue cancelada.');
    }

    /** Solo el dueño de la cita (o un administrador) puede verla o cambiarla. */
    private function autorizar(Appointment $cita): void
    {
        abort_unless($cita->usuarioId === auth()->id() || auth()->user()->admin, 403);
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