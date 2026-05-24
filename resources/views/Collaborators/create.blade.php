@extends('adminlte::page')

@section('title', 'Nuevo Colaborador')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('collaborators.index') }}">Colaboradores</a></li>
        <li class="active">Nuevo Colaborador</li>
    </ul>
</div>
@stop

@section('content')

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    </div>
@endif

<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-user-plus"></i> Nuevo Colaborador
        </span>
    </div>
    <div style="padding:1.25rem;">
        <form method="POST" action="{{ route('collaborators.store') }}">
        @csrf

        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label>Nombre completo <span class="text-danger">*</span></label>
                    <input name="full_name" class="form-control" value="{{ old('full_name') }}" required>
                    @error('full_name')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Cédula / Documento <span class="text-danger">*</span></label>
                    <input name="document" class="form-control" value="{{ old('document') }}" required>
                    @error('document')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Correo electrónico</label>
                    <input name="email" type="email" class="form-control" value="{{ old('email') }}">
                    @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Teléfono</label>
                    <input name="phone" type="tel" class="form-control" value="{{ old('phone') }}" placeholder="Ej: 3001234567">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Cargo</label>
                    <input name="position" class="form-control" value="{{ old('position') }}">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Área</label>
                    <input name="area" class="form-control" value="{{ old('area') }}">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Modalidad de Trabajo <span class="text-danger">*</span></label>
                    <select name="modalidad_trabajo" class="form-control" required>
                        <option value="presencial" {{ old('modalidad_trabajo','presencial') === 'presencial' ? 'selected' : '' }}>
                            🏢 Presencial
                        </option>
                        <option value="remoto" {{ old('modalidad_trabajo') === 'remoto' ? 'selected' : '' }}>
                            🏠 Remoto
                        </option>
                        <option value="hibrido" {{ old('modalidad_trabajo') === 'hibrido' ? 'selected' : '' }}>
                            🔄 Híbrido
                        </option>
                    </select>
                    @error('modalidad_trabajo')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Sucursal <span class="text-danger">*</span></label>
                    <select name="branch_id" class="form-control" required>
                        <option value="">Seleccione...</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}"
                                {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-2" style="gap:.5rem;">
            <a href="{{ route('collaborators.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-times"></i> Cancelar
            </a>
            <button type="submit" class="btn-corp btn-corp-success btn-corp-sm">
                <i class="fas fa-save"></i> Guardar Colaborador
            </button>
        </div>

        </form>
    </div>
</div>

@stop
