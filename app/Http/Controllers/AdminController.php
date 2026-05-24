<?php

namespace App\Http\Controllers;

use App\Models\Acta;
use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Assignment;
use App\Models\AssignmentAsset;
use App\Models\Branch;
use App\Models\Collaborator;
use App\Models\Loan;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // ── Dashboard principal (carga inicial) ─────────────────────────
    public function dashboard()
    {
        // ── Activos TI ─────────────────────────────────────────────
        $tiAssets    = Asset::whereHas('type', fn($q) => $q->where('category', 'TI'))->count();
        $tiAssigned  = Asset::whereHas('type', fn($q) => $q->where('category', 'TI'))
                            ->whereHas('status', fn($q) => $q->where('name', 'Asignado'))->count();
        $tiAvailable = Asset::whereHas('type', fn($q) => $q->where('category', 'TI'))
                            ->whereHas('status', fn($q) => $q->where('name', 'Disponible'))->count();

        // ── Activos Otros ──────────────────────────────────────────
        $otroAssets    = Asset::whereHas('type', fn($q) => $q->where('category', 'OTRO'))->count();
        $otroAssigned  = Asset::whereHas('type', fn($q) => $q->where('category', 'OTRO'))
                              ->whereHas('status', fn($q) => $q->where('name', 'Asignado'))->count();
        $otroAvailable = Asset::whereHas('type', fn($q) => $q->where('category', 'OTRO'))
                              ->whereHas('status', fn($q) => $q->where('name', 'Disponible'))->count();

        $totalAssets = $tiAssets + $otroAssets;

        // ── Asignaciones ───────────────────────────────────────────
        $activeAssignments     = Assignment::where('status', 'activa')->count();
        $otroActiveAssignments = AssignmentAsset::whereNull('returned_at')
            ->whereHas('asset.type', fn($q) => $q->where('category', 'OTRO'))->count();

        // ── Colaboradores ──────────────────────────────────────────
        $totalCollaborators  = Collaborator::where('active', true)->count();
        $remoteCollaborators = Collaborator::where('active', true)
                                           ->where('modalidad_trabajo', 'remoto')->count();

        // ── Préstamos ──────────────────────────────────────────────
        $activeLoans  = Loan::active()->count();
        $overdueLoans = Loan::overdue()->count();
        $dueSoonLoans = Loan::dueSoon(7)->count();

        $upcomingLoans = Loan::with(['asset.type', 'collaborator'])
            ->active()
            ->whereHas('asset.type', fn($q) => $q->where('category', 'TI'))
            ->where('end_date', '<=', now()->addDays(7)->endOfDay())
            ->orderBy('end_date')
            ->limit(10)
            ->get();

        // ── Actas ──────────────────────────────────────────────────
        $actasBorrador    = Acta::where('status', Acta::STATUS_BORRADOR)->count();
        $actasPendingSign = Acta::whereIn('status', [
            Acta::STATUS_ENVIADA,
            Acta::STATUS_FIRMADA_COLABORADOR,
            Acta::STATUS_FIRMADA_RESPONSABLE,
        ])->count();
        $actasCompleted   = Acta::where('status', Acta::STATUS_COMPLETADA)->count();
        $actasPending     = $actasBorrador + $actasPendingSign;

        // ── Activos en mantenimiento ───────────────────────────────
        $inMaintenance = Asset::whereHas('status', fn($q) => $q->where('name', 'like', '%antenim%'))
                              ->count();

        // ── Gráficas (distribución por estado) ────────────────────
        $tiByStatus = DB::table('assets')
            ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->join('statuses',    'assets.status_id',     '=', 'statuses.id')
            ->where('asset_types.category', 'TI')
            ->whereNull('assets.deleted_at')
            ->select('statuses.name as status', DB::raw('count(*) as total'))
            ->groupBy('statuses.name')->pluck('total', 'status');

        $otroByStatus = DB::table('assets')
            ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->join('statuses',    'assets.status_id',     '=', 'statuses.id')
            ->where('asset_types.category', 'OTRO')
            ->whereNull('assets.deleted_at')
            ->select('statuses.name as status', DB::raw('count(*) as total'))
            ->groupBy('statuses.name')->pluck('total', 'status');

        $assignmentsByModality = DB::table('assignments')
            ->where('status', 'activa')
            ->select('work_modality', DB::raw('count(*) as total'))
            ->groupBy('work_modality')->pluck('total', 'work_modality');

        // ── Top tipos ─────────────────────────────────────────────
        $topAssetTypes = DB::table('assets')
            ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->where('asset_types.category', 'TI')
            ->whereNull('assets.deleted_at')
            ->select('asset_types.name', DB::raw('count(*) as total'))
            ->groupBy('asset_types.name')->orderByDesc('total')->limit(8)
            ->pluck('total', 'name');

        $topOtroTypes = DB::table('assets')
            ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->where('asset_types.category', 'OTRO')
            ->whereNull('assets.deleted_at')
            ->select('asset_types.name', DB::raw('count(*) as total'))
            ->groupBy('asset_types.name')->orderByDesc('total')->limit(8)
            ->pluck('total', 'name');

        // ── Activos por sucursal (top 6) ───────────────────────────
        $tiByBranch = DB::table('assets')
            ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->join('branches',    'assets.branch_id',     '=', 'branches.id')
            ->where('asset_types.category', 'TI')
            ->whereNull('assets.deleted_at')
            ->select('branches.name as branch', DB::raw('count(*) as total'))
            ->groupBy('branches.name')->orderByDesc('total')->limit(6)
            ->pluck('total', 'branch');

        // ── Actividad reciente ─────────────────────────────────────
        $recentActivities = AssignmentAsset::with([
                'assignment.collaborator', 'assignment.area',
                'asset.type', 'returnedBy',
            ])
            ->orderBy('updated_at', 'desc')
            ->limit(8)->get();

        // ── Filtros (para dropdowns) ───────────────────────────────
        $branches   = Branch::where('active', true)->orderBy('name')->get(['id', 'name', 'city']);
        $statuses   = Status::orderBy('name')->get(['id', 'name', 'color']);
        $assetTypes = AssetType::orderBy('name')->get(['id', 'name', 'category']);

        return view('admin.dashboard', compact(
            'totalAssets',
            'tiAssets', 'tiAssigned', 'tiAvailable',
            'otroAssets', 'otroAssigned', 'otroAvailable',
            'otroActiveAssignments',
            'totalCollaborators', 'remoteCollaborators',
            'activeAssignments',
            'activeLoans', 'overdueLoans', 'dueSoonLoans', 'upcomingLoans',
            'actasBorrador', 'actasPendingSign', 'actasPending', 'actasCompleted',
            'inMaintenance',
            'tiByStatus', 'otroByStatus',
            'assignmentsByModality', 'topAssetTypes', 'topOtroTypes',
            'tiByBranch',
            'recentActivities',
            'branches', 'statuses', 'assetTypes'
        ));
    }

    // ── AJAX: datos filtrados ────────────────────────────────────────
    public function dashboardData(Request $request)
    {
        $domain   = $request->string('domain', 'all');   // all|ti|otro
        $branchId = $request->integer('branch_id');
        $status   = $request->string('status');
        $typeId   = $request->integer('type_id');
        $dateFrom = $request->string('date_from');
        $dateTo   = $request->string('date_to');

        // ── Asset base query builder ───────────────────────────────
        $base = function (string $category) use ($branchId, $status, $typeId, $dateFrom, $dateTo) {
            $q = Asset::query();
            if ($category !== 'all') {
                $q->whereHas('type', fn($tq) => $tq->where('category', $category));
            }
            if ($branchId) $q->where('branch_id', $branchId);
            if ($status)   $q->whereHas('status', fn($sq) => $sq->where('name', $status));
            if ($typeId)   $q->where('asset_type_id', $typeId);
            if ($dateFrom) $q->where('created_at', '>=', $dateFrom);
            if ($dateTo)   $q->where('created_at', '<=', $dateTo . ' 23:59:59');
            return $q;
        };

        $tiCount   = ($domain !== 'otro') ? $base('TI')->count()   : null;
        $otroCount = ($domain !== 'ti')   ? $base('OTRO')->count() : null;
        $total     = ($tiCount ?? 0) + ($otroCount ?? 0);

        // ── Charts: por estado ─────────────────────────────────────
        $chartBuilder = function (string $category) use ($branchId, $status, $typeId, $dateFrom, $dateTo) {
            return DB::table('assets')
                ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
                ->join('statuses',    'assets.status_id',     '=', 'statuses.id')
                ->where('asset_types.category', $category)
                ->whereNull('assets.deleted_at')
                ->when($branchId, fn($q) => $q->where('assets.branch_id', $branchId))
                ->when($status,   fn($q) => $q->where('statuses.name', $status))
                ->when($typeId,   fn($q) => $q->where('assets.asset_type_id', $typeId))
                ->when($dateFrom, fn($q) => $q->where('assets.created_at', '>=', $dateFrom))
                ->when($dateTo,   fn($q) => $q->where('assets.created_at', '<=', $dateTo . ' 23:59:59'))
                ->select('statuses.name as status', DB::raw('count(*) as total'))
                ->groupBy('statuses.name')
                ->pluck('total', 'status');
        };

        $typeBuilder = function (string $category) use ($branchId, $status, $dateFrom, $dateTo) {
            return DB::table('assets')
                ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
                ->where('asset_types.category', $category)
                ->whereNull('assets.deleted_at')
                ->when($branchId, fn($q) => $q->where('assets.branch_id', $branchId))
                ->when($status,   fn($q) => $q->join('statuses', 'assets.status_id', '=', 'statuses.id')->where('statuses.name', $status))
                ->when($dateFrom, fn($q) => $q->where('assets.created_at', '>=', $dateFrom))
                ->when($dateTo,   fn($q) => $q->where('assets.created_at', '<=', $dateTo . ' 23:59:59'))
                ->select('asset_types.name', DB::raw('count(*) as total'))
                ->groupBy('asset_types.name')->orderByDesc('total')->limit(8)
                ->pluck('total', 'name');
        };

        $tiByStatus   = ($domain !== 'otro') ? $chartBuilder('TI')   : collect();
        $otroByStatus = ($domain !== 'ti')   ? $chartBuilder('OTRO') : collect();

        $topTiTypes   = ($domain !== 'otro') ? $typeBuilder('TI')   : collect();
        $topOtroTypes = ($domain !== 'ti')   ? $typeBuilder('OTRO') : collect();

        // ── Branch breakdown (ignores branch_id filter — shows all branches) ──
        $branchRows = DB::table('assets')
            ->join('asset_types', 'assets.asset_type_id', '=', 'asset_types.id')
            ->join('branches',    'assets.branch_id',     '=', 'branches.id')
            ->join('statuses',    'assets.status_id',     '=', 'statuses.id')
            ->whereNull('assets.deleted_at')
            ->when($domain === 'ti',   fn($q) => $q->where('asset_types.category', 'TI'))
            ->when($domain === 'otro', fn($q) => $q->where('asset_types.category', 'OTRO'))
            ->when($typeId,   fn($q) => $q->where('assets.asset_type_id', $typeId))
            ->when($dateFrom, fn($q) => $q->where('assets.created_at', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->where('assets.created_at', '<=', $dateTo . ' 23:59:59'))
            ->select('branches.name as branch', 'statuses.name as status', DB::raw('count(*) as total'))
            ->groupBy('branches.name', 'statuses.name')
            ->orderBy('branches.name')
            ->get();

        $branchBreakdown = [];
        foreach ($branchRows as $row) {
            $branchBreakdown[$row->branch] ??= [];
            $branchBreakdown[$row->branch][$row->status] = $row->total;
        }

        // ── Assignments ────────────────────────────────────────────
        $assignQ = Assignment::where('status', 'activa');
        if ($branchId) $assignQ->whereHas('collaborator', fn($q) => $q->where('branch_id', $branchId));
        $assignments = $domain === 'otro' ? null : $assignQ->count();

        // ── Loans & Alerts ─────────────────────────────────────────
        $loansQ = Loan::active();
        if ($branchId) $loansQ->whereHas('asset', fn($q) => $q->where('branch_id', $branchId));

        $overdueLoans = (clone $loansQ)->overdue()->count();
        $dueSoonLoans = Loan::dueSoon(7)->count();

        $actasBorrador    = Acta::where('status', Acta::STATUS_BORRADOR)->count();
        $actasPendingSign = Acta::whereIn('status', [
            Acta::STATUS_ENVIADA,
            Acta::STATUS_FIRMADA_COLABORADOR,
            Acta::STATUS_FIRMADA_RESPONSABLE,
        ])->count();
        $inMaintenance = Asset::whereHas('status', fn($q) => $q->where('name', 'like', '%antenim%'))->count();

        return response()->json([
            'kpis' => [
                'total'           => $total,
                'ti'              => $tiCount,
                'otro'            => $otroCount,
                'assignments'     => $assignments,
                'otroAssignments' => null,
                'loans'           => $loansQ->count(),
                'collaborators'   => null,
            ],
            'charts' => [
                'tiByStatus'      => $tiByStatus,
                'otroByStatus'    => $otroByStatus,
                'topTiTypes'      => $topTiTypes,
                'topOtroTypes'    => $topOtroTypes,
                'branchBreakdown' => $branchBreakdown,
            ],
            'alerts' => [
                'overdueLoans'    => $overdueLoans,
                'dueSoonLoans'    => $dueSoonLoans,
                'actasBorrador'   => $actasBorrador,
                'actasPending'    => $actasPendingSign,
                'maintenance'     => $inMaintenance,
            ],
        ]);
    }
}
