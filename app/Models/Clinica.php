<?php

namespace App\Models;

use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Clinica extends Model
{
    use SinBorrado;

    protected $table = 'clinicas';

    protected $fillable = ['nombre', 'direccion', 'localidad', 'provincia_id', 'telefono', 'activa'];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    public function provincia(): BelongsTo
    {
        return $this->belongsTo(Provincia::class);
    }

    /** Todos los veterinarios que atendieron o atienden (con desde y hasta). */
    public function veterinarios(): BelongsToMany
    {
        return $this->belongsToMany(Veterinario::class, 'clinica_veterinario')
            ->using(ClinicaVeterinario::class)
            ->withPivot('id', 'desde', 'hasta');
    }

    /** Veterinarios que atienden hoy. */
    public function veterinariosVigentes(): BelongsToMany
    {
        return $this->veterinarios()->wherePivotNull('hasta');
    }
}
