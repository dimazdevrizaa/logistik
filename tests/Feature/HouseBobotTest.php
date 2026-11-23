<?php

namespace Tests\Feature;

use App\Livewire\Logistik\HouseDetail;
use App\Livewire\Logistik\HouseFinish;
use App\Livewire\Logistik\Houses;
use App\Models\Category;
use App\Models\Cluster;
use App\Models\House;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\StockIn;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\MaterialAllocationRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HouseBobotTest extends TestCase
{
    use RefreshDatabase;

    public function test_material_allocations_sync_stages_and_pengawas_can_update_stage_weights(): void
    {
        $warehouse = Warehouse::firstOrCreate(['name' => 'Gudang Test Bobot']);
        $cluster = Cluster::create(['name' => 'Cluster Sakura']);
        $admin = User::factory()->create(['role' => 'admin']);
        $pengawas = User::factory()->create(['role' => 'pengawas', 'cluster_id' => $cluster->id]);
        $logistik = User::factory()->create(['role' => 'logistik', 'cluster_id' => $cluster->id, 'warehouse_id' => $warehouse->id]);
        $category = Category::factory()->material()->create();

        $this->actingAs($admin);

        // Create residential house with empty initial stages
        Livewire::test(Houses::class)
            ->call('create')
            ->set('name', 'Blok S-01')
            ->set('type', 'Tipe 36')
            ->set('cluster_id', (string) $cluster->id)
            ->set('status', 'pembangunan')
            ->set('material_budget', 10000000)
            ->call('save')
            ->assertHasNoErrors();

        $house = House::where('name', 'Blok S-01')->firstOrFail();
        $this->assertCount(0, $house->resolvedProgressStages());
        $this->assertEquals(0.0, $house->bobot_rumah);
        $this->assertEquals(10000000, $house->material_budget);

        $material = Material::factory()->create([
            'warehouse_id' => $warehouse->id,
            'category_id' => $category->id,
            'stock' => 100,
            'unit_price' => 100000,
        ]);
        $batch = StockIn::create([
            'material_id' => $material->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $logistik->id,
            'quantity' => 100,
            'remaining_quantity' => 100,
            'unit_price' => 100000,
            'total_cost' => 10000000,
            'date' => now()->toDateString(),
            'entry_type' => 'receipt',
        ]);

        // Allocating material registers Peruntukan into Tahapan Pekerjaan and computes cost & bobot_bahan
        $this->actingAs($logistik);
        MaterialAllocationRecorder::allocate([$house->id], $material->id, $batch->id, 15, 'Pemasangan Pondasi', actor: $logistik);
        MaterialAllocationRecorder::allocate([$house->id], $material->id, $batch->id, 25, 'Pengecoran sloof dan kolom', actor: $logistik);

        $stages = $house->fresh()->resolvedProgressStages();
        $this->assertCount(2, $stages);
        $this->assertSame('Pemasangan Pondasi', $stages[0]['name']);
        $this->assertEquals(1500000.0, $stages[0]['material_cost']);
        $this->assertSame(1, $stages[0]['usage_count']);
        $this->assertEquals(15.0, $stages[0]['bobot_bahan']);
        $this->assertSame('Pengecoran sloof dan kolom', $stages[1]['name']);
        $this->assertEquals(2500000.0, $stages[1]['material_cost']);
        $this->assertEquals(25.0, $stages[1]['bobot_bahan']);

        // Pengawas manually inputs physical weights (%) and toggles stage completion
        $this->actingAs($pengawas);
        Livewire::test(HouseDetail::class, ['house' => $house->fresh()])
            ->call('updateStageWeight', 0, 15)
            ->call('updateStageWeight', 1, 20)
            ->assertHasNoErrors();

        $house->refresh();
        $this->assertEquals(35.0, $house->physical_progress);
        $this->assertEquals(35.0, $house->bobot_rumah);

        Livewire::test(HouseDetail::class, ['house' => $house])
            ->call('updateStageWeight', 0, 0);

        $this->assertEquals(20.0, $house->fresh()->bobot_rumah);

        // Pengawas editing house on Houses list can update formatted material_budget
        $this->actingAs($pengawas);
        Livewire::test(Houses::class)
            ->call('edit', $house->id)
            ->assertSet('material_budget', '10.000.000')
            ->set('material_budget', '15.000.000')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertEquals(15000000.0, $house->fresh()->material_budget);

        // Logistik cannot update stage weight or add stages (forbidden 403)
        $this->actingAs($logistik);
        Livewire::test(HouseDetail::class, ['house' => $house])
            ->call('updateStageWeight', 0, 10)
            ->assertForbidden();
        Livewire::test(HouseDetail::class, ['house' => $house])
            ->set('newStageName', 'Tahap Ilegal Logistik')
            ->call('saveStages')
            ->assertForbidden();
    }

    public function test_pengawas_can_add_stages_and_weights_cannot_exceed_100_percent(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Merapi']);
        $pengawas = User::factory()->create(['role' => 'pengawas', 'cluster_id' => $cluster->id]);
        $house = House::factory()->create([
            'cluster_id' => $cluster->id,
            'status' => 'pembangunan',
            'category' => House::CATEGORY_HOUSE,
        ]);

        $this->actingAs($pengawas);

        // Add two stages directly via inline form
        Livewire::test(HouseDetail::class, ['house' => $house])
            ->set('newStageName', 'Pondasi & Struktur')
            ->call('saveStages')
            ->assertHasNoErrors();

        Livewire::test(HouseDetail::class, ['house' => $house->fresh()])
            ->set('newStageName', 'Dinding & Atap')
            ->call('saveStages')
            ->assertHasNoErrors();

        // Duplicate stage name is rejected
        Livewire::test(HouseDetail::class, ['house' => $house->fresh()])
            ->set('newStageName', 'pondasi & struktur')
            ->call('saveStages')
            ->assertHasErrors(['newStageName']);

        // Setting weight so total > 100 fails; <= 100 succeeds
        Livewire::test(HouseDetail::class, ['house' => $house->fresh()])
            ->call('updateStageWeight', 0, 60)
            ->call('updateStageWeight', 1, 50)
            ->assertHasErrors(['stageWeight'])
            ->call('updateStageWeight', 1, 30)
            ->assertHasNoErrors();

        $house->refresh();
        $this->assertCount(2, $house->progress_stages);
        $this->assertEquals(90.0, $house->physical_progress);
    }

    public function test_logistik_can_set_material_budget_and_bobot_bahan_calculates_with_overbudget_handling(): void
    {
        $warehouse = Warehouse::firstOrCreate(['name' => 'Gudang Utama']);
        $cluster = Cluster::create(['name' => 'Cluster Bromo']);
        $pengawas = User::factory()->create(['role' => 'pengawas', 'cluster_id' => $cluster->id]);
        $logistik = User::factory()->create(['role' => 'logistik', 'cluster_id' => $cluster->id]);
        $category = Category::factory()->material()->create();

        $house = House::factory()->create([
            'cluster_id' => $cluster->id,
            'status' => 'pembangunan',
            'material_budget' => null,
        ]);

        $material = Material::factory()->create([
            'warehouse_id' => $warehouse->id,
            'category_id' => $category->id,
            'name' => 'Besi Beton 10mm',
            'unit_price' => 100000,
        ]);

        // Pengawas can set material budget (supports dot-formatted thousands)
        $this->actingAs($pengawas);
        Livewire::test(HouseDetail::class, ['house' => $house])
            ->set('budgetAmount', '800.000')
            ->call('saveMaterialBudget')
            ->assertHasNoErrors();
        $this->assertEquals(800000.0, $house->fresh()->material_budget);

        // Logistik sets budget to 1.000.000
        $this->actingAs($logistik);
        Livewire::test(HouseDetail::class, ['house' => $house])
            ->call('openBudgetModal')
            ->assertSet('budgetAmount', '800.000')
            ->set('budgetAmount', '1.000.000')
            ->call('saveMaterialBudget')
            ->assertHasNoErrors();

        $house->refresh();
        $this->assertEquals(1000000.0, $house->material_budget);
        $this->assertEquals(0.0, $house->bobot_bahan);

        // Record material usage: Rp 650,000 (65%)
        MaterialUsage::create([
            'house_id' => $house->id,
            'material_id' => $material->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $logistik->id,
            'quantity' => 6.5,
            'unit_price_at_usage' => 100000,
            'total_cost' => 650000,
            'usage_date' => now(),
        ]);

        $this->assertEquals(65.0, $house->fresh()->bobot_bahan);

        // Record additional usage: Rp 550,000 -> Total Rp 1,200,000 (120% - over budget)
        MaterialUsage::create([
            'house_id' => $house->id,
            'material_id' => $material->id,
            'warehouse_id' => $warehouse->id,
            'user_id' => $logistik->id,
            'quantity' => 5.5,
            'unit_price_at_usage' => 100000,
            'total_cost' => 550000,
            'usage_date' => now(),
        ]);

        $this->assertEquals(120.0, $house->fresh()->bobot_bahan);

        // Livewire view shows overbudget warning and percentage
        Livewire::test(HouseDetail::class, ['house' => $house->fresh()])
            ->assertSee('120,0%')
            ->assertSee('Melebihi anggaran');
    }

    public function test_copy_budget_from_another_house(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Rinjani']);
        $admin = User::factory()->create(['role' => 'admin']);

        $houseSource = House::factory()->create([
            'name' => 'Blok R-01',
            'cluster_id' => $cluster->id,
            'material_budget' => 250000000,
        ]);

        $houseTarget = House::factory()->create([
            'name' => 'Blok R-02',
            'cluster_id' => $cluster->id,
            'material_budget' => null,
        ]);

        $this->actingAs($admin);

        // Copy budget
        Livewire::test(HouseDetail::class, ['house' => $houseTarget])
            ->set('copyBudgetHouseId', (string) $houseSource->id)
            ->call('saveMaterialBudget')
            ->assertHasNoErrors();

        $this->assertEquals(250000000.0, $houseTarget->fresh()->material_budget);
    }

    public function test_house_finish_marks_all_stages_completed_and_progress_100(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Semeru']);
        $admin = User::factory()->create(['role' => 'admin']);

        $house = House::factory()->create([
            'cluster_id' => $cluster->id,
            'status' => 'pembangunan',
            'physical_progress' => 35.0,
        ]);

        $this->actingAs($admin);

        Livewire::test(HouseFinish::class, ['house' => $house])
            ->call('processCompletion')
            ->assertHasNoErrors();

        $house->refresh();
        $this->assertSame('selesai', $house->status);
        $this->assertEquals(100.0, $house->physical_progress);
        $this->assertEquals(100.0, $house->bobot_rumah);

        foreach ($house->resolvedProgressStages() as $stage) {
            $this->assertTrue($stage['completed']);
        }
    }
}
