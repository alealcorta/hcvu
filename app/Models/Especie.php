<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Especie extends Model
{
    protected $table = 'especies';

    public $timestamps = false;

    protected $fillable = ['nombre'];

    public function razas(): HasMany
    {
        return $this->hasMany(Raza::class);
    }

    /** Vacunas que se pueden aplicar a esta especie (tabla vacuna_especie). */
    public function vacunas(): BelongsToMany
    {
        return $this->belongsToMany(Vacuna::class, 'vacuna_especie');
    }
}
