<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Guarda la firma base del usuario para autocompletar actas.
     */
    public function updateSignature(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'signature_type' => ['required', 'in:drawn,image'],
            'signature_data' => [
                'required',
                'string',
                'max:500000',
                'regex:/^data:image\/(png|jpeg);base64,[A-Za-z0-9+\/]+=*$/',
            ],
        ]);

        // Verificar MIME real del payload decodificado (no solo el prefijo del data-URI)
        $raw     = explode(',', $data['signature_data'], 2)[1] ?? '';
        $decoded = base64_decode($raw, strict: true);

        if ($decoded === false) {
            return back()->withErrors(['signature_data' => 'La firma contiene datos base64 inválidos.']);
        }

        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->buffer($decoded);

        if (! in_array($mimeReal, ['image/png', 'image/jpeg'], true)) {
            return back()->withErrors(['signature_data' => 'El archivo de firma debe ser PNG o JPEG.']);
        }

        // Tamaño razonable: 300 KB de imagen decodificada
        if (strlen($decoded) > 307200) {
            return back()->withErrors(['signature_data' => 'La firma supera el tamaño máximo permitido (300 KB).']);
        }

        $request->user()->update([
            'default_signature_type' => $data['signature_type'],
            'default_signature_data' => $data['signature_data'],
        ]);

        return Redirect::route('profile.edit')->with('status', 'signature-updated');
    }

    /**
     * Exporta los datos personales del usuario (Portabilidad de datos - Ley 1581/RGPD).
     */
    public function exportData(Request $request)
    {
        $user = $request->user();
        
        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'branch' => $user->branch?->name,
            'created_at' => $user->created_at->toIso8601String(),
            'roles' => $user->roles->pluck('name'),
            'consents' => \App\Models\DataConsent::where('user_id', $user->id)->get(['type', 'policy_version', 'accepted_at', 'ip']),
        ];

        return response()->json($data)->setEncodingOptions(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
