<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Resolución de una alerta (una sola por alerta). La puede cargar cualquier veterinario habilitado.
 */
class ResolucionAlerta extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    protected $table = 'resoluciones_alerta';

    protected $fillable = ['alerta_id', 'veterinario_id', 'clinica_id', 'motivo'];

    public function alerta(): BelongsTo
    {
        return $this->belongsTo(Alerta::class);
    }

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class);
    }

    public function clinica(): BelongsTo
    {
        return $this->belongsTo(Clinica::class);
    }
}
