<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validacion para crear asignacion TI.
 *
 * Reglas clave:
 *  - destination_type: collaborator|jefe|area|pool
 *  - collaborator_id: obligatorio si destino es persona (collaborator|jefe), y el
 *    colaborador referenciado debe estar activo y no borrado (soft-delete).
 *  - area_id: obligatorio si destino es area|pool.
 *  - asset_ids: array de ids que existen en assets.
 *
 * El re-check de disponibilidad (con lockForUpdate) ocurre en el controller dentro
 * de la transaccion — no se valida aqui para no abrir ventana de carrera.
 */
class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check() && Auth::user()->can('tech.assets.assign');
    }

    public function rules(): array
    {
        return [
            'destination_type' => 'required|in:collaborator,jefe,area,pool',
            'collaborator_id'  => [
                'required_if:destination_type,collaborator,jefe',
                'nullable',
                Rule::exists('collaborators', 'id')
                    ->where('active', true)
                    ->whereNull('deleted_at'),
            ],
            'area_id'         => 'required_if:destination_type,area,pool|nullable|exists:areas,id',
            'asset_ids'       => 'required|array|min:1',
            'asset_ids.*'     => 'integer|exists:assets,id',
            'assignment_date' => 'required|date',
            'notes'           => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'collaborator_id.required_if' => 'Selecciona un colaborador o jefe responsable.',
            'area_id.required_if'         => 'Selecciona el area donde quedara el activo.',
            'asset_ids.required'          => 'Selecciona al menos un activo.',
        ];
    }

    public function isPersonalDestination(): bool
    {
        return in_array($this->input('destination_type'), ['collaborator', 'jefe'], true);
    }
}
