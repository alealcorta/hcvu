<?php

namespace App\Models;

use App\Models\Concerns\SoloInsercion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Atención clínica. Solo inserción: para corregirla se carga una nueva con consulta_corregida_id
 * (solo el mismo veterinario); si se cargó por error, se anula (Anulacion).
 * clinica_id NULL = atención particular. Tratamientos, alertas, vacunas y adjuntos se agregan
 * dentro de las 24 h y solo por el veterinario de la consulta (lo controla la base).
 */
class Consulta extends Model
{
    use SoloInsercion;

    public const UPDATED_AT = null;

    protected $table = 'consultas';

    protected $fillable = [
        'mascota_id', 'veterinario_id', 'clinica_id', 'fecha_atencion', 'motivo', 'anamnesis',
        'peso_kg', 'temperatura_c', 'frecuencia_cardiaca', 'frecuencia_respiratoria',
        'examen_fisico', 'diagnostico', 'indicaciones', 'consulta_corregida_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_atencion' => 'datetime',
            'peso_kg' => 'decimal:2',
            'temperatura_c' => 'decimal:1',
            'frecuencia_cardiaca' => 'integer',
            'frecuencia_respiratoria' => 'integer',
        ];
    }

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

    /** La consulta que esta corrige. */
    public function consultaCorregida(): BelongsTo
    {
        return $this->belongsTo(Consulta::class, 'consulta_corregida_id');
    }

    /** La consulta que corrigió a esta (si fue corregida). */
    public function correccion(): HasOne
    {
        return $this->hasOne(Consulta::class, 'consulta_corregida_id');
    }

    public function tratamientos(): HasMany
    {
        return $this->hasMany(Tratamiento::class);
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
    }

    public function vacunaciones(): HasMany
    {
        return $this->hasMany(Vacunacion::class);
    }

    public function adjuntos(): HasMany
    {
        return $this->hasMany(Adjunto::class);
    }

    public function anulacion(): HasOne
    {
        return $this->hasOne(Anulacion::class);
    }
}
