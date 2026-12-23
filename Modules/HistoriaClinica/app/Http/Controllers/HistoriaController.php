<?php

namespace Modules\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AccesoHistoria;
use App\Models\Consulta;
use App\Models\Mascota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Accesos\Events\AccesoAHistoria;
use Modules\HistoriaClinica\Services\ArmarHistoria;

/**
 * Vista cronológica de la historia clínica. Los datos se arman acá (ArmarHistoria) y el componente
 * HistoriaCronologica.vue solo los muestra, así el portal del tutor (módulo 10) puede reusarlo.
 *
 * Pendiente del módulo 5: registrar el acceso a la historia (accesos_historia).
 */
class HistoriaController extends Controller
{
    public function show(Request $request, Mascota $mascota, ArmarHistoria $historia): View
    {
        Gate::authorize('view', $mascota);

        // Después de autorizar: un acceso rechazado no se registra (módulo 5)
        AccesoAHistoria::dispatch($request->user(), $mascota, AccesoHistoria::ACCION_VER_FICHA);

        return view('historiaclinica::historia.show', [
            'mascota' => $historia->resumen($mascota),
            'entradas' => $historia($mascota, $request->user()),
            // Para elegir desde dónde se anula una consulta
            'lugares' => $request->user()->veterinario?->lugaresDeAtencion()->get(['clinicas.id', 'clinicas.nombre'])
                ->map->only('id', 'nombre')->values() ?? [],
            'urlNuevaConsulta' => $request->user()->can('create', [Consulta::class, $mascota])
                ? route('historiaclinica.consultas.create', $mascota)
                : null,
            'aviso' => session('aviso'),
        ]);
    }
}
