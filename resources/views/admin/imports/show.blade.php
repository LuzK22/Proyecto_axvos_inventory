@extends('adminlte::page')

@section('title', 'Previsualización de importación')

@section('content_header')
    <div class="d-flex align-items-center">
        <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-secondary mr-3">
            <i class="fas fa-arrow-left mr-1"></i> Importaciones
        </a>
        <h1 class="m-0 font-weight-bold" style="color:#0d1b2a;">
            <i class="fas fa-search mr-2" style="color:#2563eb;"></i> Previsualización
        </h1>
    </div>
@stop

@section('content')
@include('partials._alerts')

<div class="row">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Entidad</div>
                <div class="h5 mb-0">{{ $job->metadata['entity_label'] ?? $job->entity_type }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Filas válidas</div>
                <div class="h5 mb-0 text-success">{{ $job->valid_rows }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Filas con error</div>
                <div class="h5 mb-0 text-danger">{{ $job->invalid_rows }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Estado</div>
                <div class="h5 mb-0">{{ $job->status }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div class="font-weight-bold">{{ $job->original_filename }}</div>
            <small class="text-muted">Subido por {{ $job->user?->name ?? 'Sistema' }} el {{ $job->created_at?->format('d/m/Y H:i') }}</small>
        </div>
        <form method="POST" action="{{ route('admin.imports.confirm', $job) }}">
            @csrf
            <button type="submit" class="btn btn-success" @disabled($job->valid_rows === 0)>
                <i class="fas fa-play mr-1"></i> Confirmar importación
            </button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table class="table table-sm table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Fila</th>
                    <th>Estado</th>
                    <th>Datos</th>
                    <th>Errores</th>
                </tr>
            </thead>
            <tbody>
                @foreach($job->rows->sortBy('row_number') as $row)
                    <tr class="{{ $row->status === 'invalid' ? 'table-danger' : '' }}">
                        <td>{{ $row->row_number }}</td>
                        <td>
                            <span class="badge badge-{{ $row->status === 'valid' ? 'success' : ($row->status === 'processed' ? 'primary' : 'danger') }}">
                                {{ $row->status }}
                            </span>
                        </td>
                        <td>
                            <pre class="mb-0 small" style="white-space:pre-wrap;">{{ json_encode($row->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </td>
                        <td>
                            @if($row->errors)
                                <ul class="mb-0 text-danger small">
                                    @foreach($row->errors as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-muted small">Sin errores</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@stop
