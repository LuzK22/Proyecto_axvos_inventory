# Auditoría completa del proyecto AXVOS Inventory

## 1. Resumen ejecutivo

Se auditó la base del proyecto Laravel 12 + AdminLTE ubicada en `C:\xampp\htdocs\Proyecto_axvos_inventory`, revisando principalmente `routes/web.php`, controladores, modelos, migraciones y vistas.

### Conclusión general

AXVOS Inventory **ya supera un CRUD básico de inventario** y cuenta con una base funcional sólida para operación interna:

- inventario de activos TI y otros activos;
- asignaciones, devoluciones y préstamos;
- expediente por colaborador / área;
- actas digitales con flujo de firma;
- auditoría y activity log;
- seguridad con 2FA, sesiones y consentimiento de datos;
- backups manuales;
- reportes operativos y exportaciones CSV/NIIF;
- hub de IA AXI;
- catálogos administrativos y permisos.

Sin embargo, para convertirse en un **inventario empresarial completo**, aún faltan capacidades clave de operación avanzada, integración, automatización y analítica, especialmente en:

- mantenimiento preventivo programado;
- depreciación NIIF automatizada y persistida;
- importación masiva desde Excel;
- API REST real para integraciones;
- alertas y notificaciones en tiempo real;
- inventario físico con conteo/reconciliación;
- proveedores y licencias de software como entidades propias;
- flujos de aprobación multinivel;
- búsqueda global transversal;
- integración LDAP / Active Directory.

---

## 2. Alcance y metodología

### Archivos revisados

- `routes/web.php`
- `app/Http/Controllers/*.php`
- `app/Models/*.php`
- `database/migrations/*.php`
- `resources/views/**/*.blade.php`
- `composer.json`
- `config/app.php`
- vistas y utilidades relacionadas con reportes, seguridad, actas, AXI y dashboard

### Criterio de evaluación

Se clasificó cada funcionalidad en tres estados:

- **Implementado**: existe ruta, controlador, modelo, migración y/o vista funcional.
- **Parcial**: existe base técnica o aproximación, pero no solución empresarial cerrada.
- **Ausente**: no se encontró implementación real en rutas, controladores, migraciones ni vistas.

---

## 3. Arquitectura funcional observada

## 3.1 Stack detectado

- **Backend:** Laravel 12, PHP 8.2
- **UI:** AdminLTE 3 + Blade
- **Autenticación:** Laravel Breeze + capa propia de seguridad
- **Permisos/Roles:** `spatie/laravel-permission`
- **Auditoría:** `spatie/laravel-activitylog`
- **Backups:** `spatie/laravel-backup`
- **PDF:** `barryvdh/laravel-dompdf`, `fpdf`, `fpdi`
- **Excel/plantillas:** `phpoffice/phpspreadsheet`
- **2FA:** `pragmarx/google2fa-laravel`
- **QR:** `simplesoftwareio/simple-qrcode`

## 3.2 Estructura de módulos

La aplicación está organizada en dominios claros:

- **TI** (`/tech/...`)
- **Otros activos** (`/assets/...`)
- **Administración** (`/admin/...`)
- **Seguridad** (`/security`, `/2fa`, `/consent`)
- **Documentos / Actas** (`/actas`, `/sign/{token}`)
- **Auditoría / Reportes** (`/audit`, `/reports`)
- **IA / AXI** (`/ai`)

---

## 4. Módulos existentes e implementación actual

## 4.1 Inventario de activos TI

**Estado:** Implementado

### Evidencia

- Rutas bajo prefijo `tech` para listado, creación, edición, detalle e historial.
- `AssetController` implementa:
  - `index`, `show`, `create`, `store`, `edit`, `update`
  - filtros por texto, estado, sede y subcategoría
  - historial TI mediante eventos
- `Asset` incluye:
  - relaciones con tipo, sede, estado, asignaciones, eventos, solicitudes de baja
  - campos TI como `hostname`, `domain_user`, `asset_tag`, `fixed_asset_code`

### Valoración

El módulo TI está funcionalmente bien avanzado y va más allá de un simple inventario estático.

---

## 4.2 Inventario de otros activos

**Estado:** Implementado

### Evidencia

