<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /** Pantalla de reportes con gráficas. */
    public function index(Request $request)
    {
        return view('reportes.index', $this->datos($request));
    }

    /** Exportación a CSV (se abre directamente en Excel). */
    public function csv(Request $request)
    {
        $d = $this->datos($request);
        $nombre = "reporte-citas_{$d['desde']}_{$d['hasta']}.csv";

        return response()->streamDownload(function () use ($d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8: Excel muestra bien las tildes y la ñ

            fputcsv($out, ['ID', 'Fecha', 'Hora', 'Cliente', 'Correo', 'Servicios', 'Duración (min)', 'Total', 'Estado'], ';');
            foreach ($d['citas'] as $c) {
                fputcsv($out, [
                    $c->id,
                    $c->fecha,
                    substr($c->hora, 0, 5),
                    $this->seguro($c->user->nombre . ' ' . $c->user->apellido),
                    $this->seguro($c->user->email),
                    $this->seguro($c->services->pluck('nombre')->implode(', ')),
                    $c->duracion,
                    number_format($c->total, 2, '.', ''),
                    ucfirst($c->estado),
                ], ';');
            }
            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Exportación a PDF. */
    public function pdf(Request $request)
    {
        $d = $this->datos($request);

        return Pdf::loadView('reportes.pdf', $d)
            ->setPaper('a4', 'landscape')
            ->download("reporte-citas_{$d['desde']}_{$d['hasta']}.pdf");
    }

    /** Datos comunes a la pantalla, al CSV y al PDF. */
    private function datos(Request $request): array
    {
        $request->validate([
            'desde'   => ['nullable', 'date_format:Y-m-d'],
            'hasta'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'agrupar' => ['nullable', Rule::in(['dia', 'mes'])],
        ]);

        $desde = $request->input('desde') ?: now()->startOfMonth()->toDateString();
        $hasta = $request->input('hasta') ?: now()->toDateString();
        if ($hasta < $desde) {
            $hasta = $desde;
        }
        $agrupar = $request->input('agrupar', 'dia');

        $citas = Appointment::with(['user', 'services'])
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderBy('fecha')->orderBy('hora')
            ->get();

        $completadas = $citas->where('estado', 'completada');

        $porEstado = collect(AdminController::ESTADOS)
            ->mapWithKeys(fn ($e) => [$e => $citas->where('estado', $e)->count()]);

        $resumen = [
            'total_citas' => $citas->count(),
            'canceladas'  => $porEstado['cancelada'],
            'ingresos'    => $completadas->sum('total'),
            'proyectado'  => $citas->whereIn('estado', ['pendiente', 'confirmada'])->sum('total'),
            'ticket'      => $completadas->count() ? $completadas->sum('total') / $completadas->count() : 0,
            'clientes'    => $citas->where('estado', '!=', 'cancelada')->pluck('usuarioId')->unique()->count(),
        ];

        // Ingresos reales (citas completadas) agrupados por día o por mes
        $ingresosPorPeriodo = $completadas
            ->groupBy(fn ($c) => $agrupar === 'mes' ? substr($c->fecha, 0, 7) : $c->fecha)
            ->map(fn ($g) => round($g->sum('total'), 2))
            ->sortKeys();

        // Servicios más solicitados (sin contar citas canceladas)
        $serviciosTop = $citas->where('estado', '!=', 'cancelada')
            ->flatMap(fn ($c) => $c->services->pluck('nombre'))
            ->countBy()->sortDesc()->take(8);

        return compact('desde', 'hasta', 'agrupar', 'citas', 'resumen', 'porEstado', 'ingresosPorPeriodo', 'serviciosTop');
    }

    /** Evita la inyección de fórmulas en Excel (valores que empiezan por = + - @). */
    private function seguro(string $valor): string
    {
        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
    }
}