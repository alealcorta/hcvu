<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Auditoría: cada vez que un veterinario abre una ficha o descarga el PDF o un adjunto (regla 13).
 * Cuando el tutor mira su propia mascota no se registra.
 */
class AccesoHistoria extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    public const ACCION_VER_FICHA = 'ver_ficha';
    public const ACCION_DESCARGAR_PDF = 'descargar_pdf';
    public const ACCION_DESCARGAR_ADJUNTO = 'descargar_adjunto';

    protected $table = 'accesos_historia';

    protected $fillable = ['mascota_id', 'veterinario_id', 'clinica_id', 'accion', 'adjunto_id', 'ip'];

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class);
    }

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class);
    }

    public function clinica(): BelongsTo
    {
        return $this->belongsTo(Clinica::class);
    }

    public function adjunto(): BelongsTo
    {
        return $this->belongsTo(Adjunto::class);
    }
}
