<?php

namespace Modules\HistoriaClinica\Http\Requests;

/**
 * Corrección de una consulta: se valida igual que el alta (es una consulta nueva con todos sus datos),
 * pero la puede cargar solo quien cargó la consulta (ConsultaPolicy::corregir).
 */
class CorregirConsultaRequest extends RegistrarConsultaRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('corregir', $this->route('consulta'));
    }
}
