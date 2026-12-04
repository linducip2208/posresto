<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * POS RESTO ledger bahan baku — forward-only.
 * stock_movements historis khusus produk (product_id NOT NULL) tidak diubah;
 * konsumsi resep dicatat di ingredient_movements tersendiri + batch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredient_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // in/consume/waste/adjustment/transfer/purchase
            $table->decimal('quantity', 15, 4);
            $table->decimal('balance_after', 15, 4)->nullable();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['raw_material_id', 'outlet_id']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_movements');
    }
};