- Rutas bajo prefijo `assets` para inventario OTRO, asignaciones, préstamos, expediente, historial y reportes.
- `AssetController` contiene métodos diferenciados para OTRO (`assetsIndex`, `assetsCreate`, `assetsStore`, `assetsShow`, `assetsEdit`, `assetsUpdate`, `assetsHistory`).
- Existen vistas específicas en:
  - `resources/views/assets/...`

### Valoración

Hay separación real entre activos TI y otros activos, con flujos diferenciados.

---

## 4.3 Asignaciones de activos

**Estado:** Implementado

### Evidencia

- `AssignmentController` cubre:
  - listado;
  - creación;
  - devolución parcial o total;
  - detalle;
  - búsqueda de colaboradores;
  - agrupación por colaborador.
- `OtroAssetAssignmentController` cubre el flujo equivalente para otros activos.
- Migraciones:
  - `create_assignments_table`
  - `create_assignment_assets_table`

### Capacidades observadas

- asignación múltiple por operación;
- devolución parcial;
- asignación por colaborador y por área/pool;
- control de estado del activo al asignar/devolver;
- vínculo con actas.

---

## 4.4 Préstamos

**Estado:** Implementado

### Evidencia

- `LoanController` y `OtroLoanController`
- migración `create_loans_table`
- scopes de negocio en `Loan`:
  - `active()`
  - `dueSoon()`
  - `overdue()`
- vistas dedicadas para TI y OTRO

### Capacidades observadas

- creación y devolución;
- control por fechas;
- exportación CSV;
- identificación de vencidos y próximos a vencer.

### Limitación

El modelo funciona operativamente, pero aún no existe un sistema integral de alertas/recordatorios automáticos.

---

## 4.5 Actas digitales

**Estado:** Implementado, con alto nivel de madurez

### Evidencia

- `ActaController` es uno de los módulos más robustos del sistema.
- Rutas para:
  - listado;
  - detalle;
  - firma pública por token;
  - firma interna;
  - PDF;
  - borrador Excel;
  - editor;
  - OnlyOffice callback;
  - envío por correo.
- Migraciones:
  - `create_actas_tables`
  - `create_acta_field_values_table`
  - soporte de consolidación
  - soporte por categoría y por préstamo

### Capacidades observadas

- actas de entrega, devolución, baja y préstamo;
- firma pública por token;
- firma interna;
- borradores XLSX/DOCX;
- PDF final desde plantilla empresarial;
- inserción de firmas al PDF;
- plantillas configurables;
- campos manuales y auto-completados;
- soporte consolidado por colaborador/área;
- envío por correo.

### Valoración

Es uno de los diferenciadores más fuertes del proyecto.

---

## 4.6 Expedientes

**Estado:** Implementado

### Evidencia

- `ExpedienteController` para TI
- `OtroExpedienteController` para otros activos
- rutas por colaborador y por área
- vistas en:
  - `resources/views/tech/expediente/...`
  - `resources/views/assets/expediente/...`

### Capacidades observadas

- consulta de activos vigentes por destinatario;
- timeline por assignment assets;
- generación de acta desde expediente;
- devolución desde expediente.

### Observación

Existe timeline por expediente/asignación, pero **no un timeline visual completo y unificado por activo**.

---

## 4.7 Auditoría

**Estado:** Implementado

### Evidencia

- `AuditController`
- vistas `audit.landing` y `audit.hub`
- migraciones:
  - `create_activity_log_table`
  - `create_access_logs_table`
  - `create_export_logs_table`
- uso de `Spatie\Activitylog\Models\Activity`

### Capacidades observadas

- auditoría de activos TI y otros;
- pestañas por préstamos, asignaciones, bajas, sesiones, actividad y exportaciones;
- exportación CSV;
- activity log de acciones relevantes;
- registro de sesiones.

### Valoración

El módulo está sólido para trazabilidad operativa, aunque todavía puede mejorar en visualización por activo.

---

## 4.8 Seguridad 2FA

**Estado:** Implementado

### Evidencia

- `TwoFactorController`
- `SecurityController`
- middleware `require.2fa`
- rutas `/2fa/*` y `/security/*`
- migraciones para:
  - secretos 2FA;
  - recovery codes;
  - lockout;
  - sesiones de usuario

