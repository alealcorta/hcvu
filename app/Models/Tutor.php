<?php

namespace App\Models;

use App\Models\Concerns\ConVersion;
use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Datos personales del tutor. user_id queda en NULL si lo cargó un veterinario y el tutor
 * todavía no tiene cuenta; se completa al vincularla (ver vinculaciones_tutor).
 * vinculado_at y version los mantiene la base.
 */
class Tutor extends Model
{
    use ConVersion, SinBorrado;

    public const TIPOS_DOCUMENTO = ['DNI', 'PASAPORTE', 'OTRO'];

    protected $table = 'tutores';

    protected $fillable = [
        'user_id', 'nombre', 'apellido', 'tipo_documento', 'numero_documento',
        'telefono', 'email', 'domicilio', 'localidad', 'provincia_id', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'vinculado_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim($this->nombre.' '.$this->apellido));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function provincia(): BelongsTo
    {
        return $this->belongsTo(Provincia::class);
    }

    /** Mascotas de las que es tutor actualmente. */
    public function mascotas(): HasMany
    {
        return $this->hasMany(Mascota::class);
    }

    /** Historial de titularidades (incluye las cerradas). */
    public function titularidades(): HasMany
    {
        return $this->hasMany(Titularidad::class);
    }

    public function vinculaciones(): HasMany
    {
        return $this->hasMany(VinculacionTutor::class);
    }
}
