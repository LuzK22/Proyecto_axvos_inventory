@extends('adminlte::page')

@section('title', 'Registrar Licencia de Software')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.software-licenses.index') }}">Licencias de Software</a></li>
        <li class="active">Registrar Licencia</li>
    </ul>
    <a href="{{ route('tech.software-licenses.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
    @include('partials._alerts')

    <form method="POST" action="{{ route('tech.software-licenses.store') }}" id="form-create-license">
        @csrf

        <div class="row">
            {{-- Columna Principal --}}
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header py-2" style="border-left: 4px solid #1d4ed8;">
                        <h6 class="mb-0 font-weight-bold">
                            <i class="fas fa-key mr-1 text-primary"></i> Información de la Licencia
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">Nombre del Software <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Ej: Microsoft Office 365 Enterprise" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold">Fabricante</label>
                                <input type="text" name="manufacturer" value="{{ old('manufacturer') }}" class="form-control" placeholder="Ej: Microsoft">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Clave de Producto / Clave de Licencia</label>
                            <textarea name="license_key" class="form-control" rows="3" placeholder="Ingresa la clave de producto (se guardará cifrada en la base de datos de manera segura)...">{{ old('license_key') }}</textarea>
                            <small class="form-text text-muted">
                                <i class="fas fa-shield-alt text-success mr-1"></i> Esta información se almacena con cifrado AES-256 según cumplimiento de la Ley 1581 de Protección de Datos.
                            </small>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="font-weight-bold">Cantidad de Asientos (Seats) <span class="text-danger">*</span></label>
                                <input type="number" name="seats" value="{{ old('seats', 1) }}" class="form-control" min="1" required>
                                <small class="form-text text-muted">Número de dispositivos/personas permitidas.</small>
                            </div>
                            <div class="col-md-8 form-group">
                                <label class="font-weight-bold">Sucursal Asignada <span class="text-danger">*</span></label>
                                <select name="branch_id" class="form-control" required>
                                    <option value="">Seleccionar sucursal...</option>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}" {{ (old('branch_id') ?? auth()->user()->branch_id) == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card: Observaciones --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-header py-2" style="border-left: 4px solid #6b7280;">
                        <h6 class="mb-0 font-weight-bold text-muted">
                            <i class="fas fa-align-left mr-1"></i> Observaciones adicionales
                        </h6>
                    </div>
                    <div class="card-body">
                        <textarea name="observations" class="form-control" rows="3" placeholder="Información adicional sobre la compra, renovación, links, etc.">{{ old('observations') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Columna Lateral (Datos Financieros y Fechas) --}}
            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header py-2" style="border-left: 4px solid #10b981;">
                        <h6 class="mb-0 font-weight-bold">
                            <i class="fas fa-dollar-sign mr-1 text-success"></i> Finanzas y Fechas
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label class="font-weight-bold">Valor de Compra (COP)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">$</span>
                                </div>
                                <input type="number" name="purchase_value" value="{{ old('purchase_value') }}" class="form-control" min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Fecha de Compra</label>
                            <input type="date" name="purchase_date" value="{{ old('purchase_date') }}" class="form-control">
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Fecha de Vencimiento / Renovación</label>
                            <input type="date" name="expiration_date" value="{{ old('expiration_date') }}" class="form-control">
                            <small class="form-text text-muted">El sistema alertará 30 días antes de esta fecha.</small>
                        </div>
                    </div>
                </div>

                {{-- Botones de Acción --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-body py-3">
                        <button type="submit" class="btn-corp btn-corp-primary mb-2" style="width:100%;justify-content:center;">
                            <i class="fas fa-save mr-1"></i> Guardar Licencia
                        </button>
                        <a href="{{ route('tech.software-licenses.index') }}" class="btn-corp btn-corp-outline" style="width:100%;justify-content:center;">
                            Cancelar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop
