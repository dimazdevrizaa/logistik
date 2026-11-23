<?php

namespace Tests\Feature;

use App\Exports\ClusterCostsExport;
use App\Exports\ClusterMaterialLossExport;
use App\Http\Controllers\DashboardController;
use App\Livewire\Logistik\ClusterExpenses;
use App\Livewire\Logistik\Clusters;
use App\Livewire\Logistik\MaterialLog;
use App\Livewire\Logistik\Materials;
use App\Models\Cluster;
use App\Models\House;
use App\Models\InventoryAdjustment;
use App\Models\Material;
use App\Models\MaterialLoss;
use App\Models\MaterialToolRequest;
use App\Models\MaterialUsage;
use App\Models\StockIn;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\ClusterMaterialLossCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MaterialLossTest extends TestCase
{
    use RefreshDatabase;

    private function createBatch(Material $material, float $qty, float $remaining, float $price, string $entryType = 'receipt', ?Warehouse $warehouse = null): StockIn
    {
        return StockIn::create([
            'entry_type' => $entryType,
            'material_id' => $material->id,
            'warehouse_id' => $warehouse?->id ?? $material->warehouse_id,
            'quantity' => $qty,
            'remaining_quantity' => $remaining,
            'unit_price' => $price,
            'total_cost' => round($qty * $price, 2),
            'date' => now()->toDateString(),
            'received_at' => now(),
        ]);
    }

    public function test_can_deduct_lost_material_from_partially_used_batch_and_charge_cluster(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cluster = Cluster::create(['name' => 'Cluster Plafon']);
        $warehouse = Warehouse::firstOrCreate(['name' => 'Gudang Utama']);
        $house = House::factory()->create(['cluster_id' => $cluster->id, 'name' => 'Blok A-01']);

        $material = Material::factory()->create([
            'warehouse_id' => $warehouse->id,
            'code' => 'MAT-GYP-01',
            'name' => 'Papan Gypsum',
            'unit' => 'lembar',
            'unit_price' => 75000,
            'stock' => 2.00,
        ]);

        // 10 delivered, 8 used on house, 2 lost on site
        $batch = $this->createBatch($material, 10, 2, 75000);
        MaterialUsage::create([
            'house_id' => $house->id,
            'material_id' => $material->id,
            'stock_in_id' => $batch->id,
            'user_id' => $admin->id,
            'quantity' => 8,
            'unit_price_at_usage' => 75000,
            'total_cost' => 600000,
            'usage_date' => now()->toDateString(),
            'notes' => 'Pasang plafon',
        ]);

        $this->actingAs($admin);

        Livewire::test(Materials::class)
            ->call('openLossModal', $batch->id)
            ->assertSet('showLossModal', true)
            ->assertViewHas('lossBatchUsed', 8.0)
            ->set('lossQuantity', '2')
            ->set('lossClusterId', (string) $cluster->id)
            ->set('lossDate', now()->toDateString())
            ->set('lossReason', '2 lembar hilang di lokasi setelah pengiriman 10 lembar')
            ->call('saveMaterialLoss')
            ->assertHasNoErrors();

        $this->assertEquals(0.0, (float) $batch->fresh()->remaining_quantity);
        $this->assertEquals(0.0, (float) $material->fresh()->stock);

        $this->assertDatabaseHas('material_losses', [
            'cluster_id' => $cluster->id,
            'material_id' => $material->id,
            'stock_in_id' => $batch->id,
            'quantity' => 2.00,
            'unit_price' => 75000.00,
            'total_cost' => 150000.00,
            'voided_at' => null,
        ]);

        $this->assertDatabaseHas('inventory_adjustments', [
            'adjustable_type' => $batch->getMorphClass(),
            'adjustable_id' => $batch->id,
            'field' => 'lost_stock',
            'before_value' => 2.00,
            'after_value' => 0.00,
            'delta' => -2.00,
        ]);

        Livewire::test(ClusterExpenses::class, ['cluster' => $cluster])
            ->assertViewHas('materialLossSubtotal', 150000.0)
            ->assertViewHas('houseSubtotal', 600000.0)
            ->assertViewHas('clusterTotal', 750000.0)
            ->assertSee('Kerugian Material')
            ->assertSee('Papan Gypsum')
            ->assertSee('Dihitung');
    }

    public function test_works_on_opening_and_transfer_batches_and_respects_pending_reservations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cluster = Cluster::create(['name' => 'Cluster Reservasi']);
        $warehouse = Warehouse::firstOrCreate(['name' => 'Gudang Utama']);
        $house = House::factory()->create(['cluster_id' => $cluster->id]);

        $material = Material::factory()->create([
            'warehouse_id' => $warehouse->id,
            'code' => 'MAT-KAYU-01',
            'name' => 'Kasau 4/6',
            'unit' => 'batang',
            'unit_price' => 45000,
            'stock' => 12.00,
        ]);

        $openingBatch = $this->createBatch($material, 7, 7, 45000, 'opening_balance');
        $transferBatch = $this->createBatch($material, 5, 5, 45000, 'transfer');

        // Reserve 4 units on transferBatch -> only 1 available to lose
        MaterialToolRequest::create([
            'request_code' => 'REQ-LOSS-'.uniqid(),
            'type' => 'material',
            'requester_id' => $admin->id,
            'house_id' => $house->id,
            'material_id' => $material->id,
            'stock_in_id' => $transferBatch->id,
            'source_warehouse_id' => $warehouse->id,
            'quantity' => 4,
            'purpose' => 'Cadangan rangka',
            'status' => 'pending',
        ]);

        $this->actingAs($admin);

        Livewire::test(Materials::class)
            ->call('openLossModal', $openingBatch->id)
            ->set('lossQuantity', '3')
            ->set('lossClusterId', (string) $cluster->id)
            ->set('lossDate', now()->toDateString())
            ->set('lossReason', 'Hilang dari saldo awal')
            ->call('saveMaterialLoss')
            ->assertHasNoErrors();

        $this->assertEquals(4.0, (float) $openingBatch->fresh()->remaining_quantity);

        // Attempt to lose 2 from transferBatch when 4 of 5 are reserved (only 1 free)
        Livewire::test(Materials::class)
            ->call('openLossModal', $transferBatch->id)
            ->set('lossQuantity', '2')
            ->set('lossClusterId', (string) $cluster->id)
            ->set('lossDate', now()->toDateString())
            ->set('lossReason', 'Melebihi stok bebas')
            ->call('saveMaterialLoss')
            ->assertHasErrors(['lossQuantity']);

        $this->assertEquals(5.0, (float) $transferBatch->fresh()->remaining_quantity);

        // Losing the remaining 1 free unit succeeds
        Livewire::test(Materials::class)
            ->call('openLossModal', $transferBatch->id)
            ->set('lossQuantity', '1')
            ->set('lossClusterId', (string) $cluster->id)
            ->set('lossDate', now()->toDateString())
            ->set('lossReason', 'Hilang 1 batang sisa transfer')
            ->call('saveMaterialLoss')
            ->assertHasNoErrors();

        $this->assertEquals(4.0, (float) $transferBatch->fresh()->remaining_quantity);
        $this->assertEquals(8.0, (float) $material->fresh()->stock);
    }

    public function test_most_expensive_batch_rule_applies_across_dates_warehouses_and_clusters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $clusterA = Cluster::create(['name' => 'Cluster Alpha']);
        $clusterB = Cluster::create(['name' => 'Cluster Beta']);
        $wh1 = Warehouse::firstOrCreate(['name' => 'Gudang Satu']);
        $wh2 = Warehouse::firstOrCreate(['name' => 'Gudang Dua']);

        $matWh1 = Material::factory()->create([
            'warehouse_id' => $wh1->id,
            'code' => 'SM-001',
            'name' => 'Semen 50kg',
            'unit' => 'sak',
            'unit_price' => 50000,
            'stock' => 20,
        ]);
        $matWh2 = Material::factory()->create([
            'warehouse_id' => $wh2->id,
            'code' => 'SM-001',
            'name' => 'Semen 50kg',
            'unit' => 'sak',
            'unit_price' => 80000,
            'stock' => 20,
        ]);

        // Cluster A losses:
        // Batch 1 (Wh1): 2 x 50.000 = 100.000 on Monday
        // Batch 2 (Wh2, same material code): 3 x 80.000 = 240.000 on Friday -> WINNER for Cluster A
        // Cluster B loss: Batch 3 (Wh1): 1 x 50.000 = 50.000 -> independent cluster
        $batch1 = $this->createBatch($matWh1, 10, 10, 50000, 'receipt', $wh1);
        $batch2 = $this->createBatch($matWh2, 10, 10, 80000, 'receipt', $wh2);
        $batch3 = $this->createBatch($matWh1, 10, 10, 50000, 'receipt', $wh1);

        $this->actingAs($admin);

        $date1 = now()->startOfYear()->addDays(5)->toDateString();
        $date2 = now()->startOfYear()->addDays(12)->toDateString();

        ClusterMaterialLossCalculator::record($batch1, $clusterA, 2, $date1, 'Batch 1 hilang Senin', $admin);
        ClusterMaterialLossCalculator::record($batch2, $clusterA, 3, $date2, 'Batch 2 hilang Jumat', $admin);
        ClusterMaterialLossCalculator::record($batch3, $clusterB, 1, $date2, 'Batch 3 hilang Cluster B', $admin);

        // Both batches deducted cleanly from stock
        $this->assertEquals(8.0, (float) $batch1->fresh()->remaining_quantity);
        $this->assertEquals(7.0, (float) $batch2->fresh()->remaining_quantity);
        $this->assertEquals(9.0, (float) $batch3->fresh()->remaining_quantity);
        $this->assertEquals(17.0, (float) $matWh1->fresh()->stock); // 20 - 2 - 1
        $this->assertEquals(17.0, (float) $matWh2->fresh()->stock); // 20 - 3

        // Cluster A counts ONLY 240.000 (Batch 2), Cluster B counts 50.000 (Batch 3)
        $rowsA = ClusterMaterialLossCalculator::rowsForCluster($clusterA->id);
        $this->assertSame(240000.0, $rowsA['total']);
        $lossOnBatch1 = $rowsA['rows']->firstWhere('stock_in_id', $batch1->id);
        $lossOnBatch2 = $rowsA['rows']->firstWhere('stock_in_id', $batch2->id);
        $this->assertFalse($lossOnBatch1->is_counted);
        $this->assertTrue($lossOnBatch2->is_counted);

        $rowsB = ClusterMaterialLossCalculator::rowsForCluster($clusterB->id);
        $this->assertSame(50000.0, $rowsB['total']);

        // Recording another loss on Batch 1 in Cluster A accumulates Batch 1 (100k + 200k = 300k > 240k -> Batch 1 becomes winner!)
        ClusterMaterialLossCalculator::record($batch1, $clusterA, 4, $date2, 'Batch 1 hilang tambahan 4 sak', $admin);
        $this->assertEquals(4.0, (float) $batch1->fresh()->remaining_quantity);
        $rowsAAfter = ClusterMaterialLossCalculator::rowsForCluster($clusterA->id);
        $this->assertSame(300000.0, $rowsAAfter['total']);
        $this->assertTrue($rowsAAfter['rows']->firstWhere('stock_in_id', $batch1->id)->is_counted);
        $this->assertFalse($rowsAAfter['rows']->firstWhere('stock_in_id', $batch2->id)->is_counted);
    }

    public function test_voiding_winning_loss_restores_stock_and_promotes_next_most_expensive_batch(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cluster = Cluster::create(['name' => 'Cluster Void']);
        $warehouse = Warehouse::firstOrCreate(['name' => 'Gudang Utama']);
        $material = Material::factory()->create([
            'warehouse_id' => $warehouse->id,
            'code' => 'MAT-BES-01',
            'name' => 'Besi Polos 10mm',
            'unit' => 'batang',
            'unit_price' => 60000,
            'stock' => 20,
        ]);

        $cheapBatch = $this->createBatch($material, 10, 10, 60000);
        $expensiveBatch = $this->createBatch($material, 10, 10, 90000);

        $this->actingAs($admin);
        $cheapLoss = ClusterMaterialLossCalculator::record($cheapBatch, $cluster, 2, now()->toDateString(), 'Batch murah hilang', $admin);
        $expensiveLoss = ClusterMaterialLossCalculator::record($expensiveBatch, $cluster, 2, now()->toDateString(), 'Batch mahal hilang', $admin);

        $this->assertSame(180000.0, ClusterMaterialLossCalculator::rowsForCluster($cluster->id)['total']);
        $this->assertEquals(16.0, (float) $material->fresh()->stock);

        // Void winning expensive batch via ClusterExpenses
        Livewire::test(ClusterExpenses::class, ['cluster' => $cluster])
            ->call('confirmVoidLoss', $expensiveLoss->id)
            ->assertSet('showVoidLossModal', true)
            ->call('executeVoidLoss')
            ->assertHasNoErrors();

        $this->assertNotNull($expensiveLoss->fresh()->voided_at);
        $this->assertEquals(10.0, (float) $expensiveBatch->fresh()->remaining_quantity);
        $this->assertEquals(18.0, (float) $material->fresh()->stock);
        $this->assertDatabaseHas('inventory_adjustments', [
            'adjustable_type' => $expensiveBatch->getMorphClass(),
            'adjustable_id' => $expensiveBatch->id,
            'field' => 'lost_stock_voided',
            'delta' => 2.00,
        ]);

        // Cheap batch (120.000) automatically becomes the counted batch
        $after = ClusterMaterialLossCalculator::rowsForCluster($cluster->id);
        $this->assertSame(120000.0, $after['total']);
        $this->assertTrue($after['rows']->firstWhere('id', $cheapLoss->id)->is_counted);
    }

    public function test_role_and_scope_permissions_are_enforced(): void
    {
        $clusterA = Cluster::create(['name' => 'Cluster A']);
        $clusterB = Cluster::create(['name' => 'Cluster B']);
        $wh1 = Warehouse::firstOrCreate(['name' => 'Gudang 1']);
        $wh2 = Warehouse::firstOrCreate(['name' => 'Gudang 2']);

        $matWh1 = Material::factory()->create(['warehouse_id' => $wh1->id, 'stock' => 10, 'unit_price' => 50000]);
        $matWh2 = Material::factory()->create(['warehouse_id' => $wh2->id, 'stock' => 10, 'unit_price' => 50000]);
        $batchWh1 = $this->createBatch($matWh1, 10, 10, 50000, 'receipt', $wh1);
        $batchWh2 = $this->createBatch($matWh2, 10, 10, 50000, 'receipt', $wh2);

        $pengawas = User::factory()->create(['role' => 'pengawas', 'cluster_id' => $clusterA->id, 'warehouse_id' => $wh1->id]);
        $keuangan = User::factory()->create(['role' => 'keuangan']);
        $logistikA = User::factory()->create(['role' => 'logistik', 'cluster_id' => $clusterA->id, 'warehouse_id' => $wh1->id]);

        // Pengawas & Keuangan blocked from recording losses
        foreach ([$pengawas, $keuangan] as $roleUser) {
            $this->actingAs($roleUser);
            Livewire::test(Materials::class)
                ->call('openLossModal', $batchWh1->id)
                ->assertForbidden();
        }

        // Scoped Logistik cannot open loss modal on unassigned Warehouse 2
        $this->actingAs($logistikA);
        Livewire::test(Materials::class)
            ->call('openLossModal', $batchWh2->id)
            ->assertForbidden();

        // Scoped Logistik CAN record loss on Warehouse 1, and it forces their assigned Cluster A even if tampered
        Livewire::test(Materials::class)
            ->call('openLossModal', $batchWh1->id)
            ->set('lossClusterId', (string) $clusterB->id)
            ->set('lossQuantity', '2')
            ->set('lossDate', now()->toDateString())
            ->set('lossReason', 'Hilang oleh logistik A')
            ->call('saveMaterialLoss')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('material_losses', [
            'stock_in_id' => $batchWh1->id,
            'cluster_id' => $clusterA->id,
            'quantity' => 2.00,
        ]);

        // Pengawas cannot void loss from ClusterExpenses
        $loss = MaterialLoss::where('stock_in_id', $batchWh1->id)->firstOrFail();
        $this->actingAs($pengawas);
        Livewire::test(ClusterExpenses::class, ['cluster' => $clusterA])
            ->call('confirmVoidLoss', $loss->id)
            ->assertForbidden();
    }

    public function test_clusters_matrix_dashboard_material_log_and_excel_export_integrate_losses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $clusterBig = Cluster::create(['name' => 'Cluster Rugi Besar']);
        $clusterSmall = Cluster::create(['name' => 'Cluster Rugi Kecil']);
        $wh = Warehouse::firstOrCreate(['name' => 'Gudang Utama']);
        $houseBig = House::factory()->create(['cluster_id' => $clusterBig->id, 'name' => 'Blok Big-01']);

        $material = Material::factory()->create([
            'warehouse_id' => $wh->id,
            'code' => 'MAT-CAT-01',
            'name' => 'Cat Tembok 25kg',
            'unit' => 'pail',
            'unit_price' => 200000,
            'stock' => 20,
        ]);

        $batch1 = $this->createBatch($material, 10, 10, 200000);
        $batch2 = $this->createBatch($material, 10, 10, 300000);

        $lossDate = now()->format('Y-m-d');
        $monthNum = (int) now()->format('n');

        $this->actingAs($admin);
        $loss1 = ClusterMaterialLossCalculator::record($batch1, $clusterBig, 1, $lossDate, 'Hilang batch 1', $admin); // 200k (cheaper)
        $loss2 = ClusterMaterialLossCalculator::record($batch2, $clusterBig, 2, $lossDate, 'Hilang batch 2', $admin); // 600k (winner)
        ClusterMaterialLossCalculator::record($batch1, $clusterSmall, 1, $lossDate, 'Hilang batch 1 small', $admin); // 200k

        // MaterialLog guards: cannot cancel receipt with active loss, cannot reduce below lost qty, cannot change warehouse, and price update resyncs MaterialLoss
        $logComponent = Livewire::test(MaterialLog::class)
            ->call('openReceiptCancel', $batch2->id)
            ->set('receiptCancelReason', 'Coba batalkan')
            ->call('cancelReceipt')
            ->assertHasErrors(['receiptCancelReason']);

        $logComponent->call('openReceiptEditor', $batch2->id)
            ->set('receiptQuantity', '1') // < 2 lost
            ->set('receiptReason', 'Kurangi di bawah hilang')
            ->call('saveReceiptCorrection')
            ->assertHasErrors(['receiptCorrection']);

        // Increase batch2 unit_price 300k -> 350k -> loss2 updates to 700k
        $logComponent->call('openReceiptEditor', $batch2->id)
            ->set('receiptQuantity', '10')
            ->set('receiptUnitPrice', '350000')
            ->set('receiptReason', 'Revisi harga nota supplier')
            ->call('saveReceiptCorrection')
            ->assertHasNoErrors();

        $this->assertEquals(700000.0, (float) $loss2->fresh()->total_cost);
        $this->assertEquals(350000.0, (float) $loss2->fresh()->unit_price);

        // Clusters::render() & MySQL sorting (all_time_desc, year_total_desc, month_X_desc)
        Livewire::test(Clusters::class)
            ->set('isCostPage', true)
            ->set('sort', 'all_time_desc')
            ->assertViewHas('clusters', fn ($paginator) => $paginator->first()->id === $clusterBig->id
                && (float) $paginator->first()->all_time_total === 700000.0
                && (float) $paginator->first()->year_total === 700000.0)
            ->set('sort', 'year_total_desc')
            ->set('sort', 'month_'.$monthNum.'_desc')
            ->assertViewHas('totalSpent', 900000.0)
            ->call('confirmDelete', $clusterBig->id)
            ->assertHasErrors(['delete']);

        // Delete blocker even after houses removed: cannot delete clusterSmall which has no houses, only materialLosses
        Livewire::test(Clusters::class)
            ->call('confirmDelete', $clusterSmall->id)
            ->assertHasErrors(['delete']);

        // DashboardController includes loss_cost and adds to total_cost
        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertOk();
        $summary = $dashboardResponse->viewData('clusters_summary');
        $bigRow = $summary->firstWhere('id', $clusterBig->id);
        $this->assertSame(700000.0, (float) $bigRow->loss_cost);
        $this->assertSame(700000.0, (float) $bigRow->total_cost);

        // Excel Export (ClusterCostsExport + ClusterMaterialLossExport)
        $binary = \Maatwebsite\Excel\Facades\Excel::raw(new ClusterCostsExport($clusterBig), \Maatwebsite\Excel\Excel::XLSX);
        $tmpPath = tempnam(sys_get_temp_dir(), 'loss_export_').'.xlsx';
        file_put_contents($tmpPath, $binary);

        $spreadsheet = IOFactory::load($tmpPath);
        $sheet = $spreadsheet->getSheetByName('Kerugian Material');
        $this->assertNotNull($sheet);
        $this->assertSame('Dihitung', $sheet->getCell('K7')->getValue());
        $this->assertSame(700000.0, (float) $sheet->getCell('L7')->getValue());
        $this->assertSame('Tidak dihitung (batch lebih murah)', $sheet->getCell('K8')->getValue());
        $this->assertSame(0.0, (float) $sheet->getCell('L8')->getValue());
        $this->assertSame('TOTAL DIHITUNG:', $sheet->getCell('K9')->getValue());
        $this->assertSame(700000.0, (float) $sheet->getCell('L9')->getCalculatedValue());
        @unlink($tmpPath);
    }
}
