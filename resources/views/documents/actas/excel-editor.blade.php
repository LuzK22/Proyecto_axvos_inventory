@extends('adminlte::page')

@section('title', 'Editar Excel - ' . $acta->acta_number)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">
            <i class="fas fa-file-excel text-success mr-2"></i>
            Editor Excel en línea
            <small class="text-muted d-block" style="font-size:.78rem;">
                {{ $acta->acta_number }}
            </small>
        </h1>
        <div>
            <a href="{{ route('actas.show', $acta) }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Volver al acta
            </a>
        </div>
    </div>
@stop

@section('content')
@include('partials._alerts')

<div class="card shadow-sm mb-3">
    <div class="card-header py-2 d-flex align-items-center justify-content-between">
        <strong>Edición de celdas</strong>
        <span class="text-muted small">
            Rango cargado: {{ $maxRow }} filas × {{ $maxColIndex }} columnas
        </span>
    </div>
    <div class="card-body py-2">
        <small class="text-muted">
            Edita los valores necesarios y guarda. Luego genera el PDF final desde este mismo borrador.
        </small>
    </div>
</div>

<form method="POST" action="{{ route('actas.excel.draft.update', $acta) }}">
    @csrf

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div style="overflow:auto; max-height: 70vh;">
                <table class="table table-sm table-bordered mb-0 excel-grid">
                    <thead class="thead-light sticky-top">
                        <tr>
                            <th class="cell-index">#</th>
                            @foreach($columns as $col)
                                <th class="text-center">{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($grid as $row => $rowCells)
                            <tr>
                                <th class="cell-index">{{ $row }}</th>
                                @foreach($columns as $col)
                                    @php $coord = $col . $row; @endphp
                                    <td>
                                        <input type="text"
                                               name="cells[{{ $coord }}]"
                                               value="{{ $rowCells[$coord] ?? '' }}"
                                               class="form-control form-control-sm cell-input"
                                               spellcheck="false">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap">
            <button type="submit" class="btn btn-success btn-sm mr-2 mb-2">
                <i class="fas fa-save mr-1"></i> Guardar cambios
            </button>
            <a href="{{ route('actas.preview', $acta) }}" target="_blank" class="btn btn-outline-secondary btn-sm mb-2 ml-2">
                <i class="fas fa-eye mr-1"></i> Vista previa PDF
            </a>
        </div>
    </div>
</form>

<form method="POST" action="{{ route('actas.pdf.final.generate', $acta) }}" class="mt-2">
    @csrf
    <button class="btn btn-danger btn-sm">
        <i class="fas fa-file-pdf mr-1"></i> Generar PDF final
    </button>
</form>
@stop

@section('css')
<style>
.excel-grid th, .excel-grid td { white-space: nowrap; min-width: 130px; }
.excel-grid .cell-index { min-width: 50px; text-align: center; background: #f8fafc; position: sticky; left: 0; z-index: 3; }
.excel-grid .cell-input {
    border: 0;
    border-radius: 0;
    background: transparent;
    padding: .2rem .3rem;
    min-width: 120px;
}
.excel-grid .cell-input:focus {
    background: #eff6ff;
    box-shadow: inset 0 0 0 1px #60a5fa;
}
</style>
@stop
