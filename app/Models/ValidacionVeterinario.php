<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cambio de estado de una matrícula, hecho por un administrador. Solo inserción.
 * La base valida las transiciones (pendiente → validado → suspendido/revocado) y que
 * nadie cambie su propia matrícula. El motivo es obligatorio salvo al validar.
 */
class ValidacionVeterinario extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    public const ACCIONES = ['validar', 'suspender', 'revocar'];

    protected $table = 'validaciones_veterinario';

    protected $fillable = ['veterinario_id', 'accion', 'motivo', 'realizado_por'];

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class);
    }

    public function realizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'realizado_por');
    }
}
