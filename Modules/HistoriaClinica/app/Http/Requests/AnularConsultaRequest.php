<?php

namespace Modules\HistoriaClinica\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Anulación de una consulta: motivo y lugar desde donde se anula (vacío = particular). */
class AnularConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('anular', $this->route('consulta'));
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:255'],
            'clinica_id' => ['nullable', 'integer', Rule::in($this->user()->veterinario?->lugaresDeAtencion()->pluck('clinicas.id')->all() ?? [])],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Contá por qué se anula la consulta.',
            'motivo.max' => 'El motivo puede tener hasta 255 caracteres.',
            'clinica_id.in' => 'Elegí una de las clínicas donde atendés, o atención particular.',
        ];
    }
}
