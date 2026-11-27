<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Horario;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Usuarios (el modelo aplica bcrypt a la contraseña) ----------
        User::create([
            'nombre' => 'Admin', 'apellido' => 'AppSalon', 'email' => 'admin@appsalon.com',
            'password' => 'Admin123', 'telefono' => '3000000001',
            'admin' => true, 'confirmado' => true, 'activo' => true,
        ]);

        $clientes = [
            ['Cliente', 'Prueba', 'cliente@appsalon.com', '3000000002'],
            ['Laura', 'Gómez', 'laura.gomez@example.com', '3101234567'],
            ['Carlos', 'Pérez', 'carlos.perez@example.com', '3157654321'],
            ['Marta', 'Rodríguez', 'marta.rodriguez@example.com', '3209876543'],
            ['Andrés', 'Torres', 'andres.torres@example.com', '3012345678'],
        ];
        foreach ($clientes as [$nombre, $apellido, $email, $telefono]) {
            User::create([
                'nombre' => $nombre, 'apellido' => $apellido, 'email' => $email,
                'password' => 'Cliente123', 'telefono' => $telefono,
                'admin' => false, 'confirmado' => true, 'activo' => true,
            ]);
        }

        // ---------- Servicios (duración en minutos) ----------
        $servicios = [
            ['Corte de cabello', 30.00, 45, 'Corte y peinado básico'],
            ['Tinte de cabello', 80.00, 120, 'Coloración completa con productos profesionales'],
            ['Manicure', 25.00, 40, 'Limpieza, limado y esmaltado de uñas de las manos'],
            ['Pedicure', 35.00, 50, 'Limpieza, limado y esmaltado de uñas de los pies'],
            ['Peinado', 40.00, 60, 'Peinado para eventos'],
            ['Tratamiento capilar', 55.00, 60, 'Hidratación profunda del cabello'],
            ['Cejas', 10.00, 20, 'Diseño y perfilado de cejas'],
            ['Maquillaje', 60.00, 60, 'Maquillaje profesional para eventos'],
        ];
        foreach ($servicios as [$nombre, $precio, $duracion, $descripcion]) {
            Service::create(compact('nombre', 'precio', 'duracion', 'descripcion') + ['activo' => true]);
        }

        // ---------- Horarios del salón (0 = domingo) ----------
        Horario::create(['dia_semana' => 0, 'abre' => '09:00', 'cierra' => '13:00', 'activo' => false]);
        foreach (range(1, 6) as $dia) {
            Horario::create(['dia_semana' => $dia, 'abre' => '09:00', 'cierra' => '18:00', 'activo' => true]);
        }

        // ---------- Citas de ejemplo (pasadas, de hoy y futuras) ----------
        $citas = [
            [-20, '10:00', 'laura.gomez@example.com', ['Corte de cabello', 'Manicure'], 'completada'],
            [-15, '15:00', 'carlos.perez@example.com', ['Corte de cabello'], 'completada'],
            [-12, '11:00', 'marta.rodriguez@example.com', ['Tinte de cabello', 'Peinado'], 'completada'],
            [-8, '09:30', 'andres.torres@example.com', ['Cejas'], 'completada'],
            [-5, '16:00', 'cliente@appsalon.com', ['Pedicure', 'Manicure'], 'cancelada'],
            [-4, '10:00', 'laura.gomez@example.com', ['Tratamiento capilar'], 'completada'],
            [0, '10:00', 'marta.rodriguez@example.com', ['Corte de cabello', 'Cejas'], 'confirmada'],
            [0, '15:00', 'carlos.perez@example.com', ['Manicure'], 'pendiente'],
            [1, '09:30', 'cliente@appsalon.com', ['Corte de cabello', 'Manicure'], 'pendiente'],
            [2, '14:00', 'laura.gomez@example.com', ['Maquillaje'], 'confirmada'],
            [5, '11:00', 'andres.torres@example.com', ['Peinado'], 'pendiente'],
        ];
        foreach ($citas as [$offset, $hora, $email, $nombres, $estado]) {
            $fecha = now()->addDays($offset);
            if ($fecha->isSunday()) {      // el salón cierra los domingos
                $fecha->addDay();
            }
            $this->crearCita(User::where('email', $email)->first(), $fecha->toDateString(), $hora, $nombres, $estado);
        }
    }

    /** Crea una cita calculando el total y la duración a partir de sus servicios. */
    private function crearCita(User $usuario, string $fecha, string $hora, array $nombres, string $estado): void
    {
        $servicios = Service::whereIn('nombre', $nombres)->get();

        $cita = Appointment::create([
            'fecha' => $fecha, 'hora' => $hora, 'usuarioId' => $usuario->id,
            'total' => $servicios->sum('precio'),
            'duracion' => $servicios->sum('duracion'),
            'estado' => $estado,
        ]);
        $cita->services()->attach($servicios->pluck('id'));
    }
}
