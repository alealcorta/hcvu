<?php

namespace Modules\Accesos\Events;

use App\Models\Adjunto;
use App\Models\Mascota;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Alguien accedió a la historia clínica de una mascota (regla 13 de la entrega).
 * Se dispara DESPUÉS de autorizar, así un acceso rechazado no queda registrado:
 *
 *     Gate::authorize('view', $mascota);
 *     AccesoAHistoria::dispatch($request->user(), $mascota, AccesoHistoria::ACCION_VER_FICHA);
 *
 * Lo guarda el listener RegistrarAcceso. Las pantallas del portal del tutor no lo disparan.
 */
class AccesoAHistoria
{
    use Dispatchable;

    /** @param  string  $accion  una de las constantes AccesoHistoria::ACCION_* */
    public function __construct(
        public readonly User $user,
        public readonly Mascota $mascota,
        public readonly string $accion,
        public readonly ?Adjunto $adjunto = null,
    ) {}
}
