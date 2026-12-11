<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    use HasFactory, HasOutletScope;

    protected $fillable = [
        'outlet_id', 'user_id', 'year', 'month', 'workdays', 'present_days',
        'late_count', 'sales_total', 'base_salary', 'allowances', 'commission',
        'late_deduction', 'deductions', 'net_pay', 'status', 'finalized_by',
        'finalized_at', 'paid_at', 'expense_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'sales_total' => 'decimal:2',
            'base_salary' => 'decimal:2',
            'allowances' => 'decimal:2',
            'commission' => 'decimal:2',
            'late_deduction' => 'decimal:2',
            'deductions' => 'decimal:2',
            'net_pay' => 'decimal:2',
            'finalized_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }
}
