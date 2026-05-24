@extends('adminlte::page')

@section('title', 'Crear Tipo ' . ($category === 'TI' ? 'TI' : 'de Activo General'))

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        @if($category === 'TI')
            <li><a href="{{ route('tech.assets.hub') }}">Activos TI</a></li>
            <li><a href="{{ route('tech.types.index') }}">Tipos TI</a></li>
        @else
            <li><a href="{{ route('assets.hub') }}">Otros Activos</a></li>
            <li><a href="{{ route('asset-types.index', 'OTRO') }}">Tipos</a></li>
        @endif
        <li class="active">Crear Tipo</li>
    </ul>
</div>
@stop

@section('content')

<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">

        <div class="corp-card">
            <div class="corp-card-header">
                <span class="corp-card-title">
                    <i class="fas fa-plus-square"></i> Nuevo Tipo de Activo
                </span>
                <span class="bs bs-gray">{{ $category }}</span>
            </div>
            <div style="padding:1.25rem;">

                @if($errors->any())
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 pl-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('asset-types.store') }}">
                    @csrf
                    <input type="hidden" name="category" value="{{ $category }}">

                    <div class="form-group">
                        <label class="font-weight-bold">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               placeholder="{{ $category === 'TI' ? 'Ej: Portátil, Monitor, Teclado...' : 'Ej: Silla Ergonómica, Escritorio, Nevera...' }}"
                               value="{{ old('name') }}" required autofocus>
                        <small class="text-muted">El código interno (3 letras) se genera automáticamente.</small>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Subcategoría</label>
                        <input type="text" name="subcategory" class="form-control"
                               placeholder="{{ $category === 'TI' ? 'Ej: Portátiles y Móviles, Periféricos, Pantallas...' : 'Ej: Mobiliario, Enseres, Redes, Electrodomésticos...' }}"
                               value="{{ old('subcategory') }}"
                               list="subcategoryList">
                        <datalist id="subcategoryList">
                            @if($category === 'TI')
                                <option value="Portátiles">
                                <option value="Móviles">
                                <option value="Periféricos">
                                <option value="Pantallas">
                                <option value="Impresión">
                                <option value="Almacenamiento">
                                <option value="Red y Conectividad">
                                <option value="Energía">
                            @else
                                <option value="Mobiliario">
                                <option value="Enseres">
                                <option value="Electrodomésticos">
                                <option value="Redes y Conectividad">
                                <option value="Seguridad">
                                <option value="Transporte">
                                <option value="Herramientas">
                            @endif
                        </datalist>
                        <small class="text-muted">
                            Agrupa tipos similares.
                            @if($category === 'TI')
                                Ej: Portátil → "Portátiles". Celular, Tablet → "Móviles".
                            @else
                                Ej: Silla y Escritorio → subcategoría "Mobiliario".
                            @endif
                        </small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        @if($category === 'TI')
                            <a href="{{ route('tech.types.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                                <i class="fas fa-arrow-left"></i> Volver al listado
                            </a>
                        @else
                            <a href="{{ route('asset-types.index', 'OTRO') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                                <i class="fas fa-arrow-left"></i> Volver al listado
                            </a>
                        @endif
                        <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
                            <i class="fas fa-save"></i> Guardar Tipo
                        </button>
                    </div>
                </form>

            </div>
        </div>

    </div>
</div>

@stop
