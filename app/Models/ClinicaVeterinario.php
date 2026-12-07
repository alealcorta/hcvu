<?php

namespace App\Models;

use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Asociación veterinario – clínica con vigencia. No se borra: se cierra completando "hasta"
 * una sola vez (la base no permite otro cambio). Para asociar: $veterinario->clinicas()->attach($clinicaId).
 */
class ClinicaVeterinario extends Pivot
{
    use SinBorrado;

    public const UPDATED_AT = null;

    public $incrementing = true;

    protected $table = 'clinica_veterinario';

    protected $fillable = ['clinica_id', 'veterinario_id', 'desde', 'hasta'];

    protected function casts(): array
    {
        return [
            'desde' => 'datetime',
            'hasta' => 'datetime',
        ];
    }

    public function clinica(): BelongsTo
    {
        return $this->belongsTo(Clinica::class);
    }

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class);
    }

    /** Cierra la asociación (deja de atender en la clínica). */
    public function cerrar(): void
    {
        $this->update(['hasta' => now()]);
    }
}
