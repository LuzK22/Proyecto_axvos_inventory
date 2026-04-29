@extends('adminlte::page')

@section('title', 'Nueva importación')

@section('content_header')
    <div class="d-flex align-items-center">
        <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-secondary mr-3">
            <i class="fas fa-arrow-left mr-1"></i> Importaciones
        </a>
        <h1 class="m-0 font-weight-bold" style="color:#0d1b2a;">
            <i class="fas fa-file-upload mr-2" style="color:#2563eb;"></i> Nueva importación
        </h1>
    </div>
@stop

@section('content')
@include('partials._alerts')

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="font-weight-bold mb-3">Paso 1 de 3: subir archivo</h5>
                <form method="POST" action="{{ route('admin.imports.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label class="font-weight-bold">Entidad a importar</label>
                        <select name="entity_type" class="form-control @error('entity_type') is-invalid @enderror" required>
                            <option value="">Selecciona una entidad</option>
                            @foreach($entities as $key => $label)
                                <option value="{{ $key }}" @selected(old('entity_type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('entity_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Archivo Excel (.xlsx)</label>
                        <input type="file" name="file" class="form-control-file @error('file') is-invalid @enderror" accept=".xlsx" required>
                        @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-arrow-right mr-1"></i> Cargar y previsualizar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="font-weight-bold">Plantillas descargables</h6>
                <div class="list-group list-group-flush">
                    @foreach($entities as $key => $label)
                        <a class="list-group-item list-group-item-action" href="{{ route('admin.imports.templates.download', $key) }}">
                            <i class="fas fa-download mr-2"></i> {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-left-info">
            <div class="card-body">
                <small class="text-muted">
                    <i class="fas fa-info-circle mr-1 text-info"></i>
                    Primero valida por filas. Luego revisa el resumen y confirma para encolar el proceso.
                </small>
            </div>
        </div>
    </div>
</div>
@stop
