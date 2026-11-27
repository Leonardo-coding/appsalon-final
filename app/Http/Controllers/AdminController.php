<?php

namespace App\Http\Controllers;

use App\Mail\CitaNotificacion;
use App\Models\Appointment;
use App\Models\Horario;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    const ESTADOS = ['pendiente', 'confirmada', 'completada', 'cancelada'];

    /** Dashboard con estadísticas. */
    public function dashboard()
    {
        $hoy = now()->toDateString();

        $stats = [
            'citas_hoy'    => Appointment::where('fecha', $hoy)->where('estado', '!=', 'cancelada')->count(),
            'pendientes'   => Appointment::where('estado', 'pendiente')->count(),
            'clientes'     => User::where('admin', false)->where('activo', true)->count(),

            // Ingresos reales: citas completadas en el mes actual
            'ingresos_mes' => Appointment::where('estado', 'completada')
                ->whereBetween('fecha', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('total'),

            // Ingresos esperados: citas futuras pendientes o confirmadas
            'por_cobrar'   => Appointment::whereIn('estado', ['pendiente', 'confirmada'])
                ->where('fecha', '>=', $hoy)
                ->sum('total'),
        ];

        $citasHoy = Appointment::with(['user', 'services'])
            ->where('fecha', $hoy)->where('estado', '!=', 'cancelada')
            ->orderBy('hora')->get();

        $masReservados = DB::table('citasServicios')
            ->join('servicios', 'servicios.id', '=', 'citasServicios.servicioId')
            ->join('citas', 'citas.id', '=', 'citasServicios.citaId')
            ->where('citas.estado', '!=', 'cancelada')
            ->select('servicios.nombre', DB::raw('COUNT(*) as total'))
            ->groupBy('servicios.id', 'servicios.nombre')
            ->orderByDesc('total')->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'citasHoy', 'masReservados'));
    }

    /** Agenda por día o por semana. */
    public function agenda(Request $request)
    {
        $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'vista' => ['nullable', Rule::in(['dia', 'semana'])],
        ]);

        $vista = $request->input('vista', 'dia');
        $fecha = Carbon::parse($request->input('fecha') ?: now()->toDateString());

        if ($vista === 'semana') {
            $desde = $fecha->copy()->startOfWeek(Carbon::MONDAY);
            $hasta = $fecha->copy()->endOfWeek(Carbon::SUNDAY);
            $anterior = $desde->copy()->subWeek();
            $siguiente = $desde->copy()->addWeek();
        } else {
            $desde = $fecha->copy();
            $hasta = $fecha->copy();
            $anterior = $fecha->copy()->subDay();
            $siguiente = $fecha->copy()->addDay();
        }

        $citas = Appointment::with(['user', 'services'])
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->orderBy('fecha')->orderBy('hora')
            ->get()->groupBy('fecha');

        $dias = collect();

        for ($d = $desde->copy(); $d <= $hasta; $d->addDay()) {
            $dias->push($d->copy());
        }

        return view('admin.agenda', compact('vista', 'fecha', 'desde', 'hasta', 'anterior', 'siguiente', 'citas', 'dias'));
    }

    /** Lista de citas con búsqueda y filtros. */
    public function citas(Request $request)
    {
        $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in(self::ESTADOS)],
            'desde'  => ['nullable', 'date_format:Y-m-d'],
            'hasta'  => ['nullable', 'date_format:Y-m-d'],
        ]);

        $citas = Appointment::with(['user', 'services'])
            ->when($request->q, fn ($q, $t) => $q->whereHas('user', fn ($u) => $u->where(
                fn ($w) => $w->where('nombre', 'like', "%$t%")
                    ->orWhere('apellido', 'like', "%$t%")
                    ->orWhere('email', 'like', "%$t%")
            )))
            ->when($request->estado, fn ($q, $e) => $q->where('estado', $e))
            ->when($request->desde, fn ($q, $d) => $q->where('fecha', '>=', $d))
            ->when($request->hasta, fn ($q, $h) => $q->where('fecha', '<=', $h))
            ->orderByDesc('fecha')->orderByDesc('hora')
            ->paginate(10)->withQueryString();

        return view('admin.citas', ['citas' => $citas, 'estados' => self::ESTADOS]);
    }

    public function cambiarEstado(Request $request, Appointment $cita)
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::in(self::ESTADOS)]
        ]);

        $anterior = $cita->estado;
        $cita->update($datos);

        if ($datos['estado'] === 'cancelada' && $anterior !== 'cancelada') {
            try {
                $cita->load(['user', 'services']);
                Mail::to($cita->user->email)->send(new CitaNotificacion($cita, 'cancelada'));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('exito', 'Estado de la cita actualizado.');
    }

    /** Lista de usuarios con búsqueda y filtros. */
    public function usuarios(Request $request)
    {
        $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'rol'    => ['nullable', Rule::in(['admin', 'cliente'])],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo'])],
        ]);

        $usuarios = User::withCount('appointments')
            ->when($request->q, fn ($q, $t) => $q->where(
                fn ($w) => $w->where('nombre', 'like', "%$t%")
                    ->orWhere('apellido', 'like', "%$t%")
                    ->orWhere('email', 'like', "%$t%")
            ))
            ->when($request->rol === 'admin', fn ($q) => $q->where('admin', true))
            ->when($request->rol === 'cliente', fn ($q) => $q->where('admin', false))
            ->when($request->estado === 'activo', fn ($q) => $q->where('activo', true))
            ->when($request->estado === 'inactivo', fn ($q) => $q->where('activo', false))
            ->orderBy('nombre')->paginate(10)->withQueryString();

        return view('admin.usuarios', compact('usuarios'));
    }

    public function alternarActivo(User $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $usuario->update(['activo' => ! $usuario->activo]);

        if (! $usuario->activo) {
            $usuario->tokens()->delete(); // la API deja de aceptar sus tokens
        }

        return back()->with('exito', 'La cuenta de ' . $usuario->nombre . ($usuario->activo ? ' fue activada.' : ' fue desactivada.'));
    }

    public function alternarRol(User $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No puedes cambiar tu propio rol.');
        }

        $usuario->update(['admin' => ! $usuario->admin]);

        return back()->with('exito', $usuario->nombre . ($usuario->admin ? ' ahora es administrador.' : ' ahora es cliente.'));
    }

    /** Horarios de atención del salón. */
    public function horarios()
    {
        $horarios = Horario::orderByRaw('(dia_semana + 6) % 7')->get(); // de lunes a domingo

        return view('admin.horarios', compact('horarios'));
    }

    public function guardarHorarios(Request $request)
    {
        $request->validate([
            'horarios.*.abre'   => ['required', 'date_format:H:i'],
            'horarios.*.cierra' => ['required', 'date_format:H:i'],
        ], [
            'horarios.*.abre.required'      => 'Indica la hora de apertura.',
            'horarios.*.cierra.required'    => 'Indica la hora de cierre.',
            'horarios.*.abre.date_format'   => 'La hora de apertura no es válida.',
            'horarios.*.cierra.date_format' => 'La hora de cierre no es válida.',
        ]);

        foreach (range(0, 6) as $dia) {
            $h = $request->input("horarios.$dia", []);

            if (($h['cierra'] ?? '') <= ($h['abre'] ?? '')) {
                return back()->withInput()->withErrors([
                    "horarios.$dia.cierra" => 'El cierre debe ser posterior a la apertura.'
                ]);
            }
        }

        foreach (range(0, 6) as $dia) {
            $h = $request->input("horarios.$dia");

            Horario::where('dia_semana', $dia)->update([
                'abre'   => $h['abre'],
                'cierra' => $h['cierra'],
                'activo' => $request->boolean("horarios.$dia.activo"),
            ]);
        }

        return back()->with('exito', 'Horarios actualizados correctamente.');
    }
}
