<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroPeso extends Model
{
    protected $fillable = [
        'animal_id',
        'peso_kg',
        'confianza_porcentaje',
        'metodo_estimacion',
        'peso_corregido_kg',
        'fecha',
    ];

    protected $casts = [
        'peso_kg' => 'float',
        'confianza_porcentaje' => 'float',
        'peso_corregido_kg' => 'float',
        'fecha' => 'datetime',
    ];

    // ── Relaciones ────────────────────────────────────────────────────────

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }
}
