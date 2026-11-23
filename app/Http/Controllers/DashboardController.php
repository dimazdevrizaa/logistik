<?php

namespace App\Http\Controllers;

use App\Models\Cluster;
use App\Models\House;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\Supplier;
use App\Models\Tool;
use App\Models\ToolUsage;
use App\Models\User;
use App\Support\ClusterMaterialLossCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Redirect to the correct dashboard based on the user's role.
     */
    public function index(Request $request)
    {
        $role = auth()->user()->role;

        return match ($role) {
            'admin'     => $this->adminDashboard(),
            'keuangan'  => $this->adminDashboard(),
            'pengawas'  => $this->logistikDashboard($request),
            'logistik'  => $this->logistikDashboard($request),
            default     => abort(403, 'Unauthorized.'),
        };
    }

    private function adminDashboard()
    {
        $stats = [
            'total_houses' => House::housesOnly()->count(),
            'total_users' => User::count(),
            'total_suppliers' => Supplier::count(),
            'total_cost' => cache()->remember('dashboard_total_cost', 60, function () {
                return (float) MaterialUsage::whereNull('voided_at')->sum('total_cost');
            }),
            'houses_construction' => House::housesOnly()->where('status', 'pembangunan')->count(),
            'houses_warranty' => House::housesOnly()->where('status', 'selesai')->where('warranty_expires_at', '>', now())->count(),
            'houses_finished' => House::housesOnly()->where('status', 'selesai')->count(),

            // Low stock materials (stock <= 10)
            'low_stock_materials' => Material::with('warehouse:id,name')
                ->where('stock', '<=', 10)
                ->orderBy('stock')
                ->take(5)
                ->get(),
            'low_stock_count' => Material::where('stock', '<=', 10)->count(),

            // Active tool loans
            'tools_on_loan_count' => ToolUsage::whereNull('return_date')->whereNull('voided_at')->count(),
            'recent_tool_loans' => ToolUsage::with(['tool:id,name,code', 'house:id,name,house_code', 'warehouse:id,name'])
                ->whereNull('return_date')
                ->whereNull('voided_at')
                ->latest('id')
                ->take(5)
                ->get(),

            // Recent field material usage stream
            'recent_activities' => MaterialUsage::with(['material:id,name,unit', 'house:id,name,house_code', 'user:id,name'])
                ->whereNull('voided_at')
                ->latest('id')
                ->take(6)
                ->get(),

            // Cluster cost overview
            'clusters_summary' => (function () {
                $lossTotals = ClusterMaterialLossCalculator::summarize()['cluster_totals'];

                return Cluster::withCount('houses')
                    ->get()
                    ->map(function ($cluster) use ($lossTotals) {
                        $materialCost = (float) DB::table('material_usages as mu')
                            ->join('houses as h', 'h.id', '=', 'mu.house_id')
                            ->where('h.cluster_id', $cluster->id)
                            ->whereNull('mu.voided_at')
                            ->sum('mu.total_cost');

                        $expenseCost = Schema::hasTable('cluster_expenses')
                            ? (float) DB::table('cluster_expenses')
                                ->where('cluster_id', $cluster->id)
                                ->whereIn('type', ['rental', 'rental_extension', 'vendor_service'])
                                ->sum('amount')
                            : 0.0;

                        $lossCost = (float) ($lossTotals[$cluster->id] ?? 0.0);

                        $cluster->setAttribute('material_cost', $materialCost);
                        $cluster->setAttribute('expense_cost', $expenseCost);
                        $cluster->setAttribute('loss_cost', $lossCost);
                        $cluster->setAttribute('total_cost', $materialCost + $expenseCost + $lossCost);

                        return $cluster;
                    });
            })(),
        ];

        return view('dashboard', $stats);
    }

    private function logistikDashboard(Request $request)
    {
        $user = $request->user();
        $activitySort = (string) $request->query('activity_sort', 'date_desc');
        $activitySorters = [
            'date' => 'material_usages.created_at',
            'house' => House::select('name')->whereColumn('houses.id', 'material_usages.house_id'),
            'material' => Material::select('name')->whereColumn('materials.id', 'material_usages.material_id'),
            'quantity' => 'material_usages.quantity',
        ];

        if (! preg_match('/^(.+)_(asc|desc)$/', $activitySort, $matches)
            || ! array_key_exists($matches[1], $activitySorters)) {
            $activitySort = 'date_desc';
            $matches = [null, 'date', 'desc'];
        }

        $wIds = $user->canAccessAllWarehouses() ? null : $user->scopedWarehouseIds();
        $wKey = $wIds ? implode('-', $wIds) : 'all';
        $recentActivities = MaterialUsage::with(['material', 'house'])
            ->whereNull('voided_at')
            ->whereHas('house', fn ($house) => $house->forUser($user))
            ->when($wIds, fn ($q) => $q->where(fn ($sub) => $sub
                ->whereHas('stockIn', fn ($sq) => $sq->whereIn('warehouse_id', $wIds))
                ->orWhere(fn ($fb) => $fb->whereNull('stock_in_id')
                    ->whereHas('material', fn ($mq) => $mq->whereIn('warehouse_id', $wIds)))))
            ->orderBy($activitySorters[$matches[1]], $matches[2])
            ->orderByDesc('material_usages.id')
            ->take(5)
            ->get();

        $stats = [
            'total_materials' => Material::when($wIds, fn ($q) => $q->whereIn('warehouse_id', $wIds))->count(),
            'low_stock_count' => cache()->remember('dashboard_low_stock_count_'.$wKey, 60, function () use ($wIds) {
                return Material::when($wIds, fn ($q) => $q->whereIn('warehouse_id', $wIds))->where('stock', '<=', 10)->count();
            }),
            'tools_on_loan' => cache()->remember('dashboard_tools_on_loan_cluster_'.implode('-', $user->assignedClusterIds()).'_'.$wKey, 60, function () use ($user, $wIds) {
                return ToolUsage::whereNull('return_date')->whereNull('voided_at')
                    ->whereHas('house', fn ($house) => $house->forUser($user))
                    ->when($wIds, fn ($q) => $q->whereIn('warehouse_id', $wIds))
                    ->count();
            }),
            'recent_activities' => $recentActivities,
            'activity_sort' => $activitySort,
        ];

        return view('logistik.dashboard', $stats);
    }
}
