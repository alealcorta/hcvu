<?php

namespace Modules\Auth\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Http\Responses\FailedPasswordResetLinkRequestResponse;

/**
 * Respuesta cuando Fortify no envía el enlace para restablecer la contraseña.
 *
 * Si el email no tiene cuenta, se responde lo mismo que cuando el enlace se envía,
 * para no revelar qué emails están registrados. Los demás casos (por ejemplo,
 * demasiados pedidos seguidos) se muestran como error, igual que en Fortify.
 */
class EnlaceRecuperacionNoEnviadoResponse extends FailedPasswordResetLinkRequestResponse
{
    public function toResponse($request)
    {
        if ($this->status !== Password::INVALID_USER) {
            return parent::toResponse($request);
        }

        $mensaje = trans(Password::RESET_LINK_SENT);

        return $request->wantsJson()
            ? response()->json(['message' => $mensaje])
            : back()->with('status', $mensaje);
    }
}
