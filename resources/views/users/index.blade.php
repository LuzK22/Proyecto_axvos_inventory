@extends('adminlte::page')

@section('title', 'Usuarios del Sistema')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('admin.hub') }}">Administración</a></li>
        <li class="active">Usuarios</li>
    </ul>
    @can('users.manage')
        <a href="{{ route('users.create') }}" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-plus"></i> Nuevo Usuario
        </a>
    @endcan
</div>
@stop

@section('content')
@include('partials._alerts')

{{-- Filtros --}}
<form method="GET" action="{{ route('users.index') }}">
<div class="corp-filter-card">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
        <div class="input-group input-group-sm" style="max-width:240px;">
            <div class="input-group-prepend">
                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted"></i></span>
            </div>
            <input type="text" name="q" class="form-control border-left-0"
                   placeholder="Nombre, usuario o email..."
                   value="{{ request('q') }}">
        </div>
        <select name="role" class="form-control form-control-sm" style="max-width:180px;">
            <option value="">Todos los roles</option>
            @foreach($roles as $role)
                <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>
                    {{ str_replace('_', ' ', $role->name) }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn-corp btn-corp-primary btn-corp-sm">
            <i class="fas fa-filter"></i> Filtrar
        </button>
        @if(request('q') || request('role'))
            <a href="{{ route('users.index') }}" class="btn-corp btn-corp-outline btn-corp-sm">
                <i class="fas fa-times"></i> Limpiar
            </a>
        @endif
    </div>
</div>
</form>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-users"></i> Usuarios del Sistema
        </span>
        <span class="bs bs-gray">{{ $users->total() }}</span>
    </div>

    <div class="table-responsive">
        <table class="corp-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th class="text-center">Estado</th>
                    <th>Creado</th>
                    <th class="text-right" style="width:130px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($users as $i => $user)
                @php
                    $roleBs = match($user->roles->first()?->name ?? '') {
                        'Admin'          => 'bs-danger',
                        'Auxiliar_TI'    => 'bs-primary',
                        'Gestor_Activos' => 'bs-success',
                        'Gestor_General' => 'bs-info',
                        'Aprobador'      => 'bs-warning',
                        'Auditor'        => 'bs-gray',
                        default          => 'bs-gray',
                    };
                @endphp
                <tr>
                    <td style="color:var(--corp-muted);font-size:.78rem;">{{ $users->firstItem() + $i }}</td>
                    <td style="font-weight:600;font-size:.85rem;">{{ $user->name }}</td>
                    <td><code style="font-size:.8rem;color:var(--corp-text);">{{ $user->username }}</code></td>
                    <td style="font-size:.82rem;color:var(--corp-muted);">{{ $user->email }}</td>
                    <td>
                        @foreach($user->roles as $role)
                            <span class="bs {{ $roleBs }}">{{ str_replace('_', ' ', $role->name) }}</span>
                        @endforeach
                    </td>
                    <td class="text-center">
                        @if($user->isLocked())
                            <span class="bs bs-danger"
                                  title="Bloqueado hasta {{ $user->locked_until->format('H:i d/m') }} — {{ $user->lockRemainingMinutes() }} min">
                                <i class="fas fa-lock"></i> Bloqueado
                            </span>
                        @elseif($user->failed_login_attempts > 0)
                            <span class="bs bs-warning"
                                  title="{{ $user->failed_login_attempts }} intento(s) fallido(s)">
                                <i class="fas fa-exclamation-triangle"></i> {{ $user->failed_login_attempts }} intentos
                            </span>
                        @else
                            <span class="bs bs-success"><i class="fas fa-check"></i> OK</span>
                        @endif
                    </td>
                    <td style="font-size:.78rem;color:var(--corp-muted);">{{ optional($user->created_at)->format('d/m/Y') ?? '—' }}</td>
                    <td class="text-right">
                        @can('users.manage')
                            <a href="{{ route('users.edit', $user) }}" class="btn-corp-icon" title="Editar">
                                <i class="fas fa-pen"></i>
                            </a>

                            @if($user->isLocked() && $user->id !== auth()->id())
                                <form method="POST" action="{{ route('users.unlock', $user) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn-corp-icon ml-1" title="Desbloquear" style="color:#d97706 !important;border-color:#d97706 !important;">
                                        <i class="fas fa-unlock-alt"></i>
                                    </button>
                                </form>
                            @endif

                            @if($user->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $user) }}" class="d-inline"
                                      onsubmit="return confirm('¿Eliminar al usuario {{ addslashes($user->name) }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-corp-icon ml-1" title="Eliminar" style="color:#dc2626 !important;border-color:#dc2626 !important;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @else
                                <button class="btn-corp-icon ml-1" disabled title="No puedes eliminar tu propia cuenta" style="opacity:.4;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <div class="corp-empty">
                            <i class="fas fa-users"></i>
                            <h6>Sin usuarios</h6>
                            <p>No se encontraron usuarios con los filtros aplicados.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
    <div class="corp-card-footer d-flex justify-content-between align-items-center">
        <span>Mostrando {{ $users->firstItem() }}–{{ $users->lastItem() }} de {{ $users->total() }} usuarios</span>
        {{ $users->withQueryString()->links() }}
    </div>
    @endif
</div>
@stop
