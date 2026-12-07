<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Registro clínico y auditoría: solo se insertan filas (regla 1 de integridad).
 * La base lo impone con triggers; esto da el error en PHP antes de llegar a la base.
 * Para corregir se carga un registro nuevo (corrección, anulación, suspensión o resolución).
 */
trait SoloInsercion
{
    public static function bootSoloInsercion(): void
    {
        static::updating(function ($modelo) {
            throw new LogicException(class_basename($modelo).' es de solo inserción: no se modifica.');
        });

        static::deleting(function ($modelo) {
            throw new LogicException(class_basename($modelo).' es de solo inserción: no se borra.');
        });
    }
}
