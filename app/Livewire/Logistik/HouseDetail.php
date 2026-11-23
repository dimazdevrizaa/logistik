<?php

namespace App\Livewire\Logistik;

use App\Models\Cluster;
use App\Models\House;
use App\Models\ClusterExpense;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\Tool;
use App\Models\ToolUsage;
use App\Models\User;
use App\Traits\WithTableSorting;
use App\Exports\HouseExport;
use App\Exports\MaterialUsageExport;
use App\Exports\ToolUsageExport;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Component;
use Livewire\WithPagination;

class HouseDetail extends Component
{
    use WithPagination, WithTableSorting;

    public House $house;

    // View state
    public $activeTab = 'material'; // material or tool
    public $sort = 'date_desc';
    public string $search = '';

    public string $vendorServiceSearch = '';

    public string $vendorRentalSearch = '';

    // Budget modal (Logistik / Admin)
    public bool $showBudgetModal = false;
    public $budgetAmount = '';
    public $copyBudgetHouseId = '';

    // Inline stage add (Pengawas / Admin)
    public string $newStageName = '';

    // Edit house modal
    public bool $showEditModal = false;
    public string $editName = '';
    public string $editType = '';
    public string $editMandorName = '';
    public ?int $editClusterId = null;
    public string $editStartDate = '';
    public string $editTargetEndDate = '';
    public string $editMaterialBudget = '';

    public function mount(House $house)
    {
        $user = auth()->user();
        abort_unless($user && $house->isAccessibleBy($user), 403);
        $this->house = $house;
    }

    public function updatingActiveTab()
    {
        $this->sort = 'date_desc';
        $this->resetPage('materialPage');
        $this->resetPage('toolPage');
        $this->resetPage('warrantyMaterialPage');
        $this->resetPage('warrantyToolPage');
    }

    public function updatedActiveTab(): void
    {
        $this->normalizePublicWorkWarrantyTab();
    }

    private function normalizePublicWorkWarrantyTab(): void
    {
        if ($this->house->isPublicWork() && str_starts_with((string) $this->activeTab, 'warranty-')) {
            $this->activeTab = str_replace('warranty-', '', (string) $this->activeTab);
        }
    }

    public function updatingSearch()
    {
        $this->resetPage('materialPage');
        $this->resetPage('toolPage');
        $this->resetPage('warrantyMaterialPage');
        $this->resetPage('warrantyToolPage');
    }

    public function updatingVendorServiceSearch(): void
    {
        $this->resetPage('vendorServicePage');
    }

    public function updatingVendorRentalSearch(): void
    {
        $this->resetPage('vendorRentalPage');
    }

