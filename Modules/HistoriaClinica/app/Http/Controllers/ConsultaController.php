<?php

namespace Modules\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Models\Mascota;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\HistoriaClinica\Http\Requests\RegistrarConsultaRequest;
use Modules\HistoriaClinica\Services\ArmarHistoria;
use Modules\HistoriaClinica\Services\RegistrarConsulta;

/**
 * Alta de consultas. create arma la página con Blade y el componente AltaConsulta.vue
 * guarda contra store, que responde JSON. En el registro clínico no hay edición ni borrado.
 */
class ConsultaController extends Controller
{
    public function create(Request $request, Mascota $mascota, ArmarHistoria $historia): View
    {
        Gate::authorize('create', [Consulta::class, $mascota]);

        return view('historiaclinica::consultas.create', [
            'mascota' => $historia->resumen($mascota),
            'clinicas' => $request->user()->veterinario->lugaresDeAtencion()->get(['clinicas.id', 'clinicas.nombre'])
                ->map->only('id', 'nombre')->values(),
        ]);
    }

    public function store(RegistrarConsultaRequest $request, Mascota $mascota, RegistrarConsulta $registrar): JsonResponse
    {
        try {
            $consulta = $registrar($request->user()->veterinario, $mascota, $request->validated());
        } catch (QueryException $e) {
            // 23514: un trigger o un CHECK de la base rechazó la carga (la transacción ya se revirtió).
            if ($e->getCode() === '23514') {
                return response()->json(['message' => $this->mensajeDeLaBase($e)], 422);
            }

            throw $e;
        }

        // El componente vuelve a la historia y ahí se muestra el aviso
        session()->flash('aviso', 'Consulta registrada.');

        return response()->json([
            'id' => $consulta->id,
            'fecha_atencion' => $consulta->fecha_atencion->toIso8601String(),
            'motivo' => $consulta->motivo,
            'historia_url' => route('historiaclinica.historia', $mascota),
        ], 201);
    }

    /** El texto del RAISE EXCEPTION del trigger, sin el código ni el contexto de PostgreSQL. */
    private function mensajeDeLaBase(QueryException $e): string
    {
        if (preg_match('/ERROR:\s+(.+)/u', $e->errorInfo[2] ?? $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return 'La base de datos rechazó la consulta.';
    }
}
