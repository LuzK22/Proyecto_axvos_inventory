@extends('adminlte::page')

@section('title', 'Detalle de Licencia')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('tech.software-licenses.index') }}">Licencias de Software</a></li>
        <li class="active">{{ $softwareLicense->name }}</li>
    </ul>
    <a href="{{ route('tech.software-licenses.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
    @include('partials._alerts')

    <div class="row">
        {{-- Columna Izquierda: Detalles de Licencia --}}
        <div class="col-lg-7">
            <div class="card shadow-sm mb-4">
                <div class="card-header py-2" style="border-left: 4px solid #1d4ed8;">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 font-weight-bold">
                            <i class="fas fa-info-circle mr-1 text-primary"></i> Detalles de la Licencia
                        </h6>
                        @can('tech.assets.edit')
                            <a href="{{ route('tech.software-licenses.edit', $softwareLicense->id) }}" class="btn btn-xs btn-outline-primary">
                                <i class="fas fa-edit mr-1"></i> Editar
                            </a>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-striped mb-0">
                        <tbody>
                            <tr>
                                <th style="width: 30%;">Nombre del Software</th>
                                <td>{{ $softwareLicense->name }}</td>
                            </tr>
                            <tr>
                                <th>Fabricante</th>
                                <td>{{ $softwareLicense->manufacturer ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Clave de Producto</th>
                                <td>
                                    @if($softwareLicense->license_key)
                                        <div class="input-group input-group-sm">
                                            <input type="password" id="license-key-field" value="{{ $softwareLicense->license_key }}" class="form-control bg-light border-0" readonly>
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary" type="button" onclick="toggleKeyVisibility()">
                                                    <i id="key-visibility-icon" class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-outline-secondary" type="button" onclick="copyKey()">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted">No registrada</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Sucursal dueña</th>
                                <td>
                                    <span class="badge badge-outline-secondary border px-2 py-1">
                                        {{ $softwareLicense->branch->name }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Valor de Compra</th>
                                <td class="font-weight-bold text-success">
                                    {{ $softwareLicense->purchase_value ? '$' . number_format($softwareLicense->purchase_value, 2, ',', '.') . ' COP' : 'N/A' }}
                                </td>
                            </tr>
                            <tr>
                                <th>Fecha de Compra</th>
                                <td>{{ $softwareLicense->purchase_date ? $softwareLicense->purchase_date->format('d/m/Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Fecha de Vencimiento</th>
                                <td>
                                    @if($softwareLicense->expiration_date)
                                        @php
                                            $days = now()->startOfDay()->diffInDays($softwareLicense->expiration_date, false);
                                        @endphp
                                        <span>{{ $softwareLicense->expiration_date->format('d/m/Y') }}</span>
                                        @if($days < 0)
                                            <span class="badge badge-danger ml-1">Vencido</span>
                                        @elseif($days <= 30)
                                            <span class="badge badge-warning text-dark ml-1">Vence en {{ $days }} días</span>
                                        @else
                                            <span class="badge badge-success ml-1">Vigente</span>
                                        @endif
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Creado por</th>
                                <td>{{ $softwareLicense->creator?->name ?? 'Sistema' }} el {{ $softwareLicense->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @if($softwareLicense->updater)
                                <tr>
                                    <th>Última actualización por</th>
                                    <td>{{ $softwareLicense->updater->name }} el {{ $softwareLicense->updated_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                    @if($softwareLicense->observations)
                        <div class="mt-4 pt-3 border-top">
                            <h6 class="font-weight-bold text-muted"><i class="fas fa-align-left mr-1"></i> Observaciones</h6>
                            <p class="mb-0 bg-light p-3 border rounded text-justify text-sm text-secondary" style="white-space: pre-wrap;">{{ $softwareLicense->observations }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Columna Derecha: Estado de Asientos y Asignación Rápida --}}
        <div class="col-lg-5">
            {{-- Tarjeta: Estado General de Asientos --}}
            <div class="card shadow-sm mb-4">
                <div class="card-header py-2" style="border-left: 4px solid #10b981;">
                    <h6 class="mb-0 font-weight-bold">
                        <i class="fas fa-users-cog mr-1 text-success"></i> Estado de Asientos
                    </h6>
                </div>
                <div class="card-body py-4">
                    <div class="row align-items-center text-center">
                        <div class="col-6 border-right">
                            <h2 class="font-weight-bold text-dark mb-0">{{ $occupiedSeatsCount }}</h2>
                            <small class="text-muted text-uppercase font-weight-bold">Asignados</small>
                        </div>
                        <div class="col-6">
                            <h2 class="font-weight-bold text-success mb-0">{{ $freeSeatsCount }}</h2>
                            <small class="text-muted text-uppercase font-weight-bold">Disponibles</small>
                        </div>
                    </div>

                    @php
                        $percentage = $softwareLicense->seats > 0 ? min(100, round(($occupiedSeatsCount / $softwareLicense->seats) * 100)) : 0;
                        $progressBarClass = 'bg-success';
                        if ($percentage >= 90) {
                            $progressBarClass = 'bg-danger';
                        } elseif ($percentage >= 70) {
                            $progressBarClass = 'bg-warning text-dark';
                        }
                    @endphp
                    <div class="progress mt-4" style="height: 10px; border-radius: 5px;">
                        <div class="progress-bar {{ $progressBarClass }}" role="progressbar" style="width: {{ $percentage }}%;" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-1 text-xs text-muted">
                        <span>{{ $percentage }}% ocupado</span>
                        <span>Total asientos: {{ $softwareLicense->seats }}</span>
                    </div>
                </div>
            </div>

            {{-- Tarjeta: Asignar Asiento (solo si hay asientos disponibles) --}}
            <div class="card shadow-sm mb-4">
                <div class="card-header py-2" style="border-left: 4px solid #7c3aed;">
                    <h6 class="mb-0 font-weight-bold">
                        <i class="fas fa-user-plus mr-1" style="color: #7c3aed;"></i> Asignar Asiento Rápido
                    </h6>
                </div>
                <div class="card-body">
                    @if($freeSeatsCount > 0)
                        @can('tech.assets.assign')
                            <form action="{{ route('tech.software-licenses.assign', $softwareLicense->id) }}" method="POST">
                                @csrf
                                <div class="form-group">
                                    <label class="font-weight-bold">Tipo de Asignación <span class="text-danger">*</span></label>
                                    <div class="d-flex mb-3">
                                        <div class="custom-control custom-radio mr-4">
                                            <input type="radio" id="assign-colab" name="assign_to" value="collaborator" class="custom-control-input" checked onclick="toggleAssignmentFields()">
                                            <label class="custom-control-label" for="assign-colab">A un Colaborador</label>
                                        </div>
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="assign-asset" name="assign_to" value="asset" class="custom-control-input" onclick="toggleAssignmentFields()">
                                            <label class="custom-control-label" for="assign-asset">A un Equipo TI</label>
                                        </div>
                                    </div>
                                </div>

                                <div id="collaborator-select-group" class="form-group">
                                    <label class="font-weight-bold">Seleccionar Colaborador <span class="text-danger">*</span></label>
                                    <select name="collaborator_id" class="form-control select2" style="width: 100%;">
                                        <option value="">Buscar colaborador...</option>
                                        @foreach($collaborators as $colab)
                                            <option value="{{ $colab->id }}">{{ $colab->full_name }} ({{ $colab->position ?? 'N/A' }})</option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">Solo se listan colaboradores de la sucursal de la licencia.</small>
                                </div>

                                <div id="asset-select-group" class="form-group d-none">
                                    <label class="font-weight-bold">Seleccionar Equipo TI <span class="text-danger">*</span></label>
                                    <select name="asset_id" class="form-control select2" style="width: 100%;">
                                        <option value="">Buscar equipo por serial, marca o código...</option>
                                        @foreach($assets as $ast)
                                            <option value="{{ $ast->id }}">
                                                [{{ $ast->internal_code }}] {{ $ast->brand }} {{ $ast->model }} - S/N: {{ $ast->serial }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">Solo se listan equipos TI de la sucursal de la licencia.</small>
                                </div>

                                <button type="submit" class="btn btn-purple btn-block" style="background-color: #7c3aed; color: #fff;">
                                    <i class="fas fa-check mr-1"></i> Confirmar Asignación
                                </button>
                            </form>
                        @else
                            <p class="text-muted mb-0">No posees permisos de asignación de activos o licencias.</p>
                        @endcan
                    @else
                        <div class="alert alert-warning mb-0 shadow-none border-0 text-center">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2 text-warning"></i>
                            <p class="mb-0 font-weight-bold">No hay asientos disponibles</p>
                            <p class="mb-0 text-xs">Libera un asiento existente o edita la licencia para aumentar la capacidad de asientos.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Fila Completa: Lista de Asientos Ocupados --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header py-2 bg-light">
            <h6 class="mb-0 font-weight-bold text-dark">
                <i class="fas fa-users mr-1"></i> Asientos Asignados actualmente
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th class="pl-4" style="width: 10%;">Asiento</th>
                            <th style="width: 45%;">Asignado A</th>
                            <th style="width: 20%;">Fecha Asignación</th>
                            <th style="width: 15%;">Asignado Por</th>
                            <th class="text-right pr-4" style="width: 10%;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($seats as $index => $seat)
                            <tr>
                                <td class="pl-4 font-weight-bold">#{{ $index + 1 }}</td>
                                <td>
                                    @if($seat->collaborator)
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-user text-info mr-2 fa-lg"></i>
                                            <div>
                                                <div class="font-weight-bold text-primary">{{ $seat->collaborator->full_name }}</div>
                                                <small class="text-muted">{{ $seat->collaborator->position }} | {{ $seat->collaborator->email }}</small>
                                            </div>
                                        </div>
                                    @elseif($seat->asset)
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-laptop text-success mr-2 fa-lg"></i>
                                            <div>
                                                <a href="{{ route('tech.assets.show', $seat->asset->id) }}" class="font-weight-bold text-success text-decoration-none">
                                                    {{ $seat->asset->internal_code }}
                                                </a>
                                                <small class="text-muted d-block">{{ $seat->asset->brand }} {{ $seat->asset->model }} | Serial: {{ $seat->asset->serial }}</small>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted">Desconocido</span>
                                    @endif
                                </td>
                                <td>{{ $seat->assigned_at ? $seat->assigned_at->format('d/m/Y H:i') : 'N/A' }}</td>
                                <td>{{ $seat->assigner?->name ?? 'Sistema' }}</td>
                                <td class="text-right pr-4">
                                    @can('tech.assets.assign')
                                        <form action="{{ route('tech.software-licenses.seats.revoke', $seat->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de revocar este asiento de licencia?')">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Revocar Asiento">
                                                <i class="fas fa-user-minus mr-1"></i> Revocar
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="fas fa-users-slash fa-2x mb-2 text-muted"></i>
                                    <p class="mb-0 text-sm">No hay asientos asignados para esta licencia de software actualmente.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        function toggleAssignmentFields() {
            const colabGroup = document.getElementById('collaborator-select-group');
            const assetGroup = document.getElementById('asset-select-group');
            const assignColab = document.getElementById('assign-colab');

            if (assignColab.checked) {
                colabGroup.classList.remove('d-none');
                assetGroup.classList.add('d-none');
                $('select[name="collaborator_id"]').attr('required', true);
                $('select[name="asset_id"]').removeAttr('required').val(null).trigger('change');
            } else {
                colabGroup.classList.add('d-none');
                assetGroup.classList.remove('d-none');
                $('select[name="collaborator_id"]').removeAttr('required').val(null).trigger('change');
                $('select[name="asset_id"]').attr('required', true);
            }
        }

        function toggleKeyVisibility() {
            const field = document.getElementById('license-key-field');
            const icon = document.getElementById('key-visibility-icon');

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        function copyKey() {
            const field = document.getElementById('license-key-field');
            if (!field || !field.value) return;

            // Clipboard API
            navigator.clipboard.writeText(field.value).then(() => {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
                Toast.fire({
                    type: 'success',
                    title: 'Clave de licencia copiada al portapapeles.'
                });
            }).catch(err => {
                alert('No se pudo copiar el texto');
            });
        }

        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap4',
                placeholder: "Seleccionar..."
            });
            toggleAssignmentFields();
        });
    </script>
@stop
