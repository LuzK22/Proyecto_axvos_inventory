<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollaboratorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'full_name'         => 'required|string|max:255',
            'document'          => 'required|string|unique:collaborators,document',
            'email'             => 'nullable|email|max:255',
            'phone'             => 'nullable|string|max:20',
            'position'          => 'nullable|string|max:150',
            'area'              => 'nullable|string|max:150',
            'modalidad_trabajo' => 'required|in:presencial,remoto,hibrido',
            'branch_id'         => 'required|exists:branches,id',
        ];
    }

    public function messages(): array
    {
        return [
            'document.unique'            => 'Ya existe un colaborador con este número de documento.',
            'modalidad_trabajo.required' => 'Selecciona la modalidad de trabajo.',
            'branch_id.required'         => 'Selecciona la sucursal.',
        ];
    }
}
