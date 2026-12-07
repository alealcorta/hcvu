<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Medicación indicada en una consulta. Solo inserción: se da por terminado con una SuspensionTratamiento.
 */
class Tratamiento extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    protected $table = 'tratamientos';

    protected $fillable = ['consulta_id', 'cargado_por', 'medicamento', 'dosis', 'frecuencia', 'via', 'fecha_inicio', 'fecha_fin'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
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

    public function suspension(): HasOne
    {
        return $this->hasOne(SuspensionTratamiento::class);
    }
}
