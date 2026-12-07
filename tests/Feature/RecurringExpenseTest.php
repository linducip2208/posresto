<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Outlet;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Biaya tetap bulanan (gaji, sewa, listrik/air) wajib masuk laba rugi:
 * diposting otomatis tiap tanggal 1, idempotent per bulan.
 */
class RecurringExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@rut.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_posting_bulanan_idempotent_dan_masuk_laba_rugi(): void
    {
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        $gaji = RecurringExpense::create(['outlet_id' => $o->id, 'category' => 'gaji', 'name' => 'Gaji karyawan', 'amount' => 5000000]);
        RecurringExpense::create(['outlet_id' => $o->id, 'category' => 'sewa', 'name' => 'Sewa ruko', 'amount' => 3000000]);
        RecurringExpense::create(['outlet_id' => $o->id, 'category' => 'utilities', 'name' => 'Listrik + air', 'amount' => 750000, 'active' => false]);

        $this->artisan('pos:post-recurring-expenses', ['--month' => '2026-12'])
            ->assertSuccessful();
        $this->assertSame(2, Expense::count());
        $this->assertSame(8000000.0, (float) Expense::sum('amount'));
        // ID berurutan tidak bisa diasumsikan di MySQL (auto-increment tidak
        // di-reset antar test) — pakai ID aktual.
        $this->assertTrue(Expense::where('reference_number', 'RUTIN-202612-' . $o->id . '-' . $gaji->id)->exists());

        // Dijalankan ulang bulan yang sama: tidak dobel.
        $this->artisan('pos:post-recurring-expenses', ['--month' => '2026-12'])
            ->assertSuccessful();
        $this->assertSame(2, Expense::count());

        // Bulan berikutnya: diposting lagi.
        $this->artisan('pos:post-recurring-expenses', ['--month' => '2027-01'])
            ->assertSuccessful();
        $this->assertSame(4, Expense::count());
    }

    public function test_crud_halaman_butuh_login_dan_izin(): void
    {
        $this->get('/app/recurring-expenses')->assertRedirect('/login');
        $this->get('/app/finance/recurring/baru')->assertRedirect('/login');

        $this->actingAs($this->owner());
        $o = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);

        $this->get('/app/recurring-expenses')->assertOk();
        $this->post('/app/finance/recurring', [
            'outlet_id' => $o->id, 'category' => 'gaji',
            'name' => 'Gaji karyawan', 'amount' => 5000000, 'active' => 1,
        ])->assertRedirect('/app/recurring-expenses');
        $this->assertSame(1, RecurringExpense::count());
    }
}
