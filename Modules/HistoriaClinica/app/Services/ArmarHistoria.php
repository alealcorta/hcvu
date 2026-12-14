<?php

namespace Modules\HistoriaClinica\Services;

use App\Models\Adjunto;
use App\Models\Alerta;
use App\Models\Consulta;
use App\Models\Mascota;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Vacunacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Arma la historia clínica de una mascota tal como la muestra HistoriaCronologica.vue:
 * una entrada por consulta, de la más reciente a la más vieja, con los textos ya formateados.
 *
 * Una consulta corregida y sus correcciones son un solo registro (punto 2.2): la entrada muestra
 * la última versión y guarda las anteriores en "versiones_anteriores". Los tratamientos, alertas,
 * vacunaciones y adjuntos de todas las versiones van en la entrada. Si la última versión está anulada,
 * la entrada sale con "anulada" (la vista decide si la muestra).
 *
 * Si se pasa el usuario, cada entrada trae en "acciones" las URL de corregir y anular que puede usar
 * (null si no puede); sin usuario (por ejemplo, en el portal del tutor) no hay acciones.
 */
class ArmarHistoria
{
    private const ALERTAS = ['alergia' => 'Alergia', 'patologia_cronica' => 'Patología crónica'];

    /** @return list<array<string, mixed>> */
    public function __invoke(Mascota $mascota, ?User $usuario = null): array
    {
        $consultas = $mascota->consultas()
            ->with([
                'veterinario', 'clinica', 'anulacion.veterinario',
                'tratamientos.suspension', 'alertas.resolucion',
                'vacunaciones.vacuna', 'vacunaciones.anulacion', 'vacunaciones.correccion',
                'adjuntos.anulacion',
            ])
            ->get()
            ->keyBy('id');

        $siguiente = $consultas->whereNotNull('consulta_corregida_id')->keyBy('consulta_corregida_id');

        return $consultas
            ->whereNull('consulta_corregida_id')
            ->map(fn (Consulta $original) => $this->entrada($mascota, $this->cadena($original, $siguiente), $usuario))
            ->sortByDesc('fecha_iso')
            ->values()
            ->all();
    }

    /** Encabezado de la mascota para las pantallas de la historia (historia y alta de consulta). */
    public function resumen(Mascota $mascota): array
    {
        $mascota->loadMissing('raza.especie', 'tutor');

        return [
            'id' => $mascota->id,
            'codigo' => $mascota->codigo,
            'nombre' => $mascota->nombre,
            'especie' => $mascota->raza->especie->nombre,
            'raza' => $mascota->raza->nombre,
            'tutor' => $mascota->tutor?->nombre_completo,
            'fallecida' => $mascota->estaFallecida(),
            'dada_de_baja' => $mascota->estaDadaDeBaja(),
        ];
    }

    /** La consulta original y sus correcciones, en orden. */
    private function cadena(Consulta $original, Collection $siguiente): Collection
    {
        $cadena = collect([$original]);
        while ($correccion = $siguiente->get($cadena->last()->id)) {
            $cadena->push($correccion);
        }

        return $cadena;
    }

