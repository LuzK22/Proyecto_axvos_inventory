@extends('adminlte::page')

@section('title', 'Licencias de Software')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.assets.hub') }}">Activos TI</a></li>
        <li class="active">Licencias de Software</li>
    </ul>
    <div class="d-flex" style="gap:6px;">
        <a href="{{ route('tech.assets.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
        @can('tech.assets.create')
        <a href="{{ route('tech.software-licenses.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-plus"></i> Registrar Licencia
        </a>
        @endcan
    </div>
</div>
@stop

@section('content')
    @include('partials._alerts')

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('tech.software-licenses.index') }}">
                <div class="row">
                    <div class="col-md-5">
                        <div class="input-group">
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nombre o fabricante...">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    @if(auth()->user()->hasAnyRole(['Admin', 'Gestor_General', 'Auditor']))
                    <div class="col-md-4">
                        <select name="branch_id" class="form-control" onchange="this.form.submit()">
                            <option value="">Todas las sucursales</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="col-md-3 text-right">
                        @if(request('q') || request('branch_id'))
                            <a href="{{ route('tech.software-licenses.index') }}" class="btn btn-secondary">
                                <i class="fas fa-undo mr-1"></i> Limpiar filtros
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th class="pl-4">Software</th>
                            <th>Fabricante</th>
                            <th>Sucursal</th>
                            <th class="text-center">Asientos Asignados</th>
                            <th>Fecha Compra</th>
                            <th>Vencimiento</th>
                            <th class="text-right pr-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($licenses as $license)
                            @php
                                $occupied = $license->license_seats_count;
                                $percentage = $license->seats > 0 ? min(100, round(($occupied / $license->seats) * 100)) : 0;
                                
                                $badgeClass = 'bg-success';
                                if ($percentage >= 90) {
                                    $badgeClass = 'bg-danger';
                                } elseif ($percentage >= 70) {
                                    $badgeClass = 'bg-warning text-dark';
                                }
                                
                                $daysToExpire = null;
                                $expireBadgeClass = 'badge badge-secondary';
                                $expireText = 'Sin vencimiento';
                                
                                if ($license->expiration_date) {
                                    $daysToExpire = now()->startOfDay()->diffInDays($license->expiration_date, false);
                                    if ($daysToExpire < 0) {
                                        $expireBadgeClass = 'badge badge-danger';
                                        $expireText = 'Vencido';
                                    } elseif ($daysToExpire <= 30) {
                                        $expireBadgeClass = 'badge badge-warning text-dark';
                                        $expireText = "Vence en {$daysToExpire} días";
                                    } else {
                                        $expireBadgeClass = 'badge badge-success';
                                        $expireText = 'Vigente';
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="pl-4 font-weight-bold">
                                    <a href="{{ route('tech.software-licenses.show', $license->id) }}" class="text-primary text-decoration-none">
                                        <i class="fas fa-key text-muted mr-1"></i> {{ $license->name }}
                                    </a>
                                    @if($license->licenseSeats->isNotEmpty())
                                        <div class="mt-1 font-weight-normal small text-muted d-flex flex-wrap" style="gap: 4px;">
                                            @foreach($license->licenseSeats->take(3) as $seat)
                                                @if($seat->collaborator)
                                                    <span class="badge badge-light border text-xs" title="Colaborador: {{ $seat->collaborator->full_name }}">
                                                        <i class="fas fa-user text-muted mr-1"></i>{{ Str::limit($seat->collaborator->full_name, 18) }}
                                                    </span>
                                                @elseif($seat->asset)
                                                    <span class="badge badge-light border text-xs" title="Equipo: {{ $seat->asset->internal_code }}">
                                                        <i class="fas fa-laptop text-muted mr-1"></i>{{ $seat->asset->internal_code }}
                                                    </span>
                                                @endif
                                            @endforeach
                                            @if($license->licenseSeats->count() > 3)
                                                <span class="badge badge-light border text-xs font-weight-bold">
                                                    +{{ $license->licenseSeats->count() - 3 }} más
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $license->manufacturer ?? 'N/A' }}</td>
                                <td>
                                    <span class="badge badge-outline-secondary border px-2 py-1">
                                        <i class="fas fa-map-marker-alt text-muted mr-1"></i> {{ $license->branch->name }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center flex-column">
                                        <span class="font-weight-bold">{{ $occupied }} / {{ $license->seats }}</span>
                                        <div class="progress w-75 mt-1" style="height: 6px; border-radius: 3px;">
                                            <div class="progress-bar {{ $badgeClass }}" role="progressbar" style="width: {{ $percentage }}%;" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $license->purchase_date ? $license->purchase_date->format('d/m/Y') : 'N/A' }}</td>
                                <td>
                                    @if($license->expiration_date)
                                        <span class="{{ $expireBadgeClass }}" title="{{ $license->expiration_date->format('d/m/Y') }}">
                                            {{ $license->expiration_date->format('d/m/Y') }} ({{ $expireText }})
                                        </span>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td class="text-right pr-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('tech.software-licenses.show', $license->id) }}" class="btn btn-outline-info" title="Ver detalles e asignar asientos">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @can('tech.assets.edit')
                                            <a href="{{ route('tech.software-licenses.edit', $license->id) }}" class="btn btn-outline-primary" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('tech.software-licenses.destroy', $license->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de eliminar esta licencia de software? Esta acción revocará todos los asientos asignados.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger" title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-key fa-3x mb-3 text-muted"></i>
                                    <p class="mb-0">No se encontraron licencias de software registradas.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($licenses->hasPages())
                <div class="card-footer bg-white border-top py-3">
                    <div class="d-flex justify-content-center">
                        {{ $licenses->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@stop
