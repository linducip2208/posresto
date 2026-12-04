<?php

namespace Database\Seeders;

use App\Models\DiningArea;
use App\Models\DiningTable;
use App\Models\KitchenStation;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Outlet;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * Data awal resto: stasiun dapur, area+meja, modifier contoh,
 * tipe order resto, service charge default. Idempotent.
 */
class RestaurantStarterSeeder extends Seeder
{
    public function run(): void
    {
        $this->mergeOrderTypes();
        SystemSetting::setValue('service_charge_percent', SystemSetting::getValue('service_charge_percent', '5'));

        foreach (Outlet::all() as $outlet) {
            $this->seedStations($outlet);
            $this->seedDining($outlet);
            $this->seedModifiers($outlet);
        }
    }

    protected function mergeOrderTypes(): void
    {
        $raw = SystemSetting::getValue('order_types', '');
        $decoded = $raw ? json_decode($raw, true) : [];
        if (! is_array($decoded)) {
            $decoded = [];
        }
        $have = collect($decoded)->pluck('value')->all();
        $wanted = [
            ['value' => 'walk_in', 'label' => 'Walk-in'],
            ['value' => 'dine_in', 'label' => 'Dine-in'],
            ['value' => 'takeaway', 'label' => 'Takeaway'],
            ['value' => 'pickup', 'label' => 'Pickup'],
            ['value' => 'delivery', 'label' => 'Delivery'],
            ['value' => 'qr', 'label' => 'QR Order'],
            ['value' => 'counter', 'label' => 'Counter'],
            ['value' => 'waiter', 'label' => 'Waiter'],
            ['value' => 'online', 'label' => 'Online'],
        ];
        foreach ($wanted as $t) {
            if (! in_array($t['value'], $have, true)) {
                $decoded[] = $t;
            }
        }
        SystemSetting::setValue('order_types', json_encode($decoded));
    }

    protected function seedStations(Outlet $outlet): void
    {
        $stations = [
            ['name' => 'Dapur Panas', 'code' => 'HOT'],
            ['name' => 'Dapur Dingin', 'code' => 'COLD'],
            ['name' => 'Minuman & Bar', 'code' => 'BAR'],
            ['name' => 'Packing', 'code' => 'PACK'],
        ];
        foreach ($stations as $i => $s) {
            KitchenStation::firstOrCreate(
                ['outlet_id' => $outlet->id, 'code' => $s['code']],
                ['name' => $s['name'], 'active' => true, 'sort_order' => $i]
            );
        }
    }

    protected function seedDining(Outlet $outlet): void
    {
        $areas = [
            ['name' => 'Indoor', 'area_type' => 'indoor', 'tables' => 6],
            ['name' => 'Outdoor', 'area_type' => 'outdoor', 'tables' => 4],
            ['name' => 'VIP', 'area_type' => 'vip', 'tables' => 2],
        ];
        foreach ($areas as $ai => $a) {
            $area = DiningArea::firstOrCreate(
                ['outlet_id' => $outlet->id, 'name' => $a['name']],
                ['area_type' => $a['area_type'], 'floor' => 1, 'active' => true, 'sort_order' => $ai]
            );
            for ($i = 1; $i <= $a['tables']; $i++) {
                $code = strtoupper(substr($a['name'], 0, 1)).$i;
                DiningTable::firstOrCreate(
                    ['outlet_id' => $outlet->id, 'code' => $code],
                    ['dining_area_id' => $area->id, 'name' => $a['name'].' '.$i, 'capacity' => $a['name'] === 'VIP' ? 8 : 4, 'status' => 'available', 'active' => true, 'sort_order' => $i]
                );
            }
        }
    }

    protected function seedModifiers(Outlet $outlet): void
    {
        $groups = [
            ['name' => 'Level Gula', 'options' => ['Less Sugar' => 0, 'Normal' => 0, 'Extra Sugar' => 0]],
            ['name' => 'Level Es', 'options' => ['Less Ice' => 0, 'Normal Ice' => 0, 'No Ice' => 0]],
            ['name' => 'Level Pedas', 'options' => ['Tidak Pedas' => 0, 'Sedang' => 0, 'Pedas' => 2000, 'Extra Pedas' => 3000]],
            ['name' => 'Topping', 'options' => ['Keju Extra' => 5000, 'Telur' => 4000, 'Kerupuk' => 2000]],
        ];
        foreach ($groups as $gi => $g) {
            $group = ModifierGroup::firstOrCreate(
                ['outlet_id' => $outlet->id, 'name' => $g['name']],
                ['selection_type' => 'single', 'min_select' => 0, 'max_select' => 1, 'required' => false, 'active' => true, 'sort_order' => $gi]
            );
            foreach ($g['options'] as $name => $delta) {
                ModifierOption::firstOrCreate(
                    ['modifier_group_id' => $group->id, 'name' => $name],
                    ['price_delta' => $delta, 'active' => true]
                );
            }
        }
    }
}