    private function entrada(Mascota $mascota, Collection $cadena, ?User $usuario): array
    {
        /** @var Consulta $vigente */
        $vigente = $cadena->last();
        $anulacion = $vigente->anulacion;

        // Para la policy, sin volver a consultar la base: es la última versión de su cadena
        $vigente->setRelation('mascota', $mascota)->setRelation('correccion', null);

        return [
            ...$this->datosDe($vigente),
            'acciones' => [
                'corregir' => $usuario?->can('corregir', $vigente)
                    ? route('historiaclinica.consultas.corregir', [$mascota, $vigente]) : null,
                'anular' => $usuario?->can('anular', $vigente)
                    ? route('historiaclinica.consultas.anular', [$mascota, $vigente]) : null,
            ],
            'corregida' => $cadena->count() > 1,
            'versiones_anteriores' => $cadena->slice(0, -1)->reverse()->map(fn (Consulta $c) => $this->datosDe($c))->values()->all(),
            'anulada' => $anulacion === null ? null : [
                'motivo' => $anulacion->motivo,
                'fecha' => $this->fechaHora($anulacion->created_at),
                'por' => $anulacion->veterinario->nombre_completo,
            ],
            'tratamientos' => $cadena->flatMap->tratamientos->map(fn (Tratamiento $t) => [
                'id' => $t->id,
                'medicamento' => $t->medicamento,
                'detalle' => collect([$t->dosis, $t->frecuencia, $t->via])->filter()->implode(' · '),
                'periodo' => 'Desde '.$t->fecha_inicio->format('d/m/Y').($t->fecha_fin ? ' hasta '.$t->fecha_fin->format('d/m/Y') : ''),
                'suspendido' => $t->suspension?->motivo,
            ])->values()->all(),
            'alertas' => $cadena->flatMap->alertas->map(fn (Alerta $a) => [
                'id' => $a->id,
                'tipo' => self::ALERTAS[$a->tipo] ?? $a->tipo,
                'descripcion' => $a->descripcion,
                'resuelta' => $a->resolucion?->motivo,
            ])->values()->all(),
            'vacunaciones' => $cadena->flatMap->vacunaciones->map(fn (Vacunacion $v) => [
                'id' => $v->id,
                'vacuna' => $v->vacuna->nombre,
                'fecha_aplicacion' => $v->fecha_aplicacion->format('d/m/Y'),
                'transcripta' => $v->origen === 'transcripta',
                'lote' => $v->lote,
                'proxima_dosis' => $v->fecha_proxima_dosis?->format('d/m/Y'),
                'estado' => match (true) {
                    $v->anulacion !== null => 'anulada',
                    $v->correccion !== null => 'corregida',
                    default => 'vigente',
                },
            ])->values()->all(),
            'adjuntos' => $cadena->flatMap->adjuntos->map(fn (Adjunto $a) => [
                'id' => $a->id,
                'nombre' => $a->nombre_original,
                'descripcion' => $a->descripcion,
                'anulado' => $a->anulacion !== null,
            ])->values()->all(),
        ];
    }

    /** Los campos propios de una versión de la consulta. */
    private function datosDe(Consulta $c): array
    {
        return [
            'id' => $c->id,
            // En UTC, para que el orden por texto sea el orden real
            'fecha_iso' => $c->fecha_atencion->copy()->utc()->toIso8601ZuluString(),
            'fecha' => $this->fechaHora($c->fecha_atencion),
            'cargada' => $this->fechaHora($c->created_at),
            'veterinario' => $c->veterinario->nombre_completo,
            'lugar' => $c->clinica?->nombre ?? 'Atención particular',
            'motivo' => $c->motivo,
            'anamnesis' => $c->anamnesis,
            'signos' => $this->signos($c),
            'examen_fisico' => $c->examen_fisico,
            'diagnostico' => $c->diagnostico,
            'indicaciones' => $c->indicaciones,
        ];
    }

    /** @return list<array{etiqueta: string, valor: string}> solo los que se midieron */
    private function signos(Consulta $c): array
    {
        $numero = fn ($v, int $decimales) => number_format((float) $v, $decimales, ',', '.');

        return array_values(array_filter([
            $c->peso_kg !== null ? ['etiqueta' => 'Peso', 'valor' => $numero($c->peso_kg, 2).' kg'] : null,
            $c->temperatura_c !== null ? ['etiqueta' => 'Temperatura', 'valor' => $numero($c->temperatura_c, 1).' °C'] : null,
            $c->frecuencia_cardiaca !== null ? ['etiqueta' => 'FC', 'valor' => $c->frecuencia_cardiaca.' lpm'] : null,
            $c->frecuencia_respiratoria !== null ? ['etiqueta' => 'FR', 'valor' => $c->frecuencia_respiratoria.' rpm'] : null,
        ]));
    }

    private function fechaHora(Carbon $fecha): string
    {
        return $fecha->copy()->setTimezone(config('app.timezone'))->format('d/m/Y H:i');
    }
}
