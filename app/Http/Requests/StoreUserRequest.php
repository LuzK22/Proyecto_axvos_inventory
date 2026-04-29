<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Reglas para crear un usuario. La autorizacion se maneja en la ruta (middleware
 * can:users.manage), por eso authorize() devuelve true aqui.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Si el cliente omite username, usamos el prefijo del email.
     * Se hace aqui (no en el controller) para centralizar la normalizacion de input.
     */
    protected function prepareForValidation(): void
    {
        if (!$this->filled('username') && $this->filled('email')) {
            $this->merge([
                'username' => strtolower(explode('@', (string) $this->input('email'))[0]),
            ]);
        }

        // Normalizar email a minusculas (evita duplicados por case).
        if ($this->filled('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'username'  => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            // Rol debe existir Y estar en el guard 'web' (evita asignar roles de otro guard
            // que luego no se resuelven en middleware).
            'role'      => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')],
            'password'  => [
                'required',
                'confirmed',
                Password::min(10)->mixedCase()->numbers()->symbols(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'El nombre es obligatorio.',
            'email.unique'      => 'Este correo ya esta registrado.',
            'username.unique'   => 'Este nombre de usuario ya esta en uso.',
            'role.exists'       => 'El rol seleccionado no existe o no es valido.',
            'password.required' => 'La contrasena es obligatoria.',
            'password.confirmed' => 'La confirmacion de contrasena no coincide.',
        ];
    }
}
