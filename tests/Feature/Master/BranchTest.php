<?php

namespace Tests\Feature\Master;

use App\Models\Branch;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = User::factory()->create();
    }

    public function test_guest_cannot_access_branches(): void
    {
        $response = $this->get(route('master.branches.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_view_branch_list(): void
    {
        Branch::create(['name' => 'BNI KCU Tulungagung', 'code' => 'KCU-TA']);

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.branches.index'));

        $response->assertStatus(200);
        $response->assertSee('BNI KCU Tulungagung');
        $response->assertSee('KCU-TA');
    }

    public function test_bendahara_can_create_branch(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.branches.store'), [
                'code' => 'KC-BLT',
                'name' => 'BNI KCP Blitar',
                'address' => 'Jl. Merdeka No. 12',
                'phone' => '0342-801xxx',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.branches.index'));
        $this->assertDatabaseHas('branches', [
            'code' => 'KC-BLT',
            'name' => 'BNI KCP Blitar',
        ]);
    }

    public function test_branch_validation_prevents_duplicate_name_and_code(): void
    {
        Branch::create(['code' => 'KCU-TA', 'name' => 'BNI KCU Tulungagung']);

        $response = $this->actingAs($this->bendahara)
            ->post(route('master.branches.store'), [
                'code' => 'KCU-TA',
                'name' => 'BNI KCU Tulungagung',
            ]);

        $response->assertSessionHasErrors(['code', 'name']);
    }

    public function test_deletion_guard_prevents_deleting_branch_with_work_units_including_soft_deleted(): void
    {
        $branch = Branch::create(['name' => 'BNI KCU Tulungagung']);
        $workUnit = WorkUnit::create([
            'branch_id' => $branch->id,
            'name' => 'Frontliner',
        ]);

        $response = $this->actingAs($this->bendahara)
            ->delete(route('master.branches.destroy', $branch));

        $response->assertRedirect(route('master.branches.index'));
        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted('branches', ['id' => $branch->id]);

        // Soft delete the work unit, branch deletion must still be protected
        $workUnit->delete();
        $this->assertSoftDeleted('work_units', ['id' => $workUnit->id]);

        $response2 = $this->actingAs($this->bendahara)
            ->delete(route('master.branches.destroy', $branch));

        $response2->assertRedirect(route('master.branches.index'));
        $response2->assertSessionHas('error');
        $this->assertNotSoftDeleted('branches', ['id' => $branch->id]);
    }

    public function test_bendahara_can_view_trash_and_restore_branch(): void
    {
        $branch = Branch::create(['name' => 'Cabang Nonaktif']);
        $branch->delete();

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.branches.trash'));

        $response->assertStatus(200);
        $response->assertSee('Cabang Nonaktif');

        $restoreResponse = $this->actingAs($this->bendahara)
            ->post(route('master.branches.restore', $branch->id));

        $restoreResponse->assertRedirect(route('master.branches.trash'));
        $this->assertNotSoftDeleted('branches', ['id' => $branch->id]);
    }
}

