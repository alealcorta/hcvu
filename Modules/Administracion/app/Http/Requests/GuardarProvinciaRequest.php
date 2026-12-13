<?php

namespace Modules\Administracion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validación del alta y la edición de una provincia (el permiso lo controla la ruta). */
class GuardarProvinciaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'max:60',
                // Al editar, el nombre propio no cuenta como repetido
                Rule::unique('provincias', 'nombre')->ignore($this->route('provincia')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresá el nombre de la provincia.',
            'nombre.max' => 'El nombre puede tener hasta 60 caracteres.',
            'nombre.unique' => 'Ya existe una provincia con ese nombre.',
        ];
    }
}
