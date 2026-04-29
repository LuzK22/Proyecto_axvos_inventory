@extends('adminlte::page')

@section('title', 'Editar Proveedor')

@section('content_header')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.hub') }}">Administración</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.providers.index') }}">Proveedores</a></li>
            <li class="breadcrumb-item active">Editar Proveedor</li>
        </ol>
    </nav>
@stop

@section('content')
@include('partials._alerts')

<form method="POST" action="{{ route('admin.providers.update', $provider) }}">
@csrf
@method('PUT')
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header py-2" style="border-left:4px solid #14b8a6;">
                    <h6 class="mb-0 font-weight-bold">
                        <i class="fas fa-edit mr-1" style="color:#14b8a6;"></i> Datos del Proveedor
                    </h6>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="font-weight-bold">Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name', $provider->name) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">NIT</label>
                                <input type="text" name="nit" class="form-control @error('nit') is-invalid @enderror"
                                       value="{{ old('nit', $provider->nit) }}">
                                @error('nit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Nombre de contacto</label>
                                <input type="text" name="contact_name" class="form-control @error('contact_name') is-invalid @enderror"
                                       value="{{ old('contact_name', $provider->contact_name) }}">
                                @error('contact_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Tipo <span class="text-danger">*</span></label>
                                <select name="type" class="form-control @error('type') is-invalid @enderror" required>
                                    <option value="">Seleccionar...</option>
                                    <option value="productos" {{ old('type', $provider->type) === 'productos' ? 'selected' : '' }}>Productos</option>
                                    <option value="servicios" {{ old('type', $provider->type) === 'servicios' ? 'selected' : '' }}>Servicios</option>
                                    <option value="mixto" {{ old('type', $provider->type) === 'mixto' ? 'selected' : '' }}>Mixto</option>
                                </select>
                                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Email</label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $provider->email) }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Teléfono</label>
                                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                                       value="{{ old('phone', $provider->phone) }}">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Dirección</label>
                        <textarea name="address" class="form-control @error('address') is-invalid @enderror"
                                  rows="3">{{ old('address', $provider->address) }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save mr-1"></i> Guardar Cambios
                    </button>
                    <a href="{{ route('admin.providers.index') }}" class="btn btn-outline-secondary btn-block mt-2">
                        <i class="fas fa-list mr-1"></i> Volver al Listado
                    </a>
                </div>
            </div>

            <div class="card shadow-sm border-left-info">
                <div class="card-body py-2 px-3">
                    <small class="text-muted">
                        <i class="fas fa-info-circle mr-1 text-info"></i>
                        Estado actual:
                        <strong>{{ $provider->is_active ? 'Activo' : 'Inactivo' }}</strong>
                    </small>
                </div>
            </div>
        </div>
    </div>
</form>
@stop