### Capacidades observadas

- setup con QR;
- confirmación TOTP;
- códigos de recuperación;
- verificación por sesión;
- desactivación;
- centro de seguridad;
- revocación de sesiones remotas;
- score de seguridad.

### Valoración

Muy por encima de un login estándar.

---

## 4.9 Backup

**Estado:** Implementado, pero con alcance acotado

### Evidencia

- `BackupController`
- vista `admin.backup.index`
- migración `create_backup_logs_table`
- uso de `spatie/laravel-backup`
- comando invocado: `backup:run --only-db`

### Capacidades observadas

- respaldo manual;
- historial;
- descarga;
- eliminación del archivo;
- log de ejecución.

### Limitación

Actualmente el flujo visible ejecuta **backup de base de datos**, no una estrategia empresarial completa de recuperación integral (archivos + políticas + automatización avanzada).

---

## 4.10 AI Hub AXI

**Estado:** Implementado, con alcance inicial

### Evidencia

- `AxiController`
- modelos:
  - `AxiConversation`
  - `AxiMessage`
- migración `create_axi_tables`
- vista `resources/views/ai/hub.blade.php`

### Capacidades observadas

- historial de conversaciones;
- chat persistente;
- exportación de conversación;
- modo demo si no existe API key;
- integración prevista con Anthropic.

### Limitación

Hoy opera como asistente contextual básico; no es aún un módulo de analítica avanzada ni automatización inteligente integral.

---

## 4.11 Reportes

**Estado:** Implementado parcialmente

### Evidencia

- `ReportController`
- reportes TI y OTRO con filtros
- exportaciones CSV y NIIF CSV
- vistas:
  - `tech/reports/hub.blade.php`
  - `assets/reports/hub.blade.php`
- `reports/global.blade.php` y `reports/index.blade.php` aún son placeholders

### Capacidades observadas

- listado filtrable;
- exportación CSV;
- exportación NIIF;
- reporte de colaboradores con activos.

### Limitación

- no hay suite de dashboards analíticos profunda;
- no hay exportación PDF de reportes;
- el reporte global aún no está consolidado;
- los gráficos avanzados están concentrados en el dashboard, no en reporting ejecutivo completo.

---

## 4.12 Colaboradores

**Estado:** Implementado

### Evidencia

- `CollaboratorController`
- migraciones:
  - `create_collaborators_table`
  - `add_fields_to_collaborators_table`
- vistas CRUD dedicadas

### Capacidades observadas

- gestión de colaborador;
- sede;
- modalidad de trabajo;
- integración con asignaciones y expedientes.

---

## 4.13 Áreas

**Estado:** Implementado

### Evidencia

- `AreaController`
- migración `create_areas_table`
- vínculo con asignaciones de otros activos y actas consolidadas

### Capacidades observadas

- asignación por área/pool;
- expediente por área;
- soporte en actas.

---

## 4.14 Categorías / subcategorías

**Estado:** Implementado parcialmente

### Evidencia

- `CategoriesController`
- `Subcategory` y migración `create_subcategories_table`
- rutas `/categories`

### Valoración

Existe una administración funcional de subcategorías, aunque el nombre del módulo “categorías” realmente se comporta como gestión de subcategorías por categoría TI/OTRO.

---

## 4.15 Estados

**Estado:** Implementado

### Evidencia

- `StatusController`
- tabla `statuses`
- color configurable por estado

### Valoración

Buen nivel de administración del catálogo de estados.

---

## 4.16 Tipos de activos

**Estado:** Implementado

### Evidencia

- `AssetTypeController`
- tabla `asset_types`
- soporte por:
  - categoría;
  - prefijo;
  - código;
  - subcategoría;
  - activo/inactivo

### Capacidades observadas

- generación de código interno por tipo;
- separación TI / OTRO;
- administración por permisos.

---

## 4.17 Transiciones de estado

**Estado:** Implementado

### Evidencia

- `AssetTransitionController`
- rutas `/assets/{asset}/transition/*`
- soporte para:
  - retiro;
  - mantenimiento;
  - garantía;
  - traslado;
  - confirmación de llegada;
  - disponible;
  - baja;
  - donación;
  - venta

