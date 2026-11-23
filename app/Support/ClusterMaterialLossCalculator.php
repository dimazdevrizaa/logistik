<?php

namespace App\Support;

use App\Models\Cluster;
use App\Models\Material;
use App\Models\MaterialLoss;
use App\Models\StockIn;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for recording, voiding, and valuing lost material batches per cluster.
 */
class ClusterMaterialLossCalculator
{
    public static function materialKey(?string $code, string $name): string
    {
        $trimmedCode = trim((string) $code);

        return $trimmedCode !== ''
            ? 'code:'.mb_strtoupper($trimmedCode)
            : 'name:'.mb_strtolower(trim($name));
    }

    public static function record(
        StockIn|int $stockInOrId,
        Cluster|int $clusterOrId,
        float $quantity,
        string $lossDate,
        string $reason,
        ?User $actor = null,
    ): MaterialLoss {
        $actor = $actor ?? auth()->user();
        abort_unless($actor && in_array($actor->role, ['admin', 'logistik'], true), 403);

        $stockInId = $stockInOrId instanceof StockIn ? $stockInOrId->id : (int) $stockInOrId;
        $clusterId = $clusterOrId instanceof Cluster ? $clusterOrId->id : (int) $clusterOrId;

        $loss = DB::transaction(function () use ($stockInId, $clusterId, $quantity, $lossDate, $reason, $actor): MaterialLoss {
            $stockIn = StockIn::lockForUpdate()->findOrFail($stockInId);
            $material = Material::lockForUpdate()->findOrFail($stockIn->material_id);
            $cluster = Cluster::findOrFail($clusterId);

            $warehouseId = (int) ($stockIn->warehouse_id ?: $material->warehouse_id);
            abort_if($warehouseId > 0 && ! $actor->canAccessWarehouse($warehouseId), 403);
            abort_if(! $actor->canAccessCluster($cluster->id), 403);

            if ($stockIn->entry_type === 'cancelled') {
                throw ValidationException::withMessages([
                    'lossQuantity' => 'Batch barang masuk yang dibatalkan tidak dapat dikoreksi.',
                ]);
            }

            $reserved = $stockIn->reservedQuantityForUpdate();
            $remaining = (float) ($stockIn->remaining_quantity ?? 0);
            $available = max(0.0, round($remaining - $reserved, 2));

            if ($quantity <= 0 || $quantity > $available + 0.001) {
                throw ValidationException::withMessages([
                    'lossQuantity' => 'Jumlah hilang melebihi sisa stok batch yang tersedia ('.rtrim(rtrim(number_format($available, 2, ',', '.'), '0'), ',').' '.$material->unit.').',
                ]);
            }

            $trimmedReason = trim($reason);
            $unitPrice = (float) $stockIn->unit_price;
            $totalCost = round($quantity * $unitPrice, 2);
            $newRemaining = round($remaining - $quantity, 2);

            $loss = MaterialLoss::create([
                'cluster_id' => $cluster->id,
                'material_id' => $material->id,
                'stock_in_id' => $stockIn->id,
                'warehouse_id' => $warehouseId ?: null,
                'user_id' => $actor->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_cost' => $totalCost,
                'loss_date' => $lossDate,
                'reason' => $trimmedReason,
            ]);

            $stockIn->update(['remaining_quantity' => $newRemaining]);
            $material->update(['stock' => round((float) $material->stock - $quantity, 2)]);

            $stockIn->inventoryAdjustments()->create([
                'user_id' => $actor->id,
                'field' => 'lost_stock',
                'before_value' => $remaining,
                'after_value' => $newRemaining,
                'delta' => round(-$quantity, 2),
                'reason' => $trimmedReason.' (Kerugian Cluster: '.$cluster->name.')',
            ]);

            return $loss;
        });

        cache()->forget('dashboard_low_stock_count');
        cache()->forget('dashboard_total_cost');
        cache()->forget('total_material_spent');

        return $loss;
    }

