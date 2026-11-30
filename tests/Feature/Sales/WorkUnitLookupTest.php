<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkUnitLookupTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private Branch $activeBranch;
    private Branch $emptyBranch;
    private Branch $inactiveBranch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Lookup']);

        $this->activeBranch = Branch::create([
            'name'      => 'KCU Tulungagung',
            'code'      => 'KCU-TA',
            'is_active' => true,
        ]);

        $this->emptyBranch = Branch::create([
            'name'      => 'KCP Campurdarat',
            'code'      => 'KCP-CD',
            'is_active' => true,
        ]);

        $this->inactiveBranch = Branch::create([
            'name'      => 'KCP Nonaktif',
            'code'      => 'KCP-OFF',
            'is_active' => false,
        ]);
    }

    public function test_unauthenticated_request_to_work_unit_lookup_is_rejected(): void
    {
        $this->get(route('sales.lookups.work-units', ['branch_id' => $this->activeBranch->id]))
            ->assertRedirect(route('login'));

        $this->getJson(route('sales.lookups.work-units', ['branch_id' => $this->activeBranch->id]))
            ->assertStatus(401);
    }

    public function test_active_branch_returns_only_active_non_deleted_work_units_with_safe_fields(): void
    {
        $unitB = WorkUnit::create([
            'branch_id'   => $this->activeBranch->id,
            'name'        => 'PMC / Kredit',
            'code'        => 'PMC-01',
            'pic_name'    => 'Budi',
            'description' => 'Catatan sensitif internal',
            'is_active'   => true,
        ]);

        $unitA = WorkUnit::create([
            'branch_id'   => $this->activeBranch->id,
            'name'        => 'Frontliner',
            'code'        => 'FL-01',
            'pic_name'    => 'Siti',
            'description' => 'Catatan internal',
            'is_active'   => true,
        ]);

        // Unit kerja nonaktif -> tidak boleh muncul
        WorkUnit::create([
            'branch_id' => $this->activeBranch->id,
            'name'      => 'Unit Nonaktif',
            'code'      => 'OFF-01',
            'is_active' => false,
        ]);

        // Unit kerja soft-deleted -> tidak boleh muncul
        $deletedUnit = WorkUnit::create([
            'branch_id' => $this->activeBranch->id,
            'name'      => 'Unit Terhapus',
            'code'      => 'DEL-01',
            'is_active' => true,
        ]);
        $deletedUnit->delete();

        // Unit kerja milik cabang lain -> tidak boleh muncul
        WorkUnit::create([
            'branch_id' => $this->emptyBranch->id,
            'name'      => 'Unit Cabang Lain',
            'code'      => 'OTHER-01',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->getJson(route('sales.lookups.work-units', ['branch_id' => $this->activeBranch->id]));

        $response->assertStatus(200)
            ->assertExactJson([
                'data' => [
                    [
                        'id'   => $unitA->id,
                        'name' => 'Frontliner',
                    ],
                    [
                        'id'   => $unitB->id,
                        'name' => 'PMC / Kredit',
                    ],
                ],
            ]);
    }

    public function test_active_branch_without_active_work_units_returns_200_with_empty_data(): void
    {
        WorkUnit::create([
            'branch_id' => $this->emptyBranch->id,
            'name'      => 'Unit Nonaktif Cabang Kosong',
            'code'      => 'CD-OFF',
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->getJson(route('sales.lookups.work-units', ['branch_id' => $this->emptyBranch->id]));

        $response->assertStatus(200)
            ->assertExactJson([
                'data' => [],
            ]);
    }

    public function test_inactive_branch_is_rejected_with_422(): void
    {
        WorkUnit::create([
            'branch_id' => $this->inactiveBranch->id,
            'name'      => 'Unit Cabang Nonaktif',
            'code'      => 'OFF-BR',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->getJson(route('sales.lookups.work-units', ['branch_id' => $this->inactiveBranch->id]));

        $response->assertStatus(422)
            ->assertJsonPath('error_type', 'inactive_branch')
            ->assertJsonValidationErrors(['branch_id']);
    }

    public function test_missing_or_soft_deleted_branch_returns_404(): void
    {
        $this->actingAs($this->bendahara)
            ->getJson(route('sales.lookups.work-units', ['branch_id' => 999999]))
            ->assertStatus(404);

        $deletedBranch = Branch::create([
            'name'      => 'KCP Dihapus',
            'code'      => 'KCP-DEL',
            'is_active' => true,
        ]);
        $deletedBranch->delete();

        $this->actingAs($this->bendahara)
            ->getJson(route('sales.lookups.work-units', ['branch_id' => $deletedBranch->id]))
            ->assertStatus(404);
    }

    public function test_invalid_branch_id_parameters_return_422(): void
    {
        foreach ([null, '', 'abc', 0, -5] as $invalidBranchId) {
            $query = $invalidBranchId === null ? [] : ['branch_id' => $invalidBranchId];

            $this->actingAs($this->bendahara)
                ->getJson(route('sales.lookups.work-units', $query))
                ->assertStatus(422)
                ->assertJsonValidationErrors(['branch_id']);
        }
    }
}
