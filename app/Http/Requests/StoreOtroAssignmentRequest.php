<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion para crear una asignacion de Otros Activos.
 *
 * Diferencias respecto a TI:
 *   - El campo se llama 'assets' (no 'asset_ids') por compatibilidad con la
 *     vista actual.
 *   - Usa permiso 'assets.assign'.
 *
 * El resto del comportamiento es identico — verificacion de categoria OTRO
 * y disponibilidad ocurren dentro de AssignmentService::attachAssets().
 */
class StoreOtroAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assets.assign') ?? false;
    }

    public function rules(): array
    {
        return [
            'destination_type' => ['required', Rule::in(['collaborator', 'jefe', 'area', 'pool'])],

            'collaborator_id' => [
                'required_if:destination_type,collaborator',
                'required_if:destination_type,jefe',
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

            'assignment_date' => ['required', 'date'],
            'work_modality'   => ['nullable', 'string', 'max:50'],

            'assets'   => ['required', 'array', 'min:1'],
            'assets.*' => ['integer', 'distinct', 'exists:assets,id'],

            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'collaborator_id.required_if' => 'Selecciona un colaborador o jefe responsable.',
            'area_id.required_if'         => 'Selecciona el area donde quedara el activo.',
            'assets.required'             => 'Selecciona al menos un activo.',
            'assets.*.distinct'           => 'No puedes asignar el mismo activo dos veces.',
        ];
    }
}
