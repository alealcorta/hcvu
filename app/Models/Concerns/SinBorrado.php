<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Datos maestros: no se borran, se dan de baja (regla 2 de integridad).
 * La base lo impone con triggers; esto da el error en PHP antes de llegar a la base.
 */
trait SinBorrado
{
    public static function bootSinBorrado(): void
    {
        static::deleting(function ($modelo) {
            throw new LogicException(class_basename($modelo).' no se borra: se usa baja lógica.');
        });
    }
}