### Valoración

La capa de transición operativa ya existe y está bien alineada a un ciclo de vida empresarial básico.

---

## 4.18 Solicitudes de baja

**Estado:** Implementado

### Evidencia

- `DeletionRequestController`
- modelo `DeletionRequest`
- migración `create_deletion_requests_table`
- flujo de aprobación/rechazo

### Valoración

Existe un flujo formal, aunque no es aún un motor de aprobaciones multinivel genérico.

---

## 4.19 Consentimiento de datos

**Estado:** Implementado

### Evidencia

- `ConsentController`
- migración `create_data_consents_table`
- middleware `require.consent`

### Capacidades observadas

- aceptación de política;
- versionado;
- histórico por usuario;
- registro de IP/user-agent.

---

## 4.20 Plantillas Excel

**Estado:** Implementado

### Evidencia

- `ActaExcelTemplateController`
- `ActaExcelTemplateFieldController`
- tablas de plantillas y mapeo de campos
- escaneo de placeholders XLSX

### Valoración

Muy buen nivel para documentos dinámicos basados en plantillas empresariales.

---

## 4.21 Dashboard con métricas/KPIs reales

**Estado:** Implementado parcialmente

### Hallazgo clave

Aquí hay una diferencia importante entre la percepción funcional y el código:

- `resources/views/dashboard.blade.php` **sí es un placeholder** con “Bienvenido”.
- pero la ruta real `/dashboard` apunta a `AdminController::dashboard()`, que carga `resources/views/admin/dashboard.blade.php`.

### Lo que realmente existe hoy

El dashboard autenticado actual sí incluye:

- KPIs de activos TI y OTRO;
- asignaciones;
- préstamos activos/vencidos/por vencer;
- colaboradores;
- gráficos con Chart.js;
- actividades recientes;
- accesos rápidos;
- bloque de AXI.

### Conclusión

**No está ausente**. Está **implementado parcialmente** y bastante mejor de lo que aparenta el archivo placeholder.  
El gap real no es “tener dashboard”, sino **evolucionarlo a dashboard ejecutivo empresarial con KPIs más amplios, alertas y widgets operativos más profundos**.

---

## 5. Gaps y funcionalidades faltantes para un inventario empresarial completo

La siguiente matriz evalúa explícitamente los gaps solicitados.

| Funcionalidad evaluada | Estado actual | Gap real detectado |
|---|---|---|
| Dashboard con métricas/KPIs reales | Parcial | Existe dashboard operativo, pero falta versión ejecutiva más profunda, más KPIs financieros/operativos y más drill-down |
| Notificaciones en tiempo real | Ausente | No se hallaron eventos broadcast, Echo, WebSockets, ShouldBroadcast ni centro de notificaciones operativo |
| Mantenimiento preventivo/programado | Ausente | Solo existe transición manual a “Mantenimiento”; no hay plan, calendario, órdenes ni próximos mantenimientos |
| Depreciación automática NIIF | Parcial | Existen campos NIIF y accessors calculados en modelo, pero no proceso persistido, cierre periódico ni tabla de depreciaciones |
| Código QR / barras para activos | Ausente funcional | Hay librería QR instalada, pero solo se usa en 2FA; no hay QR/barcode de activos |
| Importación masiva desde Excel | Ausente | Hay fuerte soporte Excel para actas, pero no importador masivo de activos/colaboradores/asignaciones |
| API REST para integraciones | Ausente | No existe `routes/api.php`; solo se encontró un endpoint web tipo API para plantillas |
| Alertas de vencimiento de garantía | Ausente | Hay transición a garantía, pero no campo operativo de vencimiento ni alertas automáticas |
| Gestión de proveedores | Parcial | Solo existe `provider_name` como string en `assets`; no hay entidad Proveedor ni catálogo ni historial |
| Control de licencias de software | Ausente | No hay tablas, controladores, vistas ni flujos dedicados |
| Inventario físico con conteo/reconciliación | Ausente | No hay sesiones de conteo, conteos ciegos, diferencias ni conciliación |
| Flujos de aprobación multinivel | Ausente/parcial | Solo existe aprobación puntual para bajas; no hay engine reusable multinivel |
| Reportes avanzados con Chart.js | Parcial | Hay gráficos en dashboard, pero no módulo analítico avanzado con múltiples dashboards/reportes ejecutivos |
| Multi-idioma | Parcial técnico, ausente funcional | Laravel/AdminLTE tienen soporte base; app sigue en español duro y `config/app.php` usa `APP_LOCALE=en` por defecto |
| Búsqueda global | Ausente | Existen búsquedas locales por módulo; no hay buscador transversal único |
| Exportación PDF de reportes | Ausente | El sistema genera PDF de actas, no PDF de reportes analíticos |
| Log de cambios por activo visual timeline | Parcial | Hay `AssetEvent` y activity log, pero no timeline integral visual por activo tipo auditoría 360 |
| Mapa de ubicaciones | Ausente | Hay branches/areas/locations, pero no mapa visual ni georreferenciación |
| Integración con Active Directory / LDAP | Ausente | Solo hay campo `domain_user`; no existe autenticación o sync LDAP/AD |

