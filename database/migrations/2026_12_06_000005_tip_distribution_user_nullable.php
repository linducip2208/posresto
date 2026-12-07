<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat distribusi tip tidak boleh ikut terhapus saat user dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tip_distributions', function (Blueprint $table) {
            try {
                $table->dropForeign(['user_id']);
            } catch (\Throwable) {
            }
        });
        Schema::table('tip_distributions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
        Schema::table('tip_distributions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tip_distributions', function (Blueprint $table) {
            try {
                $table->dropForeign(['user_id']);
            } catch (\Throwable) {
            }
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
