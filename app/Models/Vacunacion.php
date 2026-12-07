<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Vacuna aplicada (o transcripta de una libreta). Solo inserción: se corrige con una nueva
 * que apunta a esta (vacunacion_corregida_id). La vacuna tiene que aplicar a la especie (lo controla la base).
 */
class Vacunacion extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    public const ORIGENES = ['aplicada', 'transcripta'];

    protected $table = 'vacunaciones';

    protected $fillable = [
        'consulta_id', 'cargado_por', 'vacuna_id', 'fecha_aplicacion', 'origen',
        'lote', 'fecha_proxima_dosis', 'vacunacion_corregida_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_aplicacion' => 'date',
            'fecha_proxima_dosis' => 'date',
        ];
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class, 'cargado_por');
    }

    public function vacuna(): BelongsTo
    {
        return $this->belongsTo(Vacuna::class);
    }

    public function vacunacionCorregida(): BelongsTo
    {
        return $this->belongsTo(Vacunacion::class, 'vacunacion_corregida_id');
    }

    public function correccion(): HasOne
    {
        return $this->hasOne(Vacunacion::class, 'vacunacion_corregida_id');
    }

    public function anulacion(): HasOne
    {
        return $this->hasOne(Anulacion::class);
    }
}
