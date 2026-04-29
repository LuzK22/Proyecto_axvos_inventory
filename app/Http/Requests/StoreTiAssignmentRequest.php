<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion para crear una asignacion de activo TI.
 *
 * Reglas heredadas de AssignmentController::store() pre-Phase 3 (mismas
 * validaciones; cero cambios de comportamiento). El controller queda mas
 * delgado y la regla queda reusable + testable en aislamiento.
 */
class StoreTiAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('tech.assets.assign') ?? false;
    }

    public function rules(): array
    {
        return [
            'destination_type' => ['required', Rule::in(['collaborator', 'jefe', 'area', 'pool'])],

            'collaborator_id'  => [
                'required_if:destination_type,collaborator,jefe',
                'nullable',
                Rule::exists('collaborators', 'id')
                    ->where('active', true)
                    ->whereNull('deleted_at'),
            ],

            'area_id' => [
                'required_if:destination_type,area,pool',
                'nullable',
                'exists:areas,id',
            ],

            'asset_ids'   => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', 'distinct', 'exists:assets,id'],

            'assignment_date' => ['required', 'date'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'collaborator_id.required_if' => 'Selecciona un colaborador o jefe responsable.',
            'area_id.required_if'         => 'Selecciona el area donde quedara el activo.',
            'asset_ids.required'          => 'Selecciona al menos un activo.',
            'asset_ids.*.distinct'        => 'No puedes asignar el mismo activo dos veces.',
        ];
    }
}