---

## 6. Priorización de gaps

## 6.1 Prioridad alta

### 1. Importación masiva desde Excel

**Prioridad:** Alta  
**Justificación:** acelera adopción, carga inicial y operación recurrente. Sin esto, la entrada de datos escala mal.

### 2. API REST para integraciones

**Prioridad:** Alta  
**Justificación:** habilita interoperabilidad con ERP, mesa de ayuda, compras, RRHH y herramientas corporativas.

### 3. Inventario físico con conteo/reconciliación

**Prioridad:** Alta  
**Justificación:** es crítico para control real, auditoría, cierre contable y confiabilidad del inventario.

### 4. Mantenimiento preventivo/programado

**Prioridad:** Alta  
**Justificación:** evita operar solo de forma reactiva; impacta disponibilidad y vida útil de activos.

### 5. Depreciación automática NIIF

**Prioridad:** Alta  
**Justificación:** ya existe base contable, por lo que el siguiente paso natural es automatizar cálculo y trazabilidad financiera.

### 6. Alertas de vencimiento de garantía

**Prioridad:** Alta  
**Justificación:** evita pérdida de cobertura y reduce costos por reparaciones fuera de garantía.

### 7. Flujos de aprobación multinivel

**Prioridad:** Alta  
**Justificación:** se vuelve clave al crecer el volumen y cuando intervienen múltiples áreas: TI, compras, contabilidad, gerencia.

### 8. Notificaciones en tiempo real

**Prioridad:** Alta  
**Justificación:** multiplica el valor operativo de préstamos, aprobaciones, garantías y alertas.

### 9. Gestión de proveedores

**Prioridad:** Alta  
**Justificación:** hoy el dato está desnormalizado; formalizarlo mejora compras, garantías, mantenimiento y contabilidad.

### 10. Búsqueda global

**Prioridad:** Alta  
**Justificación:** mejora productividad transversal y reduce fricción de uso en operación diaria.

---

## 6.2 Prioridad media

### 11. Control de licencias de software

**Prioridad:** Media  
**Justificación:** muy relevante en TI, pero puede venir después de estabilizar activos físicos, integraciones y conteo.

### 12. Dashboard ejecutivo ampliado

**Prioridad:** Media  
**Justificación:** el dashboard actual ya aporta valor; el gap es de profundidad, no de inexistencia.

### 13. Reportes avanzados con Chart.js

**Prioridad:** Media  
**Justificación:** útil para gerencia, pero primero conviene consolidar datos maestros, importación, API y conteo.

### 14. Exportación PDF de reportes

**Prioridad:** Media  
**Justificación:** aporta presentación ejecutiva, pero no bloquea operación core.

### 15. Log visual timeline por activo

**Prioridad:** Media  
**Justificación:** ya existe base de eventos; mejorar visualización es valioso para auditoría y soporte.

### 16. Integración LDAP / Active Directory

**Prioridad:** Media  
**Justificación:** muy útil en entorno corporativo, pero depende del contexto de infraestructura del cliente.

### 17. QR / código de barras

