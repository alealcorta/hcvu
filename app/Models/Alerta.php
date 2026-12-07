<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Alergia o patología crónica. Solo inserción: se da por resuelta con una ResolucionAlerta.
 */
class Alerta extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    public const TIPOS = ['alergia', 'patologia_cronica'];

    protected $table = 'alertas';

    protected $fillable = ['consulta_id', 'cargado_por', 'tipo', 'descripcion'];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class, 'cargado_por');
    }

    public function resolucion(): HasOne
    {
        return $this->hasOne(ResolucionAlerta::class);
    }
}
