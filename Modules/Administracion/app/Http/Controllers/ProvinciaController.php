<?php

namespace Modules\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Provincia;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Administracion\Http\Requests\GuardarProvinciaRequest;

/**
 * ABM de provincias. Es el ejemplo a copiar para los demás catálogos y pantallas de alta/edición:
 * la página se arma una vez con Blade y después el componente Vue (AbmProvincias.vue)
 * da de alta, edita y borra contra estas rutas, que responden JSON.
 */
class ProvinciaController extends Controller
{
    public function index(): View
    {
        return view('administracion::provincias.index', [
            'provincias' => Provincia::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function store(GuardarProvinciaRequest $request): JsonResponse
    {
        $provincia = Provincia::create($request->validated());

        return response()->json($provincia->only('id', 'nombre'), 201);
    }

    public function update(GuardarProvinciaRequest $request, Provincia $provincia): JsonResponse
    {
        $provincia->update($request->validated());

        return response()->json($provincia->only('id', 'nombre'));
    }

    public function destroy(Provincia $provincia): JsonResponse
    {
        try {
            // En una transacción propia: si la base rechaza el borrado, se revierte solo esto
            // y la conexión sigue usable.
            DB::transaction(fn () => $provincia->delete());
        } catch (QueryException $e) {
            // 23503: la base no deja borrarla porque la usa un tutor, un veterinario o una clínica.
            if ($e->getCode() === '23503') {
                return response()->json([
                    'message' => "No se puede borrar {$provincia->nombre}: hay tutores, veterinarios o clínicas que la usan.",
                ], 422);
            }

            throw $e;
        }

        return response()->json(status: 204);
    }
}