**Prioridad:** Media  
**Justificación:** mejora inventario físico y trazabilidad, pero rinde más cuando se combine con conteo/reconciliación.

---

## 6.3 Prioridad baja

### 18. Multi-idioma

**Prioridad:** Baja  
**Justificación:** sólo es urgente si habrá operación multi-país o usuarios no hispanohablantes.

### 19. Mapa de ubicaciones

**Prioridad:** Baja  
**Justificación:** útil para sedes/field assets, pero no es esencial para la primera madurez empresarial.

---

## 7. Propuesta de implementación técnica para los top 10 gaps

Estas propuestas están pensadas específicamente para **Laravel + AdminLTE**, respetando el estilo actual del proyecto.

## 7.1 Importación masiva desde Excel

### Objetivo

Permitir carga masiva de activos, colaboradores y eventualmente asignaciones desde plantillas validadas.

### Diseño técnico

- Crear tablas de soporte:
  - `import_jobs`
  - `import_rows`
- Crear servicio `App\Services\Imports\AssetImportService`
- Crear `ImportController` con wizard:
  - subir archivo
  - validar columnas
  - previsualizar errores
  - confirmar importación
- Usar `PhpSpreadsheet` ya presente
- Persistir errores por fila para reintentos
- Procesar en cola con Jobs (`ShouldQueue`)

### UI AdminLTE

- módulo `admin/imports`
- tarjeta resumen:
  - archivo;
  - filas válidas;
  - filas con error;
  - importadas;
  - rechazadas

### Recomendación extra

- iniciar con plantillas separadas:
  - activos TI
  - otros activos
  - colaboradores

---

## 7.2 API REST para integraciones

### Objetivo

Exponer inventario, asignaciones, préstamos y catálogos a sistemas externos.

### Diseño técnico

- crear `routes/api.php`
- agregar autenticación con Laravel Sanctum
- versionar endpoints: `/api/v1/...`
- recursos sugeridos:
  - `/assets`
  - `/asset-types`
  - `/assignments`
  - `/loans`
  - `/collaborators`
  - `/statuses`
  - `/branches`
- usar `JsonResource`
- filtros por categoría, estado, sede, fechas y paginación
- registrar auditoría de consumo sensible

### Capas sugeridas

- `App\Http\Controllers\Api\V1\...`
- `FormRequest` por endpoint
- `Policies` para alcance
- rate limiting por token

### Beneficio

Abre la puerta a ERP, Power BI, help desk, Active Directory sync, compras y apps móviles.

---

## 7.3 Inventario físico con conteo y reconciliación

### Objetivo

Ejecutar jornadas de conteo físico y comparar contra inventario teórico.

### Diseño técnico

- tablas:
  - `inventory_counts`
  - `inventory_count_items`
  - `inventory_reconciliations`
- estados del conteo:
  - borrador;
  - en proceso;
  - cerrado;
  - conciliado
- captura por:
  - código interno;
  - asset tag;
  - QR/barcode
- registrar hallazgos:
  - encontrado;
  - no encontrado;
  - sobrante;
  - en ubicación distinta;
  - estado inconsistente

### UI

- módulo `audit/physical-inventory`
- vista tipo lote + tabla reconciliación + acciones masivas

### Integración ideal

- conectar después con QR/barcode y búsqueda global.

---

## 7.4 Mantenimiento preventivo/programado

### Objetivo

Pasar de mantenimiento reactivo a preventivo.

### Diseño técnico

- tablas:
  - `maintenance_plans`
  - `maintenance_tasks`
  - `maintenance_logs`
- definir por activo o por tipo:
  - frecuencia mensual/trimestral/anual
  - responsable
  - checklist
  - proveedor
- comando programado:
  - generar mantenimientos próximos
  - disparar alertas

### Controladores sugeridos

- `MaintenancePlanController`
- `MaintenanceTaskController`

### UI

- calendario/listado
- tarjetas “vence esta semana”
- historial por activo

---

## 7.5 Depreciación automática NIIF

### Objetivo

Persistir cálculo financiero y trazabilidad, no solo calcularlo on-the-fly en el modelo.

### Estado base existente

El proyecto ya tiene:

- campos NIIF en `assets`;
- `annual_depreciation`;
- `current_book_value`;
- exportes NIIF.

