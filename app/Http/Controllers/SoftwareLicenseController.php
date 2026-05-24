<?php

namespace App\Http\Controllers;

use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseSeat;
use App\Models\Branch;
use App\Models\Collaborator;
use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SoftwareLicenseController extends Controller
{
    private function validationRules(?SoftwareLicense $license = null): array
    {
        return [
            'name'             => 'required|string|max:255',
            'manufacturer'     => 'nullable|string|max:255',
            'license_key'      => 'nullable|string|max:2000',
            'seats'            => 'required|integer|min:1|max:10000',
            'purchase_date'    => 'nullable|date|before_or_equal:today',
            'expiration_date'  => 'nullable|date|after_or_equal:today',
            'purchase_value'   => 'nullable|numeric|min:0',
            'branch_id'        => 'required|exists:branches,id',
            'observations'     => 'nullable|string|max:2000',
        ];
    }

    public function index(Request $request)
    {
        $query = SoftwareLicense::with(['branch', 'licenseSeats.collaborator', 'licenseSeats.asset'])->withCount('licenseSeats');

        if ($q = $request->input('q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('manufacturer', 'like', "%{$q}%");
            });
        }

        if ($branchId = $request->input('branch_id')) {
            $query->where('branch_id', $branchId);
        }

        $licenses = $query->orderBy('name')->paginate(12)->withQueryString();
        $branches = Branch::where('active', true)->orderBy('name')->get();

        return view('tech.licenses.index', compact('licenses', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('active', true)->orderBy('name')->get();
        return view('tech.licenses.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->validationRules());

        SoftwareLicense::create($data);

        return redirect()
            ->route('tech.software-licenses.index')
            ->with('success', 'Licencia de software registrada correctamente.');
    }

    public function show(SoftwareLicense $softwareLicense)
    {
        $softwareLicense->load(['branch', 'creator', 'updater']);

        // Obtenemos los asientos ocupados
        $seats = SoftwareLicenseSeat::where('software_license_id', $softwareLicense->id)
            ->with(['collaborator', 'asset', 'assigner'])
            ->get();

        $occupiedSeatsCount = $seats->count();
        $freeSeatsCount = max(0, $softwareLicense->seats - $occupiedSeatsCount);

        // Colaboradores de la misma sucursal
        $collaborators = Collaborator::forUser(auth()->user())
            ->where('branch_id', $softwareLicense->branch_id)
            ->where('active', true)
            ->orderBy('full_name')
            ->get();

        // Equipos TI de la misma sucursal
        $assets = Asset::where('branch_id', $softwareLicense->branch_id)
            ->whereHas('type', fn($q) => $q->where('category', 'TI'))
            ->with('type')
            ->get();

        return view('tech.licenses.show', compact(
            'softwareLicense',
            'seats',
            'occupiedSeatsCount',
            'freeSeatsCount',
            'collaborators',
            'assets'
        ));
    }

    public function edit(SoftwareLicense $softwareLicense)
    {
        $branches = Branch::where('active', true)->orderBy('name')->get();
        return view('tech.licenses.edit', compact('softwareLicense', 'branches'));
    }

    public function update(Request $request, SoftwareLicense $softwareLicense)
    {
        $data = $request->validate($this->validationRules($softwareLicense));

        // Validación para evitar bajar los asientos por debajo del número asignado actual
        $occupiedCount = SoftwareLicenseSeat::where('software_license_id', $softwareLicense->id)->count();
        if ($request->seats < $occupiedCount) {
            return back()->withErrors([
                'seats' => "No se puede reducir la cantidad de asientos a {$request->seats} porque ya hay {$occupiedCount} asientos asignados actualmente."
            ])->withInput();
        }

        $softwareLicense->update($data);

        return redirect()
            ->route('tech.software-licenses.index')
            ->with('success', 'Licencia de software actualizada correctamente.');
    }

    public function destroy(SoftwareLicense $softwareLicense)
    {
        // Al eliminar de forma suave la licencia de software, cascadiamos de forma suave o eliminamos los asientos
        SoftwareLicenseSeat::where('software_license_id', $softwareLicense->id)->delete();
        $softwareLicense->delete();

        return redirect()
            ->route('tech.software-licenses.index')
            ->with('success', 'Licencia de software eliminada correctamente.');
    }

    public function assignSeat(Request $request, SoftwareLicense $softwareLicense)
    {
        $request->validate([
            'assign_to'       => 'required|in:collaborator,asset',
            'collaborator_id' => 'nullable|required_if:assign_to,collaborator|exists:collaborators,id',
            'asset_id'        => 'nullable|required_if:assign_to,asset|exists:assets,id',
        ], [
            'collaborator_id.required_if' => 'Debe seleccionar un colaborador.',
            'asset_id.required_if'        => 'Debe seleccionar un equipo físico TI.',
        ]);

        // Validar disponibilidad de asientos
        $occupiedCount = SoftwareLicenseSeat::where('software_license_id', $softwareLicense->id)->count();
        if ($occupiedCount >= $softwareLicense->seats) {
            return back()->withErrors(['error' => 'No hay asientos disponibles en esta licencia de software.']);
        }

        // Evitar duplicaciones
        if ($request->assign_to === 'collaborator') {
            $exists = SoftwareLicenseSeat::where('software_license_id', $softwareLicense->id)
                ->where('collaborator_id', $request->collaborator_id)
                ->exists();
            if ($exists) {
                return back()->withErrors(['error' => 'Este colaborador ya tiene asignado un asiento para esta licencia.']);
            }
        } else {
            $exists = SoftwareLicenseSeat::where('software_license_id', $softwareLicense->id)
                ->where('asset_id', $request->asset_id)
                ->exists();
            if ($exists) {
                return back()->withErrors(['error' => 'Este equipo físico TI ya tiene asignado un asiento para esta licencia.']);
            }
        }

        // Crear asignación de asiento
        SoftwareLicenseSeat::create([
            'software_license_id' => $softwareLicense->id,
            'collaborator_id'     => $request->assign_to === 'collaborator' ? $request->collaborator_id : null,
            'asset_id'            => $request->assign_to === 'asset' ? $request->asset_id : null,
            'assigned_at'         => now(),
            'assigned_by'         => auth()->id(),
        ]);

        return back()->with('success', 'Asiento de licencia asignado correctamente.');
    }

    public function revokeSeat(SoftwareLicenseSeat $seat)
    {
        $seat->delete();
        return back()->with('success', 'Asiento de licencia revocado correctamente.');
    }
}
