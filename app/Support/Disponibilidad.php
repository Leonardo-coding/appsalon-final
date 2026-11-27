<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Horario;
use Illuminate\Support\Carbon;

class Disponibilidad
{
    /** Cada cuántos minutos puede empezar una cita. */
    const PASO = 30;

    /** Horario del salón para esa fecha, o null si ese día no atiende. */
    public static function horarioDelDia(string $fecha): ?Horario
    {
        return Horario::where('dia_semana', Carbon::parse($fecha)->dayOfWeek) // 0 = domingo
            ->where('activo', true)
            ->first();
    }

    /** Horas de inicio libres ("09:00", "09:30"...) para una cita de $duracion minutos. */
    public static function horasLibres(string $fecha, int $duracion, ?int $ignorarCitaId = null): array
    {
        $horario = self::horarioDelDia($fecha);
        if (! $horario) {
            return [];
        }

        $abre = self::minutos($horario->abre);
        $cierra = self::minutos($horario->cierra);

        // Intervalos [inicio, fin) ya ocupados ese día (las canceladas no cuentan)
        $ocupadas = Appointment::where('fecha', $fecha)
            ->where('estado', '!=', 'cancelada')
            ->when($ignorarCitaId, fn ($q) => $q->where('id', '!=', $ignorarCitaId))
            ->get(['hora', 'duracion'])
            ->map(fn ($c) => [self::minutos($c->hora), self::minutos($c->hora) + $c->duracion]);

        // Si es hoy, no se ofrecen horas que ya pasaron
        $ahora = $fecha === now()->toDateString() ? now()->hour * 60 + now()->minute : null;

        $libres = [];
        for ($inicio = $abre; $inicio + $duracion <= $cierra; $inicio += self::PASO) {
            if ($ahora !== null && $inicio <= $ahora) {
                continue;
            }
            $fin = $inicio + $duracion;
            // Hay solapamiento si empieza antes de que termine la otra y termina después de que empiece
            $choca = $ocupadas->contains(fn ($o) => $inicio < $o[1] && $fin > $o[0]);
            if (! $choca) {
                $libres[] = sprintf('%02d:%02d', intdiv($inicio, 60), $inicio % 60);
            }
        }

        return $libres;
    }

    public static function estaLibre(string $fecha, string $hora, int $duracion, ?int $ignorarCitaId = null): bool
    {
        return in_array(substr($hora, 0, 5), self::horasLibres($fecha, $duracion, $ignorarCitaId), true);
    }

    private static function minutos(string $hora): int
    {
        [$h, $m] = array_map('intval', explode(':', $hora));

        return $h * 60 + $m;
    }
}