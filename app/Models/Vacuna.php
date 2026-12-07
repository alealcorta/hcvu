<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vacuna extends Model
{
    protected $table = 'vacunas';

    public $timestamps = false;

    protected $fillable = ['nombre'];

    /** Especies a las que aplica (tabla vacuna_especie). */
    public function especies(): BelongsToMany
    {
        return $this->belongsToMany(Especie::class, 'vacuna_especie');
    }

    public function vacunaciones(): HasMany
    {
        return $this->hasMany(Vacunacion::class);
    }
}
