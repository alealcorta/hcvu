<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Suspensión de un tratamiento (una sola por tratamiento). La puede cargar cualquier veterinario habilitado.
 */
class SuspensionTratamiento extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    protected $table = 'suspensiones_tratamiento';

    protected $fillable = ['tratamiento_id', 'veterinario_id', 'clinica_id', 'motivo'];

    public function tratamiento(): BelongsTo
    {
        return $this->belongsTo(Tratamiento::class);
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
