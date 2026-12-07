<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Archivo de una consulta: PDF, JPG o PNG de hasta 10 MB, con su hash SHA-256 (regla 11).
 */
class Adjunto extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    public const TIPOS_PERMITIDOS = ['application/pdf', 'image/jpeg', 'image/png'];

    public const TAMANO_MAXIMO_BYTES = 10 * 1024 * 1024;

    protected $table = 'adjuntos';

    protected $fillable = [
        'consulta_id', 'cargado_por', 'nombre_original', 'ruta', 'mime_type',
        'tamano_bytes', 'hash_sha256', 'descripcion',
    ];

    protected function casts(): array
    {
        return ['tamano_bytes' => 'integer'];
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function cargadoPor(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class, 'cargado_por');
    }

    public function anulacion(): HasOne
    {
        return $this->hasOne(Anulacion::class);
    }
}
