<?php

namespace App\Models;

use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Verificación para vincular una cuenta a un tutor que ya había cargado un veterinario.
 * Se guarda solo el hash del token. La base solo permite marcarla como usada una vez y antes de que venza.
 */
class VinculacionTutor extends Model
{
    use SinBorrado;

    public const UPDATED_AT = null;

    public const CANALES = ['email', 'codigo_presencial'];

    protected $table = 'vinculaciones_tutor';

    protected $fillable = ['tutor_id', 'user_id', 'canal', 'token_hash', 'generado_por', 'expira_at', 'usado_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expira_at' => 'datetime',
            'usado_at' => 'datetime',
        ];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function generadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generado_por');
    }
}
