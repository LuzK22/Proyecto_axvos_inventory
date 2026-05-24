@extends('adminlte::page')
@section('title', 'Áreas / Espacios')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li class="active">Áreas / Espacios</li>
    </ul>
    <a href="{{ route('areas.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
        <i class="fas fa-plus"></i> Nueva Área
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')

<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-map-marker-alt"></i> Áreas / Espacios Físicos
        </span>
        <span class="bs bs-gray">{{ $areas->total() }}</span>
    </div>

    @if($areas->isEmpty())
        <div class="corp-empty">
            <i class="fas fa-map-marker-alt"></i>
            <h6>Sin áreas registradas</h6>
            <p>Crea las áreas o espacios físicos de tu organización.</p>
            <a href="{{ route('areas.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
                <i class="fas fa-plus"></i> Crear primera área
            </a>
        </div>
    @else
    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Sucursal</th>
                    <th>Descripción</th>
                    <th class="text-center">Estado</th>
                    <th class="text-right" style="width:70px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($areas as $area)
                <tr>
                    <td>
                        <span style="font-weight:600;font-size:.85rem;">
                            <i class="fas fa-map-marker-alt mr-1" style="color:#7c3aed;font-size:.75rem;"></i>
                            {{ $area->name }}
                        </span>
                    </td>
                    <td>{{ $area->branch?->name ?? '—' }}</td>
                    <td style="color:var(--corp-muted);font-size:.8rem;">{{ $area->description ?: '—' }}</td>
                    <td class="text-center">
                        <span class="bs {{ $area->active ? 'bs-success' : 'bs-gray' }}">
                            {{ $area->active ? 'Activa' : 'Inactiva' }}
                        </span>
                    </td>
                    <td class="text-right">
                        <a href="{{ route('areas.edit', $area) }}" class="btn-corp-icon" title="Editar">
                            <i class="fas fa-pen"></i>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($areas->hasPages())
    <div class="corp-card-footer">
        {{ $areas->links() }}
    </div>
    @endif
</div>
@stop
