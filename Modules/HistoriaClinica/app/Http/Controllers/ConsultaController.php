<?php

namespace Modules\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AccesoHistoria;
use App\Models\Anulacion;
use App\Models\Consulta;
use App\Models\Mascota;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Accesos\Events\AccesoAHistoria;
use Modules\HistoriaClinica\Http\Requests\AnularConsultaRequest;
use Modules\HistoriaClinica\Http\Requests\CorregirConsultaRequest;
use Modules\HistoriaClinica\Http\Requests\RegistrarConsultaRequest;
use Modules\HistoriaClinica\Services\ArmarHistoria;
use Modules\HistoriaClinica\Services\RegistrarConsulta;

/**
 * Alta, corrección y anulación de consultas. create y corregir arman la página con Blade y el
 * componente AltaConsulta.vue guarda contra store o storeCorreccion; la anulación se hace desde
 * la historia (HistoriaCronologica.vue). Todas responden JSON.
 *
 * En el registro clínico no hay edición ni borrado: corregir es cargar una consulta nueva que apunta
 * a la anterior (consulta_corregida_id) y anular es cargar una anulación. Las dos quedan en la historia.
 */
class ConsultaController extends Controller
{
    public function create(Request $request, Mascota $mascota, ArmarHistoria $historia): View
    {
        Gate::authorize('create', [Consulta::class, $mascota]);

        return view('historiaclinica::consultas.create', [
            'mascota' => $historia->resumen($mascota),
            'clinicas' => $this->lugares($request),
            'consulta' => null,
        ]);
    }

    public function store(RegistrarConsultaRequest $request, Mascota $mascota, RegistrarConsulta $registrar): JsonResponse
    {
        return $this->guardar($mascota, 'Consulta registrada.',
            fn () => $registrar($request->user()->veterinario, $mascota, $request->validated()));
    }

    /** Formulario de corrección: el de alta con los datos de la versión que se corrige. */
    public function corregir(Request $request, Mascota $mascota, Consulta $consulta, ArmarHistoria $historia): View
    {
        Gate::authorize('corregir', $consulta);

        // La pantalla muestra los datos clínicos de la consulta: cuenta como acceso a la historia
        AccesoAHistoria::dispatch($request->user(), $mascota, AccesoHistoria::ACCION_VER_FICHA);

        return view('historiaclinica::consultas.create', [
            'mascota' => $historia->resumen($mascota),
            'clinicas' => $this->lugares($request),
            'consulta' => [
                'id' => $consulta->id,
                'fecha' => $consulta->fecha_atencion->copy()->setTimezone(config('app.timezone'))->format('d/m/Y H:i'),
                'datos' => [
                    'fecha_atencion' => $consulta->fecha_atencion->copy()->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i'),
                    'clinica_id' => $consulta->clinica_id,
                    ...$consulta->only('motivo', 'anamnesis', 'peso_kg', 'temperatura_c', 'frecuencia_cardiaca',
                        'frecuencia_respiratoria', 'examen_fisico', 'diagnostico', 'indicaciones'),
                ],
            ],
        ]);
    }

    public function storeCorreccion(CorregirConsultaRequest $request, Mascota $mascota, Consulta $consulta, RegistrarConsulta $registrar): JsonResponse
    {
        return $this->guardar($mascota, 'Corrección registrada. La versión anterior queda en la historia.',
            fn () => $registrar($request->user()->veterinario, $mascota, [
                ...$request->validated(),
                'consulta_corregida_id' => $consulta->id,
            ]));
    }

    public function anular(AnularConsultaRequest $request, Mascota $mascota, Consulta $consulta): JsonResponse
    {
        return $this->guardar($mascota, 'Consulta anulada.', fn () => DB::transaction(fn () => Anulacion::create([
            ...$request->validated(),
            'consulta_id' => $consulta->id,
            'veterinario_id' => $request->user()->veterinario->id,
        ])));
    }

    /**
     * Inserta el registro y responde JSON. Si la base lo rechaza, responde 422 con su mensaje.
     * El componente vuelve a la historia, donde se muestra el aviso.
     *
     * @param  Closure(): (Consulta|Anulacion)  $insertar  tiene que correr en su propia transacción
     */
    private function guardar(Mascota $mascota, string $aviso, Closure $insertar): JsonResponse
    {
        try {
            $registro = $insertar();
        } catch (QueryException $e) {
            return match ($e->getCode()) {
                // Un trigger o un CHECK rechazó la carga
                '23514' => response()->json(['message' => $this->mensajeDeLaBase($e)], 422),
                // UNIQUE de consulta_corregida_id o de anulaciones.consulta_id: otra carga se adelantó
                '23505' => response()->json(['message' => 'La consulta ya fue corregida o anulada. Recargá la historia.'], 422),
                default => throw $e,
            };
        }

        session()->flash('aviso', $aviso);

        return response()->json([
            'id' => $registro->id,
            'historia_url' => route('historiaclinica.historia', $mascota),
        ], 201);
    }

    /** Clínicas que el veterinario puede elegir como lugar de atención. */
    private function lugares(Request $request): Collection
    {
        return $request->user()->veterinario->lugaresDeAtencion()->get(['clinicas.id', 'clinicas.nombre'])
            ->map->only('id', 'nombre')->values();
    }

    /** El texto del RAISE EXCEPTION del trigger, sin el código ni el contexto de PostgreSQL. */
    private function mensajeDeLaBase(QueryException $e): string
    {
        if (preg_match('/ERROR:\s+(.+)/u', $e->errorInfo[2] ?? $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return 'La base de datos rechazó la carga.';
    }
}
