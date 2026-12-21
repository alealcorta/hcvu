<?php

namespace Modules\HistoriaClinica\Http\Requests;

use App\Models\Consulta;
use App\Models\Mascota;
use App\Policies\ConsultaPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del alta de consulta. Repite en PHP los CHECK de la tabla consultas
 * para mostrar el error bajo cada campo; la base los vuelve a controlar.
 */
class RegistrarConsultaRequest extends FormRequest
{
    /** Días que puede pasar entre la atención y la carga (CHECK de consultas.fecha_atencion). */
    public const DIAS_PARA_CARGAR = ConsultaPolicy::DIAS_PARA_CARGAR;

    public function authorize(): bool
    {
        return $this->user()->can('create', [Consulta::class, $this->route('mascota')]);
    }

    public function rules(): array
    {
        /** @var Mascota $mascota */
        $mascota = $this->route('mascota');

        $fecha = [
            'required', 'date', 'before_or_equal:now',
            'after_or_equal:'.now()->subDays(self::DIAS_PARA_CARGAR)->toDateTimeString(),
        ];
        if ($mascota->fecha_fallecimiento !== null) {
            $fecha[] = 'before_or_equal:'.$mascota->fecha_fallecimiento->copy()->endOfDay()->toDateTimeString();
        }

        return [
            'fecha_atencion' => $fecha,
            // Vacío = atención particular. Si no, una clínica donde el veterinario atiende hoy.
            'clinica_id' => ['nullable', 'integer', Rule::in($this->user()->veterinario?->lugaresDeAtencion()->pluck('clinicas.id')->all() ?? [])],
            'motivo' => ['required', 'string', 'max:255'],
            'anamnesis' => ['nullable', 'string', 'max:5000'],
            'peso_kg' => ['nullable', 'numeric', 'gt:0', 'max:9999.99'],
            'temperatura_c' => ['nullable', 'numeric', 'between:30,45'],
            'frecuencia_cardiaca' => ['nullable', 'integer', 'between:1,400'],
            'frecuencia_respiratoria' => ['nullable', 'integer', 'between:1,200'],
            'examen_fisico' => ['nullable', 'string', 'max:5000'],
            'diagnostico' => ['nullable', 'string', 'max:5000'],
            'indicaciones' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_atencion.required' => 'Ingresá la fecha y hora de la atención.',
            'fecha_atencion.before_or_equal' => 'La fecha de atención no puede ser futura ni posterior al fallecimiento.',
            'fecha_atencion.after_or_equal' => 'La consulta se puede cargar hasta '.self::DIAS_PARA_CARGAR.' días después de la atención.',
            'clinica_id.in' => 'Elegí una de las clínicas donde atendés, o atención particular.',
            'motivo.required' => 'Ingresá el motivo de la consulta.',
            'motivo.max' => 'El motivo puede tener hasta 255 caracteres.',
            'peso_kg.gt' => 'El peso tiene que ser mayor a 0.',
            'temperatura_c.between' => 'La temperatura tiene que estar entre 30 y 45 °C.',
            'frecuencia_cardiaca.between' => 'La frecuencia cardíaca tiene que estar entre 1 y 400.',
            'frecuencia_respiratoria.between' => 'La frecuencia respiratoria tiene que estar entre 1 y 200.',
        ];
    }

    public function attributes(): array
    {
        return [
            'peso_kg' => 'peso',
            'temperatura_c' => 'temperatura',
            'frecuencia_cardiaca' => 'frecuencia cardíaca',
            'frecuencia_respiratoria' => 'frecuencia respiratoria',
            'examen_fisico' => 'examen físico',
            'diagnostico' => 'diagnóstico',
        ];
    }
}
