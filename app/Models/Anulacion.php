<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Anulación de una consulta, una vacunación o un adjunto cargado por error (exactamente uno de los tres).
 * Solo la puede hacer quien cargó el registro (lo controla la base).
 */
class Anulacion extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    protected $table = 'anulaciones';

    protected $fillable = ['consulta_id', 'vacunacion_id', 'adjunto_id', 'veterinario_id', 'clinica_id', 'motivo'];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function vacunacion(): BelongsTo
    {
        return $this->belongsTo(Vacunacion::class);
    }

    public function adjunto(): BelongsTo
    {
        return $this->belongsTo(Adjunto::class);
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
