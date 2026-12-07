<?php

namespace App\Models\Concerns;

use App\Exceptions\ConflictoDeVersionException;

/**
 * Concurrencia optimista (regla 12): tutores y mascotas tienen la columna version,
 * que la base incrementa en cada UPDATE.
 *
 * Uso: $mascota->actualizarConVersion($request->validated(), $request->integer('version'));
 * Si otro usuario modificó el registro mientras se editaba, lanza ConflictoDeVersionException.
 */
trait ConVersion
{
    public function actualizarConVersion(array $datos, int $versionEsperada): static
    {
        $filas = static::query()
            ->whereKey($this->getKey())
            ->where('version', $versionEsperada)
            ->update($datos);

        if ($filas === 0) {
            throw new ConflictoDeVersionException($this);
        }

        return $this->refresh();
    }
}
