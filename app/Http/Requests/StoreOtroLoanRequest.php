<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOtroLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'asset_id'              => 'required|exists:assets,id',
            'destination_type'      => 'required|in:collaborator,branch',
            'collaborator_id'       => 'required_if:destination_type,collaborator|nullable|exists:collaborators,id',
            'destination_branch_id' => 'required_if:destination_type,branch|nullable|exists:branches,id',
            'start_date'            => 'required|date',
            'end_date'              => 'required|date|after_or_equal:start_date',
            'notes'                 => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'collaborator_id.required_if'       => 'Selecciona el colaborador destinatario.',
            'destination_branch_id.required_if' => 'Selecciona la sucursal destino.',
            'end_date.after_or_equal'           => 'La fecha de devolución debe ser igual o posterior a la fecha de inicio.',
        ];
    }
}
