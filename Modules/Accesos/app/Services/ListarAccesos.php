<?php

namespace Modules\Accesos\Services;

use App\Models\AccesoHistoria;
use App\Models\Mascota;
use Illuminate\Support\Collection;

/**
 * Quién consultó la historia de una mascota, del más reciente al más viejo.
 * Lo muestra el portal del tutor (módulo 10) con el componente ListadoAccesos.vue:
 *
 *     <listado-accesos :accesos='@json($accesos)'></listado-accesos>
 *
 * No incluye la IP: es un dato de auditoría, no para el tutor.
 */
class ListarAccesos
{
    public const SIN_CLINICA = 'Sin clínica indicada';

    private const ACCIONES = [
        AccesoHistoria::ACCION_VER_FICHA => 'Consultó la historia',
        AccesoHistoria::ACCION_DESCARGAR_PDF => 'Descargó el PDF',
        AccesoHistoria::ACCION_DESCARGAR_ADJUNTO => 'Descargó un adjunto',
    ];

    /** @return Collection<int, array{id: int, fecha: string, veterinario: string, clinica: string, accion: string}> */
    public function __invoke(Mascota $mascota): Collection
    {
        return AccesoHistoria::query()
            ->where('mascota_id', $mascota->id)
            ->with(['veterinario', 'clinica', 'adjunto'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (AccesoHistoria $acceso) => [
                'id' => $acceso->id,
                'fecha' => $acceso->created_at->copy()->setTimezone(config('app.timezone'))->format('d/m/Y H:i'),
                'veterinario' => $acceso->veterinario->nombre_completo,
                'clinica' => $acceso->clinica?->nombre ?? self::SIN_CLINICA,
                'accion' => $this->accion($acceso),
            ]);
    }

    private function accion(AccesoHistoria $acceso): string
    {
        $texto = self::ACCIONES[$acceso->accion];

        return $acceso->adjunto !== null ? "{$texto}: {$acceso->adjunto->nombre_original}" : $texto;
    }
}
