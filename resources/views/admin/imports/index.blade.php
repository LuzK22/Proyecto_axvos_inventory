@extends('adminlte::page')

@section('title', 'Importaciones')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <a href="{{ route('admin.hub') }}" class="btn btn-sm btn-secondary mr-3">
                <i class="fas fa-arrow-left mr-1"></i> Administración
            </a>
            <h1 class="m-0 font-weight-bold" style="color:#0d1b2a;">
                <i class="fas fa-file-import mr-2" style="color:#2563eb;"></i> Importaciones
            </h1>
        </div>
        <a href="{{ route('admin.imports.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-upload mr-1"></i> Nueva importación
        </a>
    </div>
@stop

@section('content')
@include('partials._alerts')

<div class="row">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Total</div>
                <div class="h3 mb-0">{{ $stats['total'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Pendientes</div>
                <div class="h3 mb-0">{{ $stats['pending'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Completadas</div>
                <div class="h3 mb-0">{{ $stats['completed'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Con errores</div>
                <div class="h3 mb-0">{{ $stats['failed'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover table-sm mb-0">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Entidad</th>
                    <th>Archivo</th>
                    <th>Estado</th>
                    <th class="text-center">Filas</th>
                    <th class="text-center">Válidas</th>
                    <th class="text-center">Con error</th>
                    <th>Usuario</th>
                    <th>Actualizado</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jobs as $job)
                    <tr>
                        <td class="text-muted">{{ $job->id }}</td>
                        <td>{{ $job->metadata['entity_label'] ?? $job->entity_type }}</td>
                        <td>{{ $job->original_filename }}</td>
                        <td>
                            <span class="badge badge-{{ in_array($job->status, ['completed', 'previewed']) ? 'success' : (in_array($job->status, ['failed', 'completed_with_errors']) ? 'danger' : 'warning') }}">
                                {{ $job->status }}
                            </span>
                        </td>
                        <td class="text-center">{{ $job->total_rows }}</td>
                        <td class="text-center">{{ $job->valid_rows }}</td>
                        <td class="text-center">{{ $job->invalid_rows }}</td>
                        <td>{{ $job->user?->name ?? 'Sistema' }}</td>
                        <td>{{ $job->updated_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-center">
                            <a href="{{ route('admin.imports.show', $job) }}" class="btn btn-xs btn-outline-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-5">
                            <i class="fas fa-file-import fa-2x mb-2 d-block"></i>
                            Aún no hay importaciones registradas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($jobs->hasPages())
        <div class="card-footer border-top-0 bg-transparent">
            {{ $jobs->links() }}
        </div>
    @endif
</div>
@stop
