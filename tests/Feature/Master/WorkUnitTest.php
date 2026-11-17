<?php

namespace Tests\Feature\Master;

use App\Models\Branch;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkUnitTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected Branch $branchA;
    protected Branch $branchB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = User::factory()->create();
        $this->branchA = Branch::create(['name' => 'BNI KCU Tulungagung', 'code' => 'KCU-TA']);
        $this->branchB = Branch::create(['name' => 'BNI KCP Trenggalek', 'code' => 'KCP-TRG']);
    }

    public function test_guest_cannot_access_work_units(): void
    {
        $response = $this->get(route('master.work-units.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_create_work_unit(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.work-units.store'), [
                'branch_id' => $this->branchA->id,
                'code' => 'FL',
                'name' => 'Frontliner',
                'pic_name' => 'Ibu Maya',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.work-units.index'));
        $this->assertDatabaseHas('work_units', [
            'branch_id' => $this->branchA->id,
            'code' => 'FL',
            'name' => 'Frontliner',
        ]);
    }

    public function test_composite_unique_rule_prevents_duplicate_name_within_same_branch(): void
    {
        WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'name' => 'PMC 1',
        ]);

        // Attempt duplicate name in Branch A
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.work-units.store'), [
                'branch_id' => $this->branchA->id,
                'name' => 'PMC 1',
            ]);

        $response->assertSessionHasErrors(['name']);

        // Same name in Branch B should be allowed
        $response2 = $this->actingAs($this->bendahara)
            ->post(route('master.work-units.store'), [
                'branch_id' => $this->branchB->id,
                'name' => 'PMC 1',
            ]);

        $response2->assertRedirect(route('master.work-units.index'));
        $this->assertDatabaseHas('work_units', [
            'branch_id' => $this->branchB->id,
            'name' => 'PMC 1',
        ]);
    }

    public function test_composite_unique_rule_prevents_duplicate_code_within_same_branch(): void
    {
        WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'code' => 'OPS-1',
            'name' => 'Operasional 1',
        ]);

        // Attempt duplicate code in Branch A
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.work-units.store'), [
                'branch_id' => $this->branchA->id,
                'code' => 'OPS-1',
                'name' => 'Operasional Bagian 1',
            ]);

        $response->assertSessionHasErrors(['code']);
    }

    public function test_bendahara_can_soft_delete_and_restore_work_unit(): void
    {
        $workUnit = WorkUnit::create([
            'branch_id' => $this->branchA->id,
            'name' => 'Unit Sementara',
        ]);

        $deleteResponse = $this->actingAs($this->bendahara)
            ->delete(route('master.work-units.destroy', $workUnit));

        $deleteResponse->assertRedirect(route('master.work-units.index'));
        $this->assertSoftDeleted('work_units', ['id' => $workUnit->id]);

        $restoreResponse = $this->actingAs($this->bendahara)
            ->post(route('master.work-units.restore', $workUnit->id));

        $restoreResponse->assertRedirect(route('master.work-units.trash'));
        $this->assertNotSoftDeleted('work_units', ['id' => $workUnit->id]);
    }
}

