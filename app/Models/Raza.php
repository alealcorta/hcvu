<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cada especie tiene una raza "Mestizo / sin definir" (regla 7): la especie de la mascota sale de la raza.
 */
class Raza extends Model
{
    public const MESTIZO = 'Mestizo / sin definir';

    protected $table = 'razas';

    public $timestamps = false;

    protected $fillable = ['especie_id', 'nombre'];

    public function especie(): BelongsTo
    {
        return $this->belongsTo(Especie::class);
    }

    public function mascotas(): HasMany
    {
        return $this->hasMany(Mascota::class);
    }
}
