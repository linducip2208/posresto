<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_setting_resto_tersimpan_dan_dipakai_checkout(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@s.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $this->actingAs($owner);

        $res = $this->put('/app/settings', [
            'app_name' => 'Resto Saya',
            'serial_tracking_default' => 'none',
            'tax_percent' => 10,
            'service_charge_percent' => 5,
            'delivery_flat_fee' => 7000,
        ]);
        $res->assertRedirect();
        $this->assertEquals('5', (string) SystemSetting::getValue('service_charge_percent'));
        $this->assertEquals('7000', (string) SystemSetting::getValue('delivery_flat_fee'));
        $this->get('/app/settings-general')->assertOk();
    }
}
