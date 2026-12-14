<?php

namespace App\Models;

use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * El estado de la matrícula sale de su última validación (validaciones_veterinario).
 * Solo un veterinario habilitado (activo, con cuenta activa y matrícula validada) puede operar:
 * la base lo controla en cada registro clínico.
 */
class Veterinario extends Model
{
    use SinBorrado;

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_VALIDADO = 'validado';
    public const ESTADO_SUSPENDIDO = 'suspendido';
    public const ESTADO_REVOCADO = 'revocado';

    protected $table = 'veterinarios';

    protected $fillable = ['user_id', 'nombre', 'apellido', 'matricula', 'provincia_matricula_id', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim($this->nombre.' '.$this->apellido));
    }

    /** pendiente, validado, suspendido o revocado (función veterinario_estado de la base). */
    public function estadoMatricula(): string
    {
        return DB::selectOne('select veterinario_estado(?) as estado', [$this->id])->estado;
    }

    /** Puede operar (función veterinario_habilitado de la base). */
    public function estaHabilitado(): bool
    {
        return (bool) DB::selectOne('select veterinario_habilitado(?) as habilitado', [$this->id])->habilitado;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function provinciaMatricula(): BelongsTo
    {
        return $this->belongsTo(Provincia::class, 'provincia_matricula_id');
    }

    public function validaciones(): HasMany
    {
        return $this->hasMany(ValidacionVeterinario::class);
    }

    /** Todas las clínicas donde atendió o atiende (con desde y hasta). */
    public function clinicas(): BelongsToMany
    {
        return $this->belongsToMany(Clinica::class, 'clinica_veterinario')
            ->using(ClinicaVeterinario::class)
            ->withPivot('id', 'desde', 'hasta');
    }

    /** Clínicas donde atiende hoy (asociación sin fecha de cierre). */
    public function clinicasVigentes(): BelongsToMany
    {
        return $this->clinicas()->wherePivotNull('hasta');
    }

    /** Clínicas activas donde atiende hoy: las que puede elegir como lugar de atención (o particular). */
    public function lugaresDeAtencion(): BelongsToMany
    {
        return $this->clinicasVigentes()->where('clinicas.activa', true)->orderBy('clinicas.nombre');
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class);
    }
}
