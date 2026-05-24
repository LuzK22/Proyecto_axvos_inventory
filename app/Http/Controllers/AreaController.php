<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use App\Models\Branch;
use Illuminate\Http\Request;

class AreaController extends Controller
{
    public function index()
    {
        $areas = Area::with('branch')->orderBy('name')->paginate(25);
        return view('areas.index', compact('areas'));
    }

    public function create()
    {
        $branches = Branch::orderByDesc('active')->orderBy('name')->get();
        return view('areas.create', compact('branches'));
    }

    public function store(StoreAreaRequest $request)
    {
        Area::create($request->only('name', 'description', 'branch_id') + ['active' => true]);

        // Si se abrió desde una ventana nueva (popup), cerrarla
        if ($request->has('_popup')) {
            return view('areas.close_popup');
        }

        return redirect()->route('areas.index')->with('success', 'Área creada correctamente.');
    }

    public function edit(Area $area)
    {
        $branches = Branch::orderByDesc('active')->orderBy('name')->get();
        return view('areas.edit', compact('area', 'branches'));
    }

    public function update(UpdateAreaRequest $request, Area $area)
    {
        $area->update($request->only('name', 'description', 'branch_id', 'active'));
        return redirect()->route('areas.index')->with('success', 'Área actualizada.');
    }
}
