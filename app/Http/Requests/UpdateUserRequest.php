<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->filled('username') && $this->filled('email')) {
            $this->merge([
                'username' => strtolower(explode('@', (string) $this->input('email'))[0]),
            ]);
        }

        if ($this->filled('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        $rules = [
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'username'  => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($userId)],
            'role'      => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')],
        ];

        if ($this->filled('password')) {
            $rules['password'] = [
                'required',
                'confirmed',
                Password::min(10)->mixedCase()->numbers()->symbols(),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required'   => 'El nombre es obligatorio.',
            'email.unique'    => 'Este correo ya esta registrado.',
            'username.unique' => 'Este nombre de usuario ya esta en uso.',
            'role.exists'     => 'El rol seleccionado no existe o no es valido.',
            'password.confirmed' => 'La confirmacion de contrasena no coincide.',
        ];
    }
}