### Diseño técnico

- crear tablas:
  - `asset_depreciation_runs`
  - `asset_depreciation_entries`
- comando programado mensual:
  - `php artisan depreciation:run`
- guardar:
  - valor inicial;
  - depreciación del período;
  - depreciación acumulada;
  - valor en libros;
  - fecha de corte
- soportar al menos:
  - línea recta
  - no deprecia
- dejar backlog para métodos adicionales ya enumerados en assets

### UI

- pestaña financiera por activo;
- reporte mensual NIIF;
- cierre por período.

---

## 7.6 Alertas de vencimiento de garantía

### Objetivo

Detectar activos cuya garantía vence pronto.

### Diseño técnico

- agregar campos si no existen:
  - `warranty_start_date`
  - `warranty_end_date`
  - `warranty_provider_id`
  - `warranty_contract`
- crear job/command diario:
  - alertar a 30/15/7 días
- generar notificaciones:
  - en-app
  - correo
  - opcional Slack

### UI

- widget dashboard “garantías por vencer”
- filtro en activos/reporte

---

## 7.7 Flujos de aprobación multinivel

### Objetivo

Generalizar aprobaciones para bajas, compras, asignaciones especiales, traslados o préstamos.

### Diseño técnico

- tablas:
  - `approval_flows`
  - `approval_steps`
  - `approval_requests`
  - `approval_actions`
- diseño polimórfico:
  - `approvable_type`
  - `approvable_id`
- motor reusable por roles/usuarios/áreas
- soportar:
  - secuencial;
  - paralelo;
  - rechazo con observación;
  - SLA

### Aplicación inicial recomendada

- solicitudes de baja;
- préstamos especiales;
- asignaciones de alto valor;
- movimientos entre sedes.

---

## 7.8 Notificaciones en tiempo real

### Objetivo

Avisar inmediatamente sobre eventos relevantes.

### Diseño técnico

- implementar sistema Laravel Notifications
- crear tabla `notifications`
- usar broadcasting:
  - Laravel Reverb o Pusher-compatible
- eventos sugeridos:
  - préstamo por vencer;
  - aprobación pendiente;
  - garantía por vencer;
  - backup fallido;
  - importación completada;
  - mantenimiento pendiente

### Frontend

- campana de notificaciones en navbar AdminLTE
- dropdown con no leídas
- toast en tiempo real

### Comentario

Actualmente no hay evidencia de broadcasting real implementado.

---

## 7.9 Gestión de proveedores

### Objetivo

Normalizar el dato de proveedor y reutilizarlo en compras, garantías, mantenimiento y contratos.

### Diseño técnico

- crear tabla `providers`
- campos sugeridos:
  - nombre;
  - NIT;
  - contacto;
  - email;
  - teléfono;
  - dirección;
  - tipo;
  - SLA
- reemplazar gradualmente `provider_name` por `provider_id`
- relaciones:
  - activos
  - mantenimientos
  - garantías
  - licencias

### UI

- CRUD administrativo en `/admin/providers`

---

## 7.10 Búsqueda global

### Objetivo

Permitir una sola caja de búsqueda transversal.

### Diseño técnico

- crear `GlobalSearchController`
- endpoint AJAX `/search/global`
- índice por módulos:
  - activos
  - colaboradores
  - préstamos
  - asignaciones
  - actas
  - usuarios
  - áreas
- estrategia inicial:
  - consultas SQL por prefijo + relevancia
- estrategia futura:
  - Laravel Scout + Meilisearch/Typesense

### UI

- buscador en navbar de AdminLTE
- resultados agrupados por entidad
- atajos al detalle correspondiente

---

## 8. Recomendaciones complementarias por gap restante

## 8.1 QR / código de barras para activos

Implementar sobre `simple-qrcode` ya instalado y agregar:

- campo `qr_token` o usar `internal_code`;
- etiqueta imprimible;
- vista de impresión masiva;
- escaneo para inventario físico.

## 8.2 Control de licencias de software

Crear:

- `software_products`
- `software_licenses`
- `license_assignments`
- `license_expirations`

Vincular con activos TI y colaboradores.

## 8.3 Reportes avanzados con Chart.js

