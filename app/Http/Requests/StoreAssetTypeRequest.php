<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssetTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'category'    => 'required|in:TI,OTRO',
            'subcategory' => 'nullable|string|max:100',
        ];
    }
}
