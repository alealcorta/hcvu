<?php

namespace App\Models;

use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quién fue tutor de la mascota y desde/hasta cuándo. La de alta la crea la base al crear la mascota.
 * Para cambiar de tutor se inserta una nueva: la base cierra la vigente y actualiza mascotas.tutor_id.
 */
class Titularidad extends Model
{
    use SinBorrado;

    public const UPDATED_AT = null;

    public const MOTIVOS = ['alta', 'adopcion', 'venta', 'cesion', 'correccion', 'otro'];

    protected $table = 'titularidades';

    protected $fillable = ['mascota_id', 'tutor_id', 'desde', 'hasta', 'motivo', 'observaciones', 'registrado_por'];

    protected function casts(): array
    {
        return [
            'desde' => 'datetime',
            'hasta' => 'datetime',
        ];
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
