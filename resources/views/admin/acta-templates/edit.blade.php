@extends('adminlte::page')

@section('title', 'Editar Plantilla Excel')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">
            <i class="fas fa-edit text-secondary mr-2"></i> Editar Plantilla
        </h1>
        <a href="{{ route('admin.acta-templates.category', ['category' => strtolower($selectedCategory ?? 'ti')]) }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Volver
        </a>
    </div>
@stop

@section('content')

@include('partials._alerts')

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.acta-templates.update', $template) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="font-weight-bold">Nombre <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $template->name) }}" required>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Tipo de acta <span class="text-danger">*</span></label>
                        <select name="acta_type" class="form-control" required>
                            @php($type = old('acta_type', $template->acta_type))
                            <option value="entrega"      {{ $type==='entrega' ? 'selected' : '' }}>Entrega</option>
                            <option value="devolucion"   {{ $type==='devolucion' ? 'selected' : '' }}>Devolución</option>
                            <option value="prestamo"     {{ $type==='prestamo' ? 'selected' : '' }}>Préstamo / Carta</option>
                            <option value="baja"         {{ $type==='baja' ? 'selected' : '' }}>Baja</option>
                            <option value="donacion"     {{ $type==='donacion' ? 'selected' : '' }}>Donación</option>
                            <option value="venta"        {{ $type==='venta' ? 'selected' : '' }}>Venta</option>
                            <option value="actualizacion"{{ $type==='actualizacion' ? 'selected' : '' }}>Actualización</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Categoría <span class="text-danger">*</span></label>
                        @php($cat = old('asset_category', $template->asset_category))
                        <select name="asset_category" class="form-control" required>
                            <option value="TI"   {{ $cat==='TI' ? 'selected' : '' }}>TI</option>
                            <option value="OTRO" {{ $cat==='OTRO' ? 'selected' : '' }}>OTRO</option>
                            <option value="ALL"  {{ $cat==='ALL' ? 'selected' : '' }}>ALL (Mixta)</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="font-weight-bold">Fila inicial de activos</label>
                        <input type="number" name="assets_start_row" class="form-control"
                               value="{{ old('assets_start_row', $template->assets_start_row) }}" min="1" max="9999">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="font-weight-bold">Reemplazar archivo (opcional)</label>
                @if($template->file_path)
                    <div class="input-group">
                        <div class="form-control d-flex align-items-center bg-light">
                            <i class="fas fa-file-excel text-success mr-2"></i>
                            <span class="text-truncate">{{ basename($template->file_path) }}</span>
                            <small class="text-muted ml-2">({{ strtoupper($template->template_type) }})</small>
                        </div>
                        <div class="input-group-append">
                            <a href="{{ route('admin.acta-templates.download', $template) }}" 
                               class="btn btn-outline-secondary" target="_blank" title="Descargar archivo actual">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-1">
                        <i class="fas fa-info-circle mr-1"></i>
                        Archivo actual adjunto. Si seleccionas uno nuevo, se reemplazará.
                    </small>
                    <input type="file" name="template_file" class="form-control mt-2" accept=".xlsx" 
                           placeholder="Selecciona un archivo para reemplazar el actual">
                @else
                    <input type="file" name="template_file" class="form-control" accept=".xlsx" 
                           placeholder="No se ha seleccionado ningún archivo">
                    <small class="text-muted">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        No hay archivo adjunto. Debes subir uno para activar la plantilla.
                    </small>
                @endif
            </div>

            <!-- POSICIONES DE FIRMAS PDF -->
            <div class="card border-primary">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-signature mr-2"></i>
                    Posiciones de Firmas PDF
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Configura las coordenadas (X, Y) donde se colocarán las firmas en el PDF generado.
                        Las coordenadas son en milímetros desde la esquina superior izquierda.
                    </p>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary font-weight-bold">
                                <i class="fas fa-user mr-1"></i> Colaborador / Receptor
                            </h6>
                            <div class="row">
                                <div class="col-4">
                                    <label>Posición X</label>
                                    <input type="number" name="signature_collaborator_x" 
                                           class="form-control" value="45" min="0" max="200">
                                </div>
                                <div class="col-4">
                                    <label>Posición Y</label>
                                    <input type="number" name="signature_collaborator_y" 
                                           class="form-control" value="195" min="0" max="300">
                                </div>
                                <div class="col-4">
                                    <label>Ancho (mm)</label>
                                    <input type="number" name="signature_collaborator_width" 
                                           class="form-control" value="45" min="10" max="100">
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-success font-weight-bold">
                                <i class="fas fa-user-shield mr-1"></i> Responsable
                            </h6>
                            <div class="row">
                                <div class="col-4">
                                    <label>Posición X</label>
                                    <input type="number" name="signature_responsible_x" 
                                           class="form-control" value="150" min="0" max="200">
                                </div>
                                <div class="col-4">
                                    <label>Posición Y</label>
                                    <input type="number" name="signature_responsible_y" 
                                           class="form-control" value="195" min="0" max="300">
                                </div>
                                <div class="col-4">
                                    <label>Ancho (mm)</label>
                                    <input type="number" name="signature_responsible_width" 
                                           class="form-control" value="45" min="10" max="100">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <button type="button" class="btn btn-sm btn-outline-info" onclick="previewSignaturePositions()">
                            <i class="fas fa-eye mr-1"></i> Vista previa de posiciones
                        </button>
                        <small class="text-muted ml-2">Las posiciones se aplicarán automáticamente al generar PDFs</small>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Guardar cambios
                </button>
                <a href="{{ route('admin.acta-templates.fields.index', $template) }}" class="btn btn-outline-primary">
                    <i class="fas fa-th mr-1"></i> Configurar campos
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cargar valores existentes si hay configuración
    const existingSettings = @json($template->pdf_settings_json ?? '{}');
    
    if (existingSettings.signature_positions) {
        const positions = existingSettings.signature_positions;
        
        // Colaborador
        if (positions.collaborator) {
            document.querySelector('input[name="signature_collaborator_x"]').value = positions.collaborator.x || 45;
            document.querySelector('input[name="signature_collaborator_y"]').value = positions.collaborator.y || 195;
            document.querySelector('input[name="signature_collaborator_width"]').value = positions.collaborator.width || 45;
        }
        
        // Responsable
        if (positions.responsible) {
            document.querySelector('input[name="signature_responsible_x"]').value = positions.responsible.x || 150;
            document.querySelector('input[name="signature_responsible_y"]').value = positions.responsible.y || 195;
            document.querySelector('input[name="signature_responsible_width"]').value = positions.responsible.width || 45;
        }
    }
});

function previewSignaturePositions() {
    const collabX = document.querySelector('input[name="signature_collaborator_x"]').value;
    const collabY = document.querySelector('input[name="signature_collaborator_y"]').value;
    const collabW = document.querySelector('input[name="signature_collaborator_width"]').value;
    
    const respX = document.querySelector('input[name="signature_responsible_x"]').value;
    const respY = document.querySelector('input[name="signature_responsible_y"]').value;
    const respW = document.querySelector('input[name="signature_responsible_width"]').value;
    
    const message = `
Vista previa de posiciones de firmas:

📋 Colaborador:
   Posición: X=${collabX}mm, Y=${collabY}mm
   Ancho: ${collabW}mm

📋 Responsable:
   Posición: X=${respX}mm, Y=${respY}mm  
   Ancho: ${respW}mm

💡 Tip: Un página carta mide 216mm x 279mm
    `;
    
    alert(message);
}
</script>

@stop
