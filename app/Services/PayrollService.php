<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Payroll;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Payroll restoran per outlet per bulan:
 *   bersih = gaji pokok + tunjangan + komisi − potongan telat − potongan lain
 * Keterlambatan dihitung dari absensi status "terlambat".
 * Komisi = commission_percent user × omzet completed yang ditangani (employee_id).
 * Finalize memposting Expense kategori gaji (ref GAJI-YYYYMM-outlet-user)
 * sehingga otomatis masuk laba rugi + jurnal.
 */
class PayrollService
{
    public static function lateDeductionPerIncident(): float
    {
        return (float) SystemSetting::getValue('late_deduction_per_incident', 0);
    }

    /**
     * Generate draft payroll untuk semua user aktif di outlet.
     * Aman dijalankan ulang: hanya baris draft yang diperbarui.
     *
     * @return array{created:int, updated:int}
     */
    public static function generate(int $outletId, int $year, int $month): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));
        $lateRate = static::lateDeductionPerIncident();

        $users = User::where('active', true)
            ->whereHas('outlets', fn ($q) => $q->where('outlets.id', $outletId))
            ->get();

        $created = 0;
        $updated = 0;
        foreach ($users as $user) {
            $present = Attendance::where('user_id', $user->id)
                ->where('outlet_id', $outletId)
                ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)
                ->whereNotNull('clock_in')->count();
            $late = Attendance::where('user_id', $user->id)
                ->where('outlet_id', $outletId)
                ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)
                ->where('status', 'terlambat')->count();
            $sales = (float) Order::where('employee_id', $user->id)
                ->where('outlet_id', $outletId)
                ->where('order_status', 'completed')
                ->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)
                ->sum('total_amount');

            $commission = round($sales * (float) ($user->commission_percent ?? 0) / 100, 2);
            $lateDeduction = round($late * $lateRate, 2);

            $existing = Payroll::where('outlet_id', $outletId)
                ->where('user_id', $user->id)
                ->where('year', $year)->where('month', $month)->first();

            $attrs = [
                'workdays' => cal_days_in_month(CAL_GREGORIAN, $month, $year),
                'present_days' => $present,
                'late_count' => $late,
                'sales_total' => $sales,
                'base_salary' => (float) ($user->base_salary ?? 0),
                'commission' => $commission,
                'late_deduction' => $lateDeduction,
            ];
            $attrs['net_pay'] = round(
                $attrs['base_salary'] + (float) ($existing?->allowances ?? 0)
                + $commission - $lateDeduction - (float) ($existing?->deductions ?? 0),
                2
            );

            if (! $existing) {
                Payroll::create($attrs + [
                    'outlet_id' => $outletId, 'user_id' => $user->id,
                    'year' => $year, 'month' => $month,
                    'allowances' => 0, 'deductions' => 0, 'status' => 'draft',
                ]);
                $created++;
            } elseif ($existing->status === 'draft') {
                $existing->update($attrs);
                $updated++;
            }
        }

        return ['created' => $created, 'updated' => $updated];
    }

    /**
     * Finalize: kunci angka + posting Expense gaji (ref GAJI-YYYYMM-O-U).
     */
    public static function finalize(Payroll $payroll, int $byUserId): Payroll
    {
        return DB::transaction(function () use ($payroll, $byUserId) {
            $locked = Payroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft') {
                return $locked->fresh();
            }
            $net = round((float) $locked->base_salary + (float) $locked->allowances + (float) $locked->commission - (float) $locked->late_deduction - (float) $locked->deductions, 2);
            if ($net < 0) {
                throw ValidationException::withMessages(['net_pay' => 'Gaji bersih negatif — periksa tunjangan/potongan.']);
            }
            $locked->update([
                'net_pay' => $net,
                'status' => 'finalized',
                'finalized_by' => $byUserId,
                'finalized_at' => now(),
            ]);

            $ref = sprintf('GAJI-%04d%02d-%d-%d', $locked->year, $locked->month, $locked->outlet_id, $locked->user_id);
            $expense = Expense::firstOrCreate(
                ['reference_number' => $ref],
                [
                    'outlet_id' => $locked->outlet_id,
                    'user_id' => $byUserId,
                    'category' => 'gaji',
                    'amount' => $net,
                    'description' => sprintf('Gaji %04d-%02d: %s', $locked->year, $locked->month, $locked->user->name),
                    'expense_date' => sprintf('%04d-%02d-01', $locked->year, $locked->month),
                ]
            );
            $locked->update(['expense_id' => $expense->id]);

            return $locked->fresh();
        });
    }
}
