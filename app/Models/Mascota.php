<?php

namespace App\Models;

use App\Models\Concerns\ConVersion;
use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paciente. La especie sale de la raza (regla 7). El código es aleatorio y único (regla 8):
 * si no se manda, se genera al crear. Al crearla, la base abre su primera titularidad.
 * El cambio de tutor se registra en titularidades, no editando tutor_id.
 * Fallecida = tiene fecha_fallecimiento (regla 9). Dada de baja = baja_motivo (error de carga o duplicada).
 */
class Mascota extends Model
{
    use ConVersion, SinBorrado;

    public const SEXOS = ['M' => 'Macho', 'H' => 'Hembra'];

    public const MOTIVOS_BAJA = ['error_carga', 'duplicada'];

    private const CARACTERES_CODIGO = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    protected $table = 'mascotas';

    protected $fillable = [
        'codigo', 'microchip', 'tutor_id', 'nombre', 'raza_id', 'sexo', 'fecha_nacimiento',
        'castrado', 'senas_particulares', 'fecha_fallecimiento', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'fecha_fallecimiento' => 'date',
            'castrado' => 'boolean',
            'baja_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Mascota $mascota) {
            $mascota->codigo ??= static::generarCodigo();
        });
    }

    /** Código aleatorio con formato HCVU-XXXXXX (6 letras mayúsculas o números) que no esté en uso. */
    public static function generarCodigo(): string
    {
        do {
            $codigo = 'HCVU-';
            for ($i = 0; $i < 6; $i++) {
                $codigo .= self::CARACTERES_CODIGO[random_int(0, strlen(self::CARACTERES_CODIGO) - 1)];
            }
        } while (static::where('codigo', $codigo)->exists());

        return $codigo;
    }

    public function estaFallecida(): bool
    {
        return $this->fecha_fallecimiento !== null;
    }

    public function estaDadaDeBaja(): bool
    {
        return $this->baja_motivo !== null;
    }

    /** Mascotas que no fueron dadas de baja (por error de carga o duplicadas). */
    public function scopeVigentes(Builder $query): void
    {
        $query->whereNull('baja_motivo');
    }

    /** Vigentes y vivas. */
    public function scopeActivas(Builder $query): void
    {
        $query->whereNull('baja_motivo')->whereNull('fecha_fallecimiento');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    public function raza(): BelongsTo
    {
        return $this->belongsTo(Raza::class);
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bajaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'baja_por');
    }

    /** Si se dio de baja por duplicada, la mascota con la que se fusionó. */
    public function fusionadaEn(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'fusionada_en_id');
    }

    public function titularidades(): HasMany
    {
        return $this->hasMany(Titularidad::class);
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class);
    }

    public function accesos(): HasMany
    {
        return $this->hasMany(AccesoHistoria::class);
    }
}
