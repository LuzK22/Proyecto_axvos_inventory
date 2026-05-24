@extends('adminlte::page')

@section('title', 'Actas Digitales')

@section('css')
@include('partials._corp-styles')
@stop

@section('content_header')
<div class="d-flex justify-content-between align-items-center mb-1">
    <ul class="corp-breadcrumb">
        <li><a href="{{ route('dashboard') }}">Dashboard</a></li>
        <li><a href="{{ route('documents.hub') }}">Documentación</a></li>
        <li class="active">Actas Digitales</li>
    </ul>
    <a href="{{ route('documents.hub') }}" class="btn-corp btn-corp-outline btn-corp-sm">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
</div>
@stop

@section('content')
@include('partials._alerts')
@if(session('info'))
    <div class="alert alert-info alert-dismissible fade show py-2">
        <i class="fas fa-info-circle mr-1"></i> {{ session('info') }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
@endif

@php
    $typeMeta = [
        'all'        => ['label'=>'Todas',      'icon'=>'file-signature', 'bs'=>'bs-gray'],
        'entrega'    => ['label'=>'Entrega',    'icon'=>'hand-holding',   'bs'=>'bs-primary'],
        'devolucion' => ['label'=>'Devolución', 'icon'=>'undo',           'bs'=>'bs-warning'],
        'prestamo'   => ['label'=>'Préstamo',   'icon'=>'handshake',      'bs'=>'bs-info'],
        'baja'       => ['label'=>'Baja',       'icon'=>'ban',            'bs'=>'bs-danger'],
    ];
    $activeMeta = $typeMeta[$typeTab] ?? $typeMeta['all'];
    $hexMap = ['all'=>'#475569','entrega'=>'#1d4ed8','devolucion'=>'#92400e','prestamo'=>'#0369a1','baja'=>'#b91c1c'];
@endphp

{{-- Tabs de tipo --}}
<div class="corp-tabs">
    @foreach($typeMeta as $tKey => $tCfg)
    <a href="{{ request()->fullUrlWithQuery(['type' => $tKey, 'filter' => $filter, 'category' => $category]) }}"
       class="corp-tab {{ $typeTab === $tKey ? 'active' : '' }}">
        <i class="fas fa-{{ $tCfg['icon'] }}"></i>
        {{ $tCfg['label'] }}
        <span class="tab-count">{{ $counts[$tKey] ?? 0 }}</span>
    </a>
    @endforeach
</div>

{{-- Filtros por estado --}}
<div class="corp-filter-card">
    <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
        @foreach(['all' => 'Todos', 'pending' => 'Pendientes', 'signed' => 'Firmadas', 'draft' => 'Borradores'] as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['filter' => $key, 'category' => $category]) }}"
               class="btn-corp btn-corp-sm {{ $filter === $key ? 'btn-corp-primary' : 'btn-corp-outline' }}">
                {{ $label }}
            </a>
        @endforeach
        @if($category === 'TI')
            <span class="bs bs-primary ml-auto">Actas TI</span>
        @elseif($category === 'OTRO')
            <span class="bs ml-auto" style="background:#ede9fe;color:#6d28d9;border-color:#c4b5fd;">Actas OTRO</span>
        @endif
    </div>
</div>

{{-- Tabla --}}
<div class="corp-card">
    <div class="corp-card-header">
        <span class="corp-card-title">
            <i class="fas fa-file-signature"></i>
            Actas — {{ $activeMeta['label'] }}
        </span>
        <span class="bs bs-gray">{{ $actas->total() }} registro(s)</span>
    </div>

    <div class="table-responsive">
        @if($actas->isEmpty())
            <div class="corp-empty">
                <i class="fas fa-file-signature"></i>
                <h6>Sin actas</h6>
                <p>No hay actas en esta categoría con los filtros aplicados.</p>
            </div>
        @else
            <table class="corp-table">
                <thead>
                    <tr>
                        <th>Nº Acta</th>
                        <th>Tipo</th>
                        <th>Colaborador</th>
                        <th>Estado</th>
                        <th>Generada</th>
                        <th class="text-center">Firmas</th>
                        <th class="text-center" style="width:70px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($actas as $acta)
                    <tr>
                        <td style="font-weight:600;">
                            <a href="{{ route('actas.show', $acta) }}" style="color:var(--corp-text);text-decoration:none;">
                                {{ $acta->acta_number }}
                            </a>
                        </td>
                        <td>
                            @php $hex = $hexMap[$acta->acta_type] ?? '#475569'; @endphp
                            <span class="bs" style="background:{{ $hex }}18;color:{{ $hex }};border-color:{{ $hex }}40;font-size:.72rem;">
                                {{ ucfirst($acta->acta_type) }}
                            </span>
                        </td>
                        <td style="font-size:.85rem;">{{ $acta->assignment->collaborator->full_name ?? '—' }}</td>
                        <td>
                            <span class="badge badge-{{ $acta->status_color }} badge-pill" style="font-size:.72rem;">
                                {{ $acta->status_label }}
                            </span>
                        </td>
                        <td style="font-size:.78rem;color:var(--corp-muted);">{{ $acta->created_at->format('d/m/Y') }}</td>
                        <td class="text-center">
                            @php
                                $signed = $acta->signatures->where('signed_at', '!=', null)->count();
                                $total  = $acta->signatures->count();
                            @endphp
                            <span class="bs {{ $signed === $total && $total > 0 ? 'bs-success' : 'bs-warning' }}">
                                {{ $signed }}/{{ $total }}
                            </span>
                        </td>
                        <td class="text-center">
                            <a href="{{ route('actas.show', $acta) }}" class="btn-corp-icon" title="Ver detalle">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if($actas->hasPages())
        <div class="corp-card-footer">{{ $actas->links() }}</div>
    @endif
</div>
@stop
