@extends('adminlte::page')

@section('title', 'Proveedores')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="{{ route('admin.hub') }}" class="btn btn-sm btn-secondary mr-3">
                <i class="fas fa-arrow-left mr-1"></i> Administración
            </a>
            <h1 class="m-0 font-weight-bold" style="color:#0d1b2a;">
                <i class="fas fa-truck-loading mr-2" style="color:#14b8a6;"></i> Proveedores
            </h1>
        </div>
        <a href="{{ route('admin.providers.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus mr-1"></i> Nuevo Proveedor
        </a>
    </div>
@stop

@section('content')
@include('partials._alerts')

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('admin.providers.index') }}" class="form-inline flex-wrap" style="gap:8px;">
            <div class="input-group input-group-sm mr-2">
                <div class="input-group-prepend">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                </div>
                <input type="text" name="q" class="form-control" placeholder="Nombre, NIT, contacto o email..."
                       value="{{ request('q') }}" style="min-width:240px;">
            </div>
            <button type="submit" class="btn btn-sm btn-primary mr-1">
                <i class="fas fa-filter mr-1"></i> Filtrar
            </button>
            @if(request('q'))
            <a href="{{ route('admin.providers.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-times mr-1"></i> Limpiar
            </a>
            @endif
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover table-sm mb-0">
            <thead class="thead-light">
                <tr>
                    <th class="pl-3" style="width:40px;">#</th>
                    <th>Proveedor</th>
                    <th>NIT</th>
                    <th>Contacto</th>
                    <th class="text-center">Activos</th>
                    <th>Tipo</th>
                    <th class="text-center">Estado</th>
                    <th style="width:150px;" class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($providers as $i => $provider)
                <tr>
                    <td class="pl-3 text-muted small">{{ $providers->firstItem() + $i }}</td>
                    <td>
                        <div class="font-weight-bold">{{ $provider->name }}</div>
                        <small class="text-muted">{{ $provider->email ?: 'Sin email registrado' }}</small>
                    </td>
                    <td>{{ $provider->nit ?: '—' }}</td>
                    <td>
                        <div>{{ $provider->contact_name ?: '—' }}</div>
                        <small class="text-muted">{{ $provider->phone ?: 'Sin teléfono' }}</small>
                    </td>
                    <td class="text-center">
                        <span class="badge badge-light border">{{ $provider->assets_count ?? 0 }}</span>
                    </td>
                    <td>
                        <span class="badge badge-pill badge-info">{{ ucfirst($provider->type) }}</span>
                    </td>
                    <td class="text-center">
                        @if($provider->is_active)
                            <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Activo</span>
                        @else
                            <span class="badge badge-secondary"><i class="fas fa-ban mr-1"></i>Inactivo</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <a href="{{ route('admin.providers.edit', $provider) }}" class="btn btn-xs btn-outline-primary mr-1" title="Editar">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.providers.toggle', $provider) }}" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-xs {{ $provider->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                    title="{{ $provider->is_active ? 'Desactivar' : 'Activar' }}">
                                <i class="fas {{ $provider->is_active ? 'fa-toggle-off' : 'fa-toggle-on' }}"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="fas fa-truck-loading fa-2x mb-2 d-block"></i>
                        No se encontraron proveedores.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($providers->hasPages())
    <div class="card-footer border-top-0 bg-transparent">
        <div class="d-flex justify-content-between align-items-center">
            <small class="text-muted">
                Mostrando {{ $providers->firstItem() }}–{{ $providers->lastItem() }} de {{ $providers->total() }} proveedores
            </small>
            {{ $providers->links() }}
        </div>
    </div>
    @endif
</div>
@stop
