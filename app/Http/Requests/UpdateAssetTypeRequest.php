<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssetTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'subcategory' => 'nullable|string|max:100',
            'active'      => 'nullable|boolean',
        ];
    }
}