Expandir `ReportController` con dashboards por:

- depreciación;
- utilización;
- distribución geográfica;
- vencimientos;
- cumplimiento de mantenimiento;
- aging de préstamos.

## 8.4 Exportación PDF de reportes

Usar:

- DomPDF para reportes tabulares;
- vistas Blade exclusivas de impresión;
- generación en background cuando el dataset sea grande.

## 8.5 Log visual timeline por activo

Unificar en la ficha del activo:

- `AssetEvent`
- `AssignmentAsset`
- préstamos;
- bajas;
- actas;
- activity log relevante.

## 8.6 LDAP / Active Directory

Implementación recomendada:

- paquete LDAP para autenticación/sync;
- tabla de mapeo con usuario corporativo;
- sync programado de usuarios y áreas;
- fallback a auth local.

## 8.7 Multi-idioma

Antes de activarlo realmente:

- mover strings hardcodeados a `lang/es/*.php`
- definir selector de idioma
- alinear `APP_LOCALE` y fallback con idioma operativo real.

## 8.8 Mapa de ubicaciones

Implementar sólo si negocio lo requiere:

- coordenadas en `branches/locations`;
- vista mapa con Leaflet;
- clustering por sede/ubicación.

---

## 9. Riesgos funcionales / deuda detectada

## 9.1 Dashboard placeholder que puede inducir a error

Existe un archivo `resources/views/dashboard.blade.php` con “Bienvenido”, pero la ruta real usa `admin/dashboard.blade.php`.  
Esto puede confundir a nuevos desarrolladores y a futuras auditorías.

**Recomendación:** eliminarlo o redirigirlo explícitamente.

## 9.2 Reporte global aún no consolidado

`reports/global.blade.php` sigue siendo placeholder.

**Impacto:** la narrativa ejecutiva de reporting aún está incompleta.

## 9.3 Comando de chequeo con expectativas desalineadas

`CheckSystemCommand` busca tablas/campos que no coinciden totalmente con la implementación actual (`departments`, `assignment_history`, `disposals`, `reports`, `asset_audits`, etc.).

**Impacto:** puede producir diagnósticos falsos negativos.

## 9.4 Soporte NIIF aún dependiente de accessors

El cálculo financiero actual depende del modelo y no de un proceso contable auditable por período.

## 9.5 Gestión de proveedores no normalizada

El uso de `provider_name` como texto libre limita trazabilidad.

---

## 10. Roadmap sugerido por fases

## Fase 1 — Operación y escalabilidad

1. Importación masiva desde Excel  
2. Búsqueda global  
3. API REST v1  
4. Notificaciones en tiempo real

## Fase 2 — Control y compliance

5. Inventario físico con reconciliación  
6. Alertas de garantía  
7. Gestión formal de proveedores  
8. Depreciación automática NIIF

## Fase 3 — Gobierno y automatización

9. Mantenimiento preventivo/programado  
10. Flujos de aprobación multinivel  
11. Timeline 360 por activo  
12. Exportación PDF de reportes

## Fase 4 — Integración corporativa

13. LDAP / Active Directory  
14. Licencias de software  
15. Multi-idioma  
16. Mapa de ubicaciones

---

## 11. Veredicto final

**AXVOS Inventory sí tiene una base seria y funcional** para inventario corporativo, especialmente fuerte en:

- control dual TI / OTRO;
- asignaciones y préstamos;
- documentos y actas digitales;
- seguridad;
- auditoría;
- reportes operativos;
- trazabilidad básica.

No obstante, para posicionarlo como **inventario empresarial completo**, las prioridades inmediatas deberían ser:

1. importación masiva desde Excel;  
2. API REST;  
3. inventario físico con conteo/reconciliación;  
4. mantenimiento preventivo;  
5. depreciación NIIF automatizada;  
6. alertas/notificaciones;  
7. proveedores;  
8. aprobaciones multinivel;  
9. búsqueda global;  
10. integración corporativa progresiva.

En resumen:

- **Base actual:** fuerte y aprovechable  
- **Madurez documental y operativa:** alta  
- **Madurez de integración, automatización y control empresarial:** media-baja  
- **Potencial de evolución:** muy alto
