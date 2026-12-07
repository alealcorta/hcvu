<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Otro usuario modificó el registro mientras se estaba editando (concurrencia optimista).
 */
class ConflictoDeVersionException extends RuntimeException
{
    public function __construct(public readonly Model $modelo)
    {
        parent::__construct('Otro usuario modificó este registro mientras lo editabas. Recargá la página y volvé a intentar.');
    }

    public function render($request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 409);
        }

        return back()->withInput()->withErrors(['version' => $this->getMessage()]);
    }
}