    public static function void(MaterialLoss|int $lossOrId, ?User $actor = null): MaterialLoss
    {
        $actor = $actor ?? auth()->user();
        abort_unless($actor && in_array($actor->role, ['admin', 'logistik'], true), 403);

        $lossId = $lossOrId instanceof MaterialLoss ? $lossOrId->id : (int) $lossOrId;

        $voided = DB::transaction(function () use ($lossId, $actor): MaterialLoss {
            $loss = MaterialLoss::lockForUpdate()->findOrFail($lossId);
            abort_if(! $actor->canAccessCluster($loss->cluster_id), 403);

            $stockIn = StockIn::lockForUpdate()->findOrFail($loss->stock_in_id);
            $material = Material::lockForUpdate()->findOrFail($loss->material_id);
            $warehouseId = (int) ($loss->warehouse_id ?: $stockIn->warehouse_id ?: $material->warehouse_id);
            abort_if($warehouseId > 0 && ! $actor->canAccessWarehouse($warehouseId), 403);

            if ($loss->voided_at !== null) {
                throw ValidationException::withMessages([
                    'loss' => 'Catatan kerugian ini sudah dibatalkan.',
                ]);
            }

            $beforeRemaining = (float) ($stockIn->remaining_quantity ?? 0);
            $quantity = (float) $loss->quantity;
            $afterRemaining = round($beforeRemaining + $quantity, 2);

            $loss->update([
                'voided_at' => now(),
                'voided_by' => $actor->id,
            ]);

            $stockIn->update(['remaining_quantity' => $afterRemaining]);
            $material->update(['stock' => round((float) $material->stock + $quantity, 2)]);

            $stockIn->inventoryAdjustments()->create([
                'user_id' => $actor->id,
                'field' => 'lost_stock_voided',
                'before_value' => $beforeRemaining,
                'after_value' => $afterRemaining,
                'delta' => round($quantity, 2),
                'reason' => 'Pembatalan koreksi stok hilang ('.$loss->reason.')',
            ]);

            return $loss->fresh();
        });

        cache()->forget('dashboard_low_stock_count');
        cache()->forget('dashboard_total_cost');
        cache()->forget('total_material_spent');

        return $voided;
    }

    /**
     * Summarize active losses picking only the single highest-cost lost batch per (cluster, material).
     *
     * @param  array<int>|null  $clusterIds
     * @return array{
     *     cluster_totals: array<int, float>,
     *     monthly_totals: array<int, array<int, float>>,
     *     years: array<int, int>,
     *     winning_by_key: array<string, array{stock_in_id: int, batch_cost: float, entry_code: string}>
     * }
     */
    public static function summarize(?array $clusterIds = null, ?int $year = null): array
    {
        if ($clusterIds === []) {
            return [
                'cluster_totals' => [],
                'monthly_totals' => [],
                'years' => [],
                'winning_by_key' => [],
            ];
        }

        $rows = DB::table('material_losses as ml')
            ->join('materials as m', 'm.id', '=', 'ml.material_id')
            ->leftJoin('stock_ins as si', 'si.id', '=', 'ml.stock_in_id')
            ->whereNull('ml.voided_at')
            ->when($clusterIds !== null, fn ($q) => $q->whereIn('ml.cluster_id', $clusterIds))
            ->select([
                'ml.id',
                'ml.cluster_id',
                'ml.material_id',
                'ml.stock_in_id',
                'ml.unit_price',
                'ml.total_cost',
                'ml.loss_date',
                'm.code as material_code',
                'm.name as material_name',
                'si.entry_code',
            ])
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $groupKey = $row->cluster_id.'|'.self::materialKey($row->material_code, (string) $row->material_name);
            $grouped[$groupKey][] = $row;
        }

        $clusterTotals = [];
        $monthlyTotals = [];
        $years = [];
        $winningByKey = [];

