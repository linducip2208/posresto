<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Biaya tetap bulanan per outlet (gaji, sewa, listrik/air, dll).
 * Diposting otomatis tiap awal bulan menjadi Expense oleh
 * perintah `pos:post-recurring-expenses`, sehingga laba rugi
 * bulanan selalu memperhitungkan biaya tetap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('category')->default('operasional');
            $table->string('name', 150);
            $table->decimal('amount', 15, 2);
            $table->boolean('active')->default(true);
            $table->string('notes', 1000)->nullable();
            $table->timestamps();

            $table->index(['outlet_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_expenses');
    }
};