    protected function sortableColumns(): array
    {
        if (str_contains($this->activeTab, 'tool')) {
            return [
                'date' => 'tool_usages.checkout_date',
                'tool' => fn ($query, $direction) => $query->orderBy(
                    Tool::select('name')->whereColumn('tools.id', 'tool_usages.tool_id'),
                    $direction
                ),
                'quantity' => 'tool_usages.quantity',
                'status' => 'tool_usages.return_date',
                'user' => fn ($query, $direction) => $query->orderBy(
                    User::select('name')->whereColumn('users.id', 'tool_usages.user_id'),
                    $direction
                ),
            ];
        }

        return [
            'date' => 'material_usages.usage_date',
            'notes' => 'material_usages.notes',
            'code' => fn ($query, $direction) => $query->orderBy(
                Material::select('code')->whereColumn('materials.id', 'material_usages.material_id'),
                $direction
            ),
            'material' => fn ($query, $direction) => $query->orderBy(
                Material::select('name')->whereColumn('materials.id', 'material_usages.material_id'),
                $direction
            ),
            'quantity' => 'material_usages.quantity',
            'unit' => fn ($query, $direction) => $query->orderBy(
                Material::select('unit')->whereColumn('materials.id', 'material_usages.material_id'),
                $direction
            ),
            'unit_price' => 'material_usages.unit_price_at_usage',
            'total' => 'material_usages.total_cost',
            'user' => fn ($query, $direction) => $query->orderBy(
                User::select('name')->whereColumn('users.id', 'material_usages.user_id'),
                $direction
            ),
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $this->house = House::forUser($user)->findOrFail($this->house->id);
        $isPublicWork = $this->house->isPublicWork();
        $this->normalizePublicWorkWarrantyTab();
        $materialUsages = null;
        $toolUsages = null;

        $materialCount = $this->house->materialUsages()
            ->whereNull('voided_at')
            ->when(! $isPublicWork, fn ($query) => $query->where('is_warranty', false))
            ->count();
        $warrantyMaterialCount = $isPublicWork
            ? 0
            : $this->house->materialUsages()->whereNull('voided_at')->where('is_warranty', true)->count();
        $warrantyMaterialCost = $isPublicWork
            ? 0.0
            : (float) $this->house->materialUsages()
                ->whereNull('voided_at')
                ->where('is_warranty', true)
                ->sum('total_cost');
        $toolCount = $this->house->toolUsages()
            ->whereNull('voided_at')
            ->when(! $isPublicWork, fn ($query) => $query->where('is_warranty', false))
            ->count();
        $warrantyToolCount = $isPublicWork
            ? 0
            : $this->house->toolUsages()->whereNull('voided_at')->where('is_warranty', true)->count();
        $vendorServiceQuery = ClusterExpense::query()
            ->with(['house:id,name,house_code', 'houses:id,name,house_code', 'createdBy:id,name'])
            ->where('type', 'vendor_service')
            ->where(fn ($query) => $query->where('house_id', $this->house->id)
                ->orWhereHas('houses', fn ($houses) => $houses->whereKey($this->house->id)));
        $vendorServiceCount = (clone $vendorServiceQuery)->count();
        $vendorServiceExpenses = $vendorServiceQuery
            ->when(trim($this->vendorServiceSearch) !== '', function ($query) {
                $search = '%'.trim($this->vendorServiceSearch).'%';
                $query->where(fn ($query) => $query
                    ->where('description', 'like', $search)
                    ->orWhere('vendor', 'like', $search)
                    ->orWhere('notes', 'like', $search));
            })
            ->orderByDesc('start_date')->orderByDesc('id')
            ->paginate(10, ['*'], 'vendorServicePage');
        $vendorRentalQuery = ClusterExpense::query()
            ->with(['house:id,name,house_code', 'houses:id,name,house_code', 'createdBy:id,name'])
            ->whereIn('type', ['rental', 'rental_extension'])
            ->where(fn ($query) => $query->where('house_id', $this->house->id)
                ->orWhereHas('houses', fn ($houses) => $houses->whereKey($this->house->id)));
        $vendorRentalCount = (clone $vendorRentalQuery)->count();
        $vendorRentalExpenses = $vendorRentalQuery
            ->when(trim($this->vendorRentalSearch) !== '', function ($query) {
                $search = '%'.trim($this->vendorRentalSearch).'%';
                $query->where(fn ($query) => $query
                    ->where('description', 'like', $search)
                    ->orWhere('vendor', 'like', $search)
                    ->orWhere('notes', 'like', $search));
            })
            ->orderByDesc('start_date')->orderByDesc('id')
            ->paginate(10, ['*'], 'vendorRentalPage');

        if (in_array($this->activeTab, ['material', 'warranty-material'], true)) {
            $isWarranty = ! $isPublicWork && str_starts_with($this->activeTab, 'warranty-');
            $materialUsages = MaterialUsage::with(['material', 'user'])
                ->where('house_id', $this->house->id)
                ->whereNull('voided_at')
                ->when(! $isPublicWork, fn ($query) => $query->where('is_warranty', $isWarranty))
                ->when(trim($this->search) !== '', function ($query) {
                    $search = '%' . trim($this->search) . '%';
                    $query->where(fn ($query) => $query
                        ->where('notes', 'like', $search)
                        ->orWhereHas('material', fn ($material) => $material
                            ->where('name', 'like', $search)
                            ->orWhere('code', 'like', $search)
                            ->orWhere('unit', 'like', $search))
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $search)));
                })
                ->tap(fn ($query) => $this->applyTableSort($query))
                ->orderByDesc('id')
                ->paginate(15, ['*'], $isWarranty ? 'warrantyMaterialPage' : 'materialPage');
        } elseif (in_array($this->activeTab, ['tool', 'warranty-tool'], true)) {
            $isWarranty = ! $isPublicWork && str_starts_with($this->activeTab, 'warranty-');
            $toolUsages = ToolUsage::with(['tool', 'user'])
                ->where('house_id', $this->house->id)
                ->whereNull('voided_at')
                ->when(! $isPublicWork, fn ($query) => $query->where('is_warranty', $isWarranty))
                ->when(trim($this->search) !== '', function ($query) {
                    $search = '%' . trim($this->search) . '%';
                    $query->where(function ($query) use ($search) {
                        $query->where('notes', 'like', $search)
                            ->orWhereHas('tool', fn ($tool) => $tool
                                ->where('name', 'like', $search)
                                ->orWhere('code', 'like', $search))
                            ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $search));

                        $normalizedSearch = mb_strtolower(trim($this->search));
                        if ($normalizedSearch === 'dipinjam') {
                            $query->orWhereNull('return_date');
                        }
                        if (in_array($normalizedSearch, ['dikembalikan', 'kembali'], true)) {
                            $query->orWhereNotNull('return_date');
                        }
                    });
                })
                ->tap(fn ($query) => $this->applyTableSort($query))
                ->orderByDesc('id')
                ->paginate(15, ['*'], $isWarranty ? 'warrantyToolPage' : 'toolPage');
        }

        $user = auth()->user();
        $otherHouses = $this->showBudgetModal
            ? House::forUser($user)
                ->where('id', '!=', $this->house->id)
                ->where('category', $this->house->category)
                ->orderBy('name')
                ->get(['id', 'name', 'house_code', 'material_budget'])
            : collect();

        return view('livewire.logistik.house-detail', [
            'materialUsages' => $materialUsages,
            'toolUsages' => $toolUsages,
            'materialCount' => $materialCount,
            'warrantyMaterialCount' => $warrantyMaterialCount,
            'warrantyMaterialCost' => $warrantyMaterialCost,
            'toolCount' => $toolCount,
            'warrantyToolCount' => $warrantyToolCount,
            'vendorServiceCount' => $vendorServiceCount,
            'vendorServiceExpenses' => $vendorServiceExpenses,
            'vendorRentalCount' => $vendorRentalCount,
            'vendorRentalExpenses' => $vendorRentalExpenses,
            'otherHouses' => $otherHouses,
        ])->layout('layouts.app', ['title' => ($this->house->isPublicWork() ? 'Detail Pekerjaan Umum: ' : 'Detail Rumah: ') . $this->house->name]);
    }

    public function openBudgetModal(): void
    {
        abort_if($this->house->isPublicWork(), 403);
        abort_unless(in_array(auth()->user()->role, ['admin', 'logistik', 'pengawas'], true), 403);
        $this->budgetAmount = $this->house->material_budget ? number_format((float) $this->house->material_budget, 0, ',', '.') : '';
        $this->copyBudgetHouseId = '';
        $this->resetValidation('budgetAmount');
        $this->showBudgetModal = true;
    }

    public function updatedCopyBudgetHouseId($value): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'logistik', 'pengawas'], true), 403);
        if ($value && ($source = House::forUser(auth()->user())->find($value))) {
            $this->budgetAmount = $source->material_budget ? number_format((float) $source->material_budget, 0, ',', '.') : '';
        }
    }

    public function saveMaterialBudget(): void
    {
        abort_if($this->house->isPublicWork(), 403);
        abort_unless(in_array(auth()->user()->role, ['admin', 'logistik', 'pengawas'], true), 403);
        $this->budgetAmount = str_replace(',', '.', str_replace('.', '', trim((string) $this->budgetAmount)));
        $this->validate([
            'budgetAmount' => 'nullable|numeric|min:0|max:999999999999',
        ], [
            'budgetAmount.numeric' => 'Anggaran material harus berupa angka valid.',
            'budgetAmount.min' => 'Anggaran material tidak boleh kurang dari 0.',
        ]);

        $budget = $this->budgetAmount !== '' && $this->budgetAmount !== null ? (float) $this->budgetAmount : null;
        $this->house->update(['material_budget' => $budget]);
        $this->showBudgetModal = false;
        session()->flash('success', 'Anggaran material (RAP) berhasil disimpan.');
    }

    public function updateStageWeight(int $index, mixed $weight): void
    {
        abort_if($this->house->isPublicWork(), 403);
        abort_unless(in_array(auth()->user()->role, ['admin', 'pengawas'], true), 403);
        if ($this->house->status === 'selesai') {
            return;
        }

        $this->resetValidation('stageWeight');
        $raw = trim((string) $weight);
        $numericWeight = $raw === '' ? 0.0 : round(max(0.0, (float) str_replace(',', '.', $raw)), 2);

        $stages = $this->house->resolvedProgressStages();
        if (! isset($stages[$index])) {
            return;
        }

        $stages[$index]['weight'] = $numericWeight;
        $stages[$index]['completed'] = $numericWeight > 0;

        $totalWeight = (float) array_sum(array_column($stages, 'weight'));
        if ($totalWeight > 100.01) {
            $this->addError('stageWeight', 'Total bobot fisik tidak boleh melebihi 100% (total: '.number_format($totalWeight, 1, ',', '.').'%).');
            return;
        }

        $this->persistStages($stages);
    }

    public function saveStages(): void
    {
        abort_if($this->house->isPublicWork(), 403);
        abort_unless(in_array(auth()->user()->role, ['admin', 'pengawas'], true), 403);
        if ($this->house->status === 'selesai') {
            return;
        }

        $this->newStageName = trim($this->newStageName);

        $this->validate([
            'newStageName' => 'required|string|max:150',
        ], [
            'newStageName.required' => 'Nama tahapan pekerjaan wajib diisi.',
            'newStageName.max' => 'Nama tahapan maksimal 150 karakter.',
        ]);

        $stages = $this->house->resolvedProgressStages();
        foreach ($stages as $stage) {
            if (mb_strtolower(trim((string) ($stage['name'] ?? ''))) === mb_strtolower($this->newStageName)) {
                $this->addError('newStageName', 'Tahapan pekerjaan ini sudah ada pada rumah ini.');
                return;
            }
        }

        $stages[] = [
            'name' => $this->newStageName,
            'weight' => 0.0,
            'completed' => false,
        ];

        $this->persistStages($stages);

        $this->newStageName = '';
        session()->flash('success', 'Tahapan pekerjaan berhasil ditambahkan.');
    }

    private function persistStages(array $stages): void
    {
        $persisted = array_values(array_map(fn (array $stage) => [
            'name' => trim((string) ($stage['name'] ?? '')),
            'weight' => round(max(0.0, (float) ($stage['weight'] ?? 0)), 2),
            'completed' => (bool) ($stage['completed'] ?? false),
        ], $stages));

        $progress = House::calculatePhysicalProgress($persisted);
        $this->house->update([
            'progress_stages' => $persisted,
            'physical_progress' => $progress,
        ]);
        $this->house->refresh();
    }

    public function exportExcel()
    {
        // Only roles with house-wide access or the assigned-cluster logistics user can export.
        if (!in_array(auth()->user()->role, ['admin', 'logistik', 'pengawas'])) {
            return;
        }

        $export = new HouseExport($this->house->id);
        $filename = 'laporan-proyek-' . ($this->house->house_code ?: 'rumah') . '-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($export) {
            echo Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
        }, $filename);
    }

    public function openEditModal(): void
    {
        $user = auth()->user();
        abort_unless($user && $this->house->isAccessibleBy($user), 403);

        $this->editName = $this->house->name;
        $this->editType = $this->house->type ?? '';
        $this->editMandorName = $this->house->mandor_name ?? '';
        $this->editClusterId = $this->house->cluster_id;
        $this->editStartDate = $this->house->start_date?->format('Y-m-d') ?? '';
        $this->editTargetEndDate = $this->house->target_end_date?->format('Y-m-d') ?? '';
        $this->editMaterialBudget = $this->house->material_budget !== null ? number_format((float) $this->house->material_budget, 0, ',', '.') : '';

        $this->resetValidation();
        $this->showEditModal = true;
    }

    public function saveHouse(): void
    {
        $user = auth()->user();
        abort_unless($user && $this->house->isAccessibleBy($user), 403);

        $rules = [
            'editName' => 'required|string|max:255',
            'editMandorName' => 'nullable|string|max:255',
            'editStartDate' => 'nullable|date',
        ];

        if (! $this->house->isPublicWork()) {
            $rules['editType'] = 'required|string|max:100';
            $rules['editTargetEndDate'] = 'nullable|date|after_or_equal:editStartDate';
            if (in_array($user->role, ['admin', 'logistik', 'pengawas'], true)) {
                $this->editMaterialBudget = str_replace(',', '.', str_replace('.', '', trim((string) $this->editMaterialBudget)));
                $rules['editMaterialBudget'] = 'nullable|numeric|min:0|max:999999999999';
            }
        }

        if ($this->canPickCluster()) {
            $rules['editClusterId'] = $this->house->isPublicWork()
                ? 'required|exists:clusters,id'
                : 'nullable|exists:clusters,id';
        }

        $this->validate($rules, [], [
            'editName' => $this->house->isPublicWork() ? 'nama pekerjaan' : 'nama / blok rumah',
            'editType' => 'tipe unit',
            'editMandorName' => 'nama mandor',
            'editStartDate' => 'tanggal mulai',
            'editTargetEndDate' => 'target selesai',
            'editMaterialBudget' => 'anggaran material',
            'editClusterId' => 'cluster',
        ]);

        $data = [
            'name' => $this->editName,
            'mandor_name' => trim((string) $this->editMandorName) ?: null,
            'start_date' => $this->editStartDate ?: null,
        ];

        if (! $this->house->isPublicWork()) {
            $data['type'] = $this->editType;
            $data['target_end_date'] = $this->editTargetEndDate ?: null;
            if (in_array($user->role, ['admin', 'logistik', 'pengawas'], true)) {
                $data['material_budget'] = ($this->editMaterialBudget !== '' && $this->editMaterialBudget !== null)
                    ? (float) $this->editMaterialBudget
                    : null;
            }
        }

        if ($this->canPickCluster()) {
            $data['cluster_id'] = $this->editClusterId ?: null;
        }

        $this->house->update($data);
        $this->house->refresh();
        $this->showEditModal = false;
        session()->flash('success', ($this->house->isPublicWork() ? 'Pekerjaan umum' : 'Rumah').' berhasil diperbarui.');
    }

    public function canPickCluster(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->canAccessAllClusters() || count($user->assignedClusterIds()) > 1));
    }

    public function availableClusters()
    {
        $user = auth()->user();
        if (! $user) {
            return collect();
        }
        if ($user->canAccessAllClusters()) {
            return Cluster::orderBy('name')->get();
        }

        return Cluster::whereIn('id', $user->assignedClusterIds())->orderBy('name')->get();
    }
}
