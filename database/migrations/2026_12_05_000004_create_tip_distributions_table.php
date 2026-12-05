<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Distribusi tip ke pelayan — forward-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tip_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('distribution_date');
            $table->foreignId('distributed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'distribution_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tip_distributions');
    }
};