        foreach ($grouped as $groupKey => $groupRows) {
            $batches = [];
            foreach ($groupRows as $row) {
                $sid = (int) $row->stock_in_id;
                if (! isset($batches[$sid])) {
                    $batches[$sid] = [
                        'stock_in_id' => $sid,
                        'batch_cost' => 0.0,
                        'max_unit_price' => 0.0,
                        'entry_code' => $row->entry_code ?: 'BATCH-'.$sid,
                    ];
                }
                $batches[$sid]['batch_cost'] = round($batches[$sid]['batch_cost'] + (float) $row->total_cost, 2);
                $batches[$sid]['max_unit_price'] = max($batches[$sid]['max_unit_price'], (float) $row->unit_price);
            }

            uasort($batches, static function (array $a, array $b): int {
                return ($b['batch_cost'] <=> $a['batch_cost'])
                    ?: ($b['max_unit_price'] <=> $a['max_unit_price'])
                    ?: ($b['stock_in_id'] <=> $a['stock_in_id']);
            });

            $winner = reset($batches);
            $clusterId = (int) $groupRows[0]->cluster_id;
            $winningStockInId = $winner['stock_in_id'];

            $clusterTotals[$clusterId] = round(($clusterTotals[$clusterId] ?? 0.0) + $winner['batch_cost'], 2);
            $winningByKey[$groupKey] = [
                'stock_in_id' => $winningStockInId,
                'batch_cost' => $winner['batch_cost'],
                'entry_code' => $winner['entry_code'],
            ];

            foreach ($groupRows as $row) {
                if ((int) $row->stock_in_id !== $winningStockInId) {
                    continue;
                }
                $rowYear = (int) substr((string) $row->loss_date, 0, 4);
                $rowMonth = (int) substr((string) $row->loss_date, 5, 2);
                if ($rowYear > 0) {
                    $years[$rowYear] = $rowYear;
                }
                if ($year !== null && $rowYear === $year && $rowMonth >= 1 && $rowMonth <= 12) {
                    $monthlyTotals[$clusterId][$rowMonth] = round(($monthlyTotals[$clusterId][$rowMonth] ?? 0.0) + (float) $row->total_cost, 2);
                }
            }
        }

