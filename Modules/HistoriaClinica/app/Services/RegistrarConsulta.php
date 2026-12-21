<?php

namespace Modules\HistoriaClinica\Services;

use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\Veterinario;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Alta de una consulta en una sola transacción: si la base rechaza cualquier parte
 * (la consulta o un registro asociado), no queda nada guardado.
 *
 * $registrosAsociados recibe la consulta recién creada y corre dentro de la misma transacción:
 * ahí los módulos 7 a 9 cargan los tratamientos, alertas, vacunaciones o adjuntos de esa atención.
 */
class RegistrarConsulta
{
    /**
     * @param  array<string, mixed>  $datos  campos de la consulta ya validados (sin mascota ni veterinario)
     * @param  (Closure(Consulta): void)|null  $registrosAsociados
     */
    public function __invoke(Veterinario $veterinario, Mascota $mascota, array $datos, ?Closure $registrosAsociados = null): Consulta
    {
        return DB::transaction(function () use ($veterinario, $mascota, $datos, $registrosAsociados) {
            $consulta = Consulta::create([
                ...$datos,
                'mascota_id' => $mascota->id,
                'veterinario_id' => $veterinario->id,
            ]);

            if ($registrosAsociados !== null) {
                $registrosAsociados($consulta);
            }

            return $consulta;
        });
    }
}
