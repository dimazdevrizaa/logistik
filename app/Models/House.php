<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class House extends Model
{
    use HasFactory;

    protected $fillable = [
        'cluster_id',
        'category',
        'house_code',
        'name',
        'type',
        'mandor_name',
        'status',
        'material_budget',
        'physical_progress',
        'progress_stages',
        'start_date',
        'target_end_date',
        'completed_at',
        'warranty_expires_at',
        'completed_by_id',
    ];

    public const CATEGORY_HOUSE = 'house';

    public const CATEGORY_PUBLIC_WORK = 'public_work';

    public function scopeHousesOnly(Builder $query): Builder
    {
        return $query->where('houses.category', self::CATEGORY_HOUSE);
    }

    public function scopePublicWorksOnly(Builder $query): Builder
    {
        return $query->where('houses.category', self::CATEGORY_PUBLIC_WORK);
    }

    public function isPublicWork(): bool
    {
        return $this->category === self::CATEGORY_PUBLIC_WORK;
    }

    /**
     * Public work code: [Year]-PU-[NAME], e.g. "Jalan Utama Blok A" -> "2026-PU-JALANUTAMABLOKA".
     */
    public static function generatePublicWorkCode(string $name): string
    {
        $slug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name));
        $base = date('Y').'-PU-'.substr($slug !== '' ? $slug : 'PEKERJAAN', 0, 36);
        $code = $base;
        $suffix = 2;

        while (self::where('house_code', $code)->exists()) {
            $code = $base.'-'.$suffix;
            $suffix++;
        }

        return $code;
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $user->canAccessAllClusters()
            ? $query
            : $query->whereIn('cluster_id', $user->scopedClusterIds());
    }

    public function isAccessibleBy(User $user): bool
    {
        return $user->canAccessCluster($this->cluster_id);
    }

    /**
     * Generate a unique house code: [Year]-[BlokStripped]
     * e.g. "Blok A-01" → "2026-A01"
     */
    public static function generateCode(string $houseName): string
    {
        // Extract blok part: strip "Blok " prefix, remove spaces and dashes
        $blok = $houseName;
        $blok = preg_replace('/^blok\s*/i', '', $blok);
        $blok = str_replace([' ', '-'], '', $blok);
        $blok = strtoupper($blok);

        $year = date('Y');

        return "{$year}-{$blok}";
    }

    protected function casts(): array
    {
        return [
            'material_budget' => 'float',
            'physical_progress' => 'float',
            'progress_stages' => 'array',
            'start_date' => 'date',
            'target_end_date' => 'date',
            'completed_at' => 'datetime',
            'warranty_expires_at' => 'datetime',
        ];
    }

    public static function defaultProgressStages(?string $category = self::CATEGORY_HOUSE): array
    {
        return [];
    }

    public function syncStageFromNotes(?string $notes): void
    {
        $stageName = trim((string) $notes);
        if ($stageName === '' || $stageName === '-') {
            return;
        }

        $target = $this->exists
            ? self::query()->whereKey($this->id)->first(['id', 'category', 'status', 'progress_stages'])
            : $this;

        if (! $target || $target->isPublicWork()) {
            return;
        }

        $stages = is_array($target->progress_stages) ? array_values($target->progress_stages) : [];
        $normalized = mb_strtolower($stageName);

        foreach ($stages as $stage) {
            if (mb_strtolower(trim((string) ($stage['name'] ?? ''))) === $normalized) {
                return;
            }
        }

        $stages[] = [
            'name' => $stageName,
            'weight' => 0.0,
            'completed' => $target->status === 'selesai',
        ];

        $target->update(['progress_stages' => $stages]);
        $this->progress_stages = $stages;
    }

    public function resolvedProgressStages(): array
    {
        if ($this->isPublicWork()) {
            return [];
        }

        $usageRows = $this->materialUsages()
            ->whereNull('voided_at')
            ->selectRaw("TRIM(COALESCE(notes, '')) as stage_name, SUM(total_cost) as total_cost, COUNT(*) as usage_count")
            ->groupByRaw("TRIM(COALESCE(notes, ''))")
            ->orderByRaw('MIN(usage_date) asc, MIN(id) asc')
            ->get();

        $usageMap = [];
        $totalMaterialCost = 0.0;

        foreach ($usageRows as $row) {
            $rawLabel = trim((string) $row->stage_name);
            $label = ($rawLabel === '' || $rawLabel === '-') ? 'Tanpa Keterangan' : $rawLabel;
            $key = mb_strtolower($label);
            $cost = (float) ($row->total_cost ?? 0);
            $count = (int) ($row->usage_count ?? 0);
            $totalMaterialCost += $cost;

            if (! isset($usageMap[$key])) {
                $usageMap[$key] = [
                    'name' => $label,
                    'material_cost' => 0.0,
                    'usage_count' => 0,
                ];
            }

            $usageMap[$key]['material_cost'] += $cost;
            $usageMap[$key]['usage_count'] += $count;
        }

        $budget = (float) ($this->material_budget ?? 0);
        $storedStages = is_array($this->progress_stages) ? $this->progress_stages : [];
        $matchedKeys = [];
        $resolved = [];

        $buildStage = function (string $name, float $weight, bool $completed, float $cost, int $count) use ($budget, $totalMaterialCost): array {
            $roundedCost = round($cost, 2);

            return [
                'name' => $name,
                'weight' => $weight,
                'completed' => $this->status === 'selesai' ? true : $completed,
                'material_cost' => $roundedCost,
                'usage_count' => $count,
                'bobot_bahan' => $budget > 0 ? round(($roundedCost / $budget) * 100, 1) : null,
                'cost_share' => $totalMaterialCost > 0 ? round(($roundedCost / $totalMaterialCost) * 100, 1) : 0.0,
            ];
        };

        foreach ($storedStages as $stage) {
            $name = trim((string) ($stage['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $key = mb_strtolower($name);
            if (isset($matchedKeys[$key])) {
                continue;
            }
            $matchedKeys[$key] = true;

            $usage = $usageMap[$key] ?? ['material_cost' => 0.0, 'usage_count' => 0];
            $resolved[] = $buildStage(
                $name,
                (float) ($stage['weight'] ?? 0),
                (bool) ($stage['completed'] ?? false),
                (float) $usage['material_cost'],
                (int) $usage['usage_count']
            );
        }

        foreach ($usageMap as $key => $usage) {
            if (isset($matchedKeys[$key])) {
                continue;
            }

            $resolved[] = $buildStage(
                $usage['name'],
                0.0,
                $this->status === 'selesai',
                (float) $usage['material_cost'],
                (int) $usage['usage_count']
            );
        }

        return $resolved;
    }

    public static function calculatePhysicalProgress(array $stages): float
    {
        $total = 0.0;
        foreach ($stages as $stage) {
            $total += (float) ($stage['weight'] ?? 0);
        }

        return round(min(100.0, max(0.0, $total)), 2);
    }

    public function getBobotRumahAttribute(): float
    {
        if ($this->status === 'selesai') {
            return 100.0;
        }

        return (float) ($this->physical_progress ?? 0);
    }

    public function getBobotBahanAttribute(): ?float
    {
        $budget = (float) ($this->material_budget ?? 0);
        if ($budget <= 0) {
            return null;
        }

        $used = (float) $this->total_material_cost;

        return round(($used / $budget) * 100, 1);
    }

    public function materialUsages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class);
    }

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_id');
    }

    public function toolUsages(): HasMany
    {
        return $this->hasMany(ToolUsage::class);
    }

    public function hasTransactionHistory(): bool
    {
        return $this->materialUsages()->exists()
            || $this->toolUsages()->exists()
            || MaterialToolRequest::where('house_id', $this->id)->exists()
            || ClusterExpense::query()
                ->where('house_id', $this->id)
                ->orWhereHas('houses', fn ($query) => $query->whereKey($this->id))
                ->exists();
    }

    public function hasOpenRequests(): bool
    {
        return MaterialToolRequest::where('house_id', $this->id)
            ->whereIn('status', ['pending', 'dispatched', 'partially_arrived', 'arrived', 'resolved', 'rejected'])
            ->get()
            ->contains(fn (MaterialToolRequest $request) => $request->blocksHouseCompletion());
    }

    public function scopeEligibleForAllocation(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('status', '!=', 'selesai')
            ->orWhere(fn (Builder $query) => $query
                ->where('status', 'selesai')
                ->where('category', '!=', self::CATEGORY_PUBLIC_WORK)
                ->where('warranty_expires_at', '>', now())));
    }

    public function isUnderWarranty(): bool
    {
        return ! $this->isPublicWork()
            && $this->status === 'selesai'
            && $this->warranty_expires_at
            && $this->warranty_expires_at->isFuture();
    }

    public function canReceiveAllocations(): bool
    {
        return $this->status !== 'selesai' || $this->isUnderWarranty();
    }

    /**
     * Get total material cost for this house.
     */
    public function getTotalMaterialCostAttribute(): float
    {
        return (float) ($this->material_usages_sum_total_cost ?? $this->materialUsages()->whereNull('voided_at')->sum('total_cost'));
    }

    /**
     * Use house_code as the route key name instead of the numeric ID.
     */
    public function getRouteKeyName(): string
    {
        return 'house_code';
    }
}
