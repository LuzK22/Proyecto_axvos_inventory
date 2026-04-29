<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProviderController extends Controller
{
    private function rules(?Provider $provider = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'nit' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('providers', 'nit')->ignore($provider?->id),
            ],
            'contact_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:2000',
            'type' => ['required', Rule::in(['productos', 'servicios', 'mixto'])],
        ];
    }

    public function index(Request $request)
    {
        $providers = Provider::query()
            ->withCount('assets')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = $request->string('q')->trim()->value();

                $query->where(function ($subquery) use ($term) {
                    $subquery->where('name', 'like', "%{$term}%")
                        ->orWhere('nit', 'like', "%{$term}%")
                        ->orWhere('contact_name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.providers.index', compact('providers'));
    }

    public function create()
    {
        return view('admin.providers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = true;

        Provider::create($data);

        return redirect()
            ->route('admin.providers.index')
            ->with('success', 'Proveedor registrado correctamente.');
    }

    public function edit(Provider $provider)
    {
        return view('admin.providers.edit', compact('provider'));
    }

    public function update(Request $request, Provider $provider)
    {
        $provider->update($request->validate($this->rules($provider)));

        return redirect()
            ->route('admin.providers.index')
            ->with('success', 'Proveedor actualizado correctamente.');
    }

    public function toggle(Provider $provider)
    {
        $provider->update([
            'is_active' => ! $provider->is_active,
        ]);

        return redirect()
            ->route('admin.providers.index')
            ->with('success', $provider->is_active
                ? 'Proveedor activado correctamente.'
                : 'Proveedor desactivado correctamente.');
    }
}
