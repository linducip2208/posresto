<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MenuImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_dan_impor_menu(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@mi.test', 'password' => 'password', 'role' => 'owner', 'active' => true]);
        $outlet = Outlet::create(['name' => 'O', 'code' => 'MI', 'active' => true]);
        $owner->outlets()->attach($outlet->id);
        $this->actingAs($owner);

        $res = $this->get('/app/resto/menu/template');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));

        $csv = "nama,kategori,harga_jual,harga_modal,stok,satuan,tipe_menu,waktu_masak_menit,habis\n".
            "Ayam Geprek,Makanan,15000,8000,100,Porsi,food,10,0\n".
            "Rusak,,0,,,,,,\n".
            "Es Teh,Minuman,5000,1500,50,Gelas,beverage,2,0\n";
        $file = UploadedFile::fake()->createWithContent('menu.csv', $csv);

        $res = $this->post('/app/resto/menu/import', ['file' => $file]);
        $res->assertRedirect();
        $this->assertDatabaseHas('products', ['name' => 'Ayam Geprek', 'outlet_id' => $outlet->id, 'selling_price' => 15000]);
        $this->assertDatabaseHas('products', ['name' => 'Es Teh']);
        $this->assertDatabaseMissing('products', ['name' => 'Rusak']);
        $this->assertEquals(1, \App\Models\FailedImportRow::count());
        $import = \App\Models\Import::where('importer', 'menu')->first();
        $this->assertNotNull($import);
        $this->assertEquals(3, (int) $import->total_rows);
        $this->assertEquals(2, (int) $import->successful_rows);
        $this->get('/app/menu-modifiers')->assertOk();
    }
}
