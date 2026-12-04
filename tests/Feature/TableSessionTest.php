<?php

namespace Tests\Feature;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\Outlet;
use App\Models\User;
use App\Services\TableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function makeTable(string $code = 'M1'): array
    {
        $outlet = Outlet::create(['name' => 'Outlet Resto', 'code' => 'RST1', 'active' => true]);
        $user = User::factory()->create(['role' => 'waiter']);
        $user->outlets()->attach($outlet->id);
        $area = DiningArea::create(['outlet_id' => $outlet->id, 'name' => 'Indoor', 'area_type' => 'indoor']);
        $table = DiningTable::create(['outlet_id' => $outlet->id, 'dining_area_id' => $area->id, 'name' => 'Meja 1', 'code' => $code, 'capacity' => 4]);

        return compact('outlet', 'user', 'table');
    }

    public function test_buka_sesi_dan_tolak_sesi_ganda(): void
    {
        ['user' => $user, 'table' => $table] = $this->makeTable();

        $session = TableService::openSession($table, ['guest_count' => 2], $user->id);
        $this->assertEquals('open', $session->status);
        $this->assertEquals('occupied', $table->fresh()->status);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        TableService::openSession($table->fresh(), [], $user->id);
    }

    public function test_transfer_dan_merge_sesi(): void
    {
        ['user' => $user, 'table' => $t1, 'outlet' => $outlet] = $this->makeTable('M1');
        $t2 = DiningTable::create(['outlet_id' => $outlet->id, 'name' => 'Meja 2', 'code' => 'M2', 'capacity' => 2]);
        $t3 = DiningTable::create(['outlet_id' => $outlet->id, 'name' => 'Meja 3', 'code' => 'M3', 'capacity' => 2]);

        $s1 = TableService::openSession($t1, [], $user->id);
        TableService::transferSession($s1, $t2, $user->id);
        $this->assertEquals($t2->id, $s1->fresh()->dining_table_id);
        $this->assertEquals('available', $t1->fresh()->status);

        $s2 = TableService::openSession($t3, [], $user->id);
        $merge = TableService::mergeSessions($s1->fresh(), $s2, $user->id);
        $this->assertEquals('merged', $s2->fresh()->status);
        $this->assertEquals($s1->id, $merge->target_session_id);
    }

    public function test_tutup_sesi_ditolak_bila_order_aktif(): void
    {
        ['user' => $user, 'table' => $table, 'outlet' => $outlet] = $this->makeTable();
        $session = TableService::openSession($table, [], $user->id);

        \App\Models\Order::create([
            'order_number' => 'ORD-TBL-1',
            'outlet_id' => $outlet->id,
            'user_id' => $user->id,
            'table_session_id' => $session->id,
            'dining_table_id' => $table->id,
            'subtotal' => 20000,
            'total_amount' => 20000,
            'payment_status' => 'pending',
            'order_status' => 'processing',
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        TableService::closeSession($session, $user->id);
    }
}