        return [
            'cluster_totals' => $clusterTotals,
            'monthly_totals' => $monthlyTotals,
            'years' => array_values($years),
            'winning_by_key' => $winningByKey,
        ];
    }

    /**
     * Return active loss rows for one cluster annotated with `is_counted` and winning batch metadata.
     *
     * @return array{rows: Collection<int, MaterialLoss>, total: float}
     */
    public static function rowsForCluster(int $clusterId): array
    {
        $summary = self::summarize([$clusterId]);
        $winningByKey = $summary['winning_by_key'];

        $rows = MaterialLoss::with([
            'material:id,name,code,unit',
            'stockIn:id,entry_code,unit_price,warehouse_id',
            'warehouse:id,name',
            'user:id,name',
        ])
            ->where('cluster_id', $clusterId)
            ->active()
            ->orderByDesc('loss_date')
            ->orderByDesc('id')
            ->get();

        foreach ($rows as $loss) {
            $materialCode = $loss->material?->code;
            $materialName = (string) ($loss->material?->name ?? '');
            $key = $clusterId.'|'.self::materialKey($materialCode, $materialName);
            $winner = $winningByKey[$key] ?? null;

            $isCounted = $winner !== null && (int) $loss->stock_in_id === $winner['stock_in_id'];
            $loss->setAttribute('is_counted', $isCounted);
            $loss->setAttribute('winning_entry_code', $winner['entry_code'] ?? null);
            $loss->setAttribute('winning_batch_total', $winner['batch_cost'] ?? 0.0);
        }

        return [
            'rows' => $rows,
            'total' => (float) ($summary['cluster_totals'][$clusterId] ?? 0.0),
        ];
    }

    /**
     * Preview how a pending loss deduction compares against existing lost batches of the same material in a cluster.
     */
    public static function previewForBatch(
        int $clusterId,
        Material $material,
        int $stockInId,
        float $pendingQuantity,
        float $unitPrice,
    ): ?array {
        $targetKey = self::materialKey($material->code, $material->name);
        $rows = DB::table('material_losses as ml')
            ->join('materials as m', 'm.id', '=', 'ml.material_id')
            ->leftJoin('stock_ins as si', 'si.id', '=', 'ml.stock_in_id')
            ->where('ml.cluster_id', $clusterId)
            ->whereNull('ml.voided_at')
            ->select([
                'ml.stock_in_id',
                'ml.unit_price',
                'ml.total_cost',
                'm.code as material_code',
                'm.name as material_name',
                'si.entry_code',
            ])
            ->get()
            ->filter(fn ($r) => self::materialKey($r->material_code, (string) $r->material_name) === $targetKey);

        if ($rows->isEmpty()) {
            return null;
        }

        $sameBatchExistingCost = 0.0;
        $otherBatches = [];

        foreach ($rows as $row) {
            $sid = (int) $row->stock_in_id;
            if ($sid === $stockInId) {
                $sameBatchExistingCost = round($sameBatchExistingCost + (float) $row->total_cost, 2);
                continue;
            }
            if (! isset($otherBatches[$sid])) {
                $otherBatches[$sid] = [
                    'stock_in_id' => $sid,
                    'batch_cost' => 0.0,
                    'max_unit_price' => 0.0,
                    'entry_code' => $row->entry_code ?: 'BATCH-'.$sid,
                ];
            }
            $otherBatches[$sid]['batch_cost'] = round($otherBatches[$sid]['batch_cost'] + (float) $row->total_cost, 2);
            $otherBatches[$sid]['max_unit_price'] = max($otherBatches[$sid]['max_unit_price'], (float) $row->unit_price);
        }

        if ($otherBatches === []) {
            return null;
        }

        uasort($otherBatches, static function (array $a, array $b): int {
            return ($b['batch_cost'] <=> $a['batch_cost'])
                ?: ($b['max_unit_price'] <=> $a['max_unit_price'])
                ?: ($b['stock_in_id'] <=> $a['stock_in_id']);
        });
        $highestOther = reset($otherBatches);
        $projectedCost = round($sameBatchExistingCost + round($pendingQuantity * $unitPrice, 2), 2);
        $willBeCounted = $projectedCost > $highestOther['batch_cost']
            || (abs($projectedCost - $highestOther['batch_cost']) < 0.01 && ($unitPrice > $highestOther['max_unit_price'] || (abs($unitPrice - $highestOther['max_unit_price']) < 0.01 && $stockInId > $highestOther['stock_in_id'])));

        return [
            'other_entry_code' => $highestOther['entry_code'],
            'other_batch_cost' => $highestOther['batch_cost'],
            'projected_cost' => $projectedCost,
            'will_be_counted' => $willBeCounted,
        ];
    }

    /**
     * Correlated MySQL expression for counted cluster losses matching `summarize()` tie-breaking.
     *
     * @return array{sql: string, bindings: array<int, int>}
     */
    public static function sqlClusterLossTotalExpression(string $clusterIdColumn = 'clusters.id', ?int $year = null, ?int $month = null): array
    {
        $keyExpr = static fn (string $alias): string => "CASE WHEN NULLIF(TRIM({$alias}.code), '') IS NOT NULL THEN CONCAT('code:', UPPER(TRIM({$alias}.code))) ELSE CONCAT('name:', LOWER(TRIM({$alias}.name))) END";

        $dateFilter = '';
        $bindings = [];
        if ($year !== null) {
            $dateFilter .= ' AND YEAR(ml_w.loss_date) = ?';
            $bindings[] = $year;
        }
        if ($month !== null) {
            $dateFilter .= ' AND MONTH(ml_w.loss_date) = ?';
            $bindings[] = $month;
        }

        $sql = "(SELECT COALESCE(SUM(ml_w.total_cost), 0)
            FROM material_losses ml_w
            JOIN materials m_w ON m_w.id = ml_w.material_id
            WHERE ml_w.cluster_id = {$clusterIdColumn}
              AND ml_w.voided_at IS NULL{$dateFilter}
              AND ml_w.stock_in_id = (
                  SELECT ml_b.stock_in_id
                  FROM material_losses ml_b
                  JOIN materials m_b ON m_b.id = ml_b.material_id
                  WHERE ml_b.cluster_id = ml_w.cluster_id
                    AND ml_b.voided_at IS NULL
                    AND ".$keyExpr('m_b').' = '.$keyExpr('m_w').'
                  GROUP BY ml_b.stock_in_id
                  ORDER BY SUM(ml_b.total_cost) DESC, MAX(ml_b.unit_price) DESC, ml_b.stock_in_id DESC
                  LIMIT 1
              ))';

        return ['sql' => $sql, 'bindings' => $bindings];
    }
}
