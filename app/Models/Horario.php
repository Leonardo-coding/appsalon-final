<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horario extends Model
{
    protected $table = 'horarios';
    public $timestamps = false;

    protected $fillable = ['dia_semana', 'abre', 'cierra', 'activo'];

    protected $casts = ['activo' => 'boolean'];
}