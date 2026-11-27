<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Appointment extends Model
{
    protected $table = 'citas';
    public $timestamps = false;

    protected $fillable = ['fecha', 'hora', 'usuarioId', 'total', 'duracion', 'estado'];

    protected $casts = [
        'total' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'usuarioId');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'citasServicios', 'citaId', 'servicioId');
    }

    /** Fecha y hora de inicio como un único objeto Carbon. */
    public function inicio(): Carbon
    {
        return Carbon::parse($this->fecha . ' ' . $this->hora);
    }

    /** Solo se modifican o cancelan citas activas que todavía no han empezado. */
    public function puedeModificarse(): bool
    {
        return in_array($this->estado, ['pendiente', 'confirmada'], true) && $this->inicio()->isFuture();
    }
}