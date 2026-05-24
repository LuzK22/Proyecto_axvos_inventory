@extends('adminlte::page')
@section('title', 'Registrar Devolución — Préstamo #' . $loan->id)

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.loans.index') }}">Préstamos TI</a></li>
        <li><a href="{{ route('tech.loans.show', $loan) }}">Préstamo #{{ $loan->id }}</a></li>
        <li class="active">Devolución</li>
    </ul>
    <a href="{{ route('tech.loans.show', $loan) }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm mb-3" style="border-top:4px solid #f59e0b;">
            <div class="card-body">
                <p class="mb-1 text-muted small text-uppercase font-weight-bold">Activo a devolver</p>
                <p class="font-weight-bold mb-1">
                    <code>{{ $loan->asset?->internal_code }}</code>
                    — {{ $loan->asset?->brand }} {{ $loan->asset?->model }}
                </p>
                <p class="mb-0">
                    <i class="fas fa-user mr-1 text-muted"></i>
                    {{ $loan->collaborator?->full_name }}
                    <span class="text-muted ml-2">· Vence: {{ $loan->end_date->format('d/m/Y') }}</span>
                    @if($loan->status==='vencido')<span class="badge badge-danger ml-1">Vencido</span>@endif
                </p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="{{ route('tech.loans.return.store', $loan) }}">
                @csrf
                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Observaciones de la devolución</label>
                        <textarea name="notes" rows="4" class="form-control"
                                  placeholder="Estado del activo al devolverse, daños, observaciones...">{{ old('notes', $loan->notes) }}</textarea>
                    </div>
                    <div class="alert alert-info py-2 mb-3">
                        <i class="fas fa-clock mr-1"></i>
                        Devolución registrada con fecha y hora:
                        <strong>{{ now()->format('d/m/Y H:i') }}</strong>
                    </div>
                    <div class="d-flex justify-content-end">
                        <a href="{{ route('tech.loans.show', $loan) }}" class="btn btn-secondary mr-2">Cancelar</a>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-undo mr-1"></i> Confirmar Devolución
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@stop
