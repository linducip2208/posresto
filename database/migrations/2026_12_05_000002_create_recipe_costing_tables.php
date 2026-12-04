<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * POS RESTO resep dan food costing — forward-only.
 * Reuse raw_materials dan recipe_items, tambah header, versi, batch, waste.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_headers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('yield_quantity', 15, 4)->default(1);
            $table->foreignId('yield_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('preparation_loss_percent', 8, 4)->default(0);
            $table->decimal('cooking_loss_percent', 8, 4)->default(0);
            $table->string('status')->default('active'); // active/archived
            $table->timestamps();
            $table->index('product_id');
        });

        Schema::create('recipe_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_header_id')->constrained()->cascadeOnDelete();
            $table->integer('version_number')->default(1);
            $table->decimal('yield_quantity', 15, 4)->default(1);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->decimal('cost_per_serving', 15, 2)->default(0);
            $table->decimal('suggested_price', 15, 2)->nullable();
            $table->decimal('gross_margin_percent', 8, 4)->nullable();
            $table->string('status')->default('draft'); // draft/active/archived
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['recipe_header_id', 'version_number']);
        });

        Schema::create('recipe_preparations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_version_id')->constrained()->cascadeOnDelete();
            $table->integer('step_order')->default(0);
            $table->text('instruction');
            $table->integer('duration_minutes')->nullable();
            $table->timestamps();
        });

        Schema::table('recipe_items', function (Blueprint $table) {
            if (! Schema::hasColumn('recipe_items', 'recipe_version_id')) {
                $table->foreignId('recipe_version_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('recipe_items', 'unit_id')) {
                $table->foreignId('unit_id')->nullable()->after('raw_material_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('recipe_items', 'waste_percent')) {
                $table->decimal('waste_percent', 8, 4)->default(0)->after('quantity');
            }
            if (! Schema::hasColumn('recipe_items', 'cost_snapshot')) {
                $table->decimal('cost_snapshot', 15, 2)->default(0)->after('waste_percent');
            }
            if (! Schema::hasColumn('recipe_items', 'is_optional')) {
                $table->boolean('is_optional')->default(false)->after('cost_snapshot');
            }
        });

        Schema::table('raw_materials', function (Blueprint $table) {
            if (! Schema::hasColumn('raw_materials', 'category')) {
                $table->string('category', 100)->default('fresh')->after('code');
            }
            if (! Schema::hasColumn('raw_materials', 'is_semi_finished')) {
                $table->boolean('is_semi_finished')->default(false)->after('category');
            }
            if (! Schema::hasColumn('raw_materials', 'valuation_method')) {
                $table->string('valuation_method', 20)->default('average')->after('cost_per_unit');
            }
            if (! Schema::hasColumn('raw_materials', 'track_batch')) {
                $table->boolean('track_batch')->default(false)->after('valuation_method');
            }
            if (! Schema::hasColumn('raw_materials', 'track_expiry')) {
                $table->boolean('track_expiry')->default(false)->after('track_batch');
            }
            if (! Schema::hasColumn('raw_materials', 'allow_negative')) {
                $table->boolean('allow_negative')->default(false)->after('min_stock');
            }
        });

        Schema::create('ingredient_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->string('batch_number');
            $table->decimal('quantity_received', 15, 4);
            $table->decimal('quantity_remaining', 15, 4);
            $table->decimal('unit_cost', 15, 2);
            $table->date('received_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('available'); // available/depleted/expired/discarded
            $table->timestamps();
            $table->index(['raw_material_id', 'outlet_id', 'status']);
            $table->index(['outlet_id', 'expiry_date']);
        });

        Schema::create('inventory_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Gudang, Dapur, Bar, Barista
            $table->string('code');
            $table->string('location_type')->default('storage'); // warehouse/kitchen/bar/outlet_storage
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'code']);
        });

        Schema::create('food_wastages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('waste_date');
            $table->string('reason'); // spoiled/overcooked/expired/customer_return/prep_waste/other
            $table->text('notes')->nullable();
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->string('status')->default('recorded'); // recorded/approved
            $table->timestamps();
            $table->index(['outlet_id', 'waste_date']);
        });

        Schema::create('food_wastage_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_wastage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('raw_material_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 15, 4);
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_wastage_items');
        Schema::dropIfExists('food_wastages');
        Schema::dropIfExists('inventory_locations');
        Schema::dropIfExists('ingredient_batches');

        Schema::table('raw_materials', function (Blueprint $table) {
            foreach (['category', 'is_semi_finished', 'valuation_method', 'track_batch', 'track_expiry', 'allow_negative'] as $col) {
                if (Schema::hasColumn('raw_materials', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('recipe_items', function (Blueprint $table) {
            if (Schema::hasColumn('recipe_items', 'recipe_version_id')) {
                try {
                    $table->dropForeign(['recipe_version_id']);
                } catch (\Throwable) {
                }
                $table->dropColumn('recipe_version_id');
            }
            if (Schema::hasColumn('recipe_items', 'unit_id')) {
                try {
                    $table->dropForeign(['unit_id']);
                } catch (\Throwable) {
                }
                $table->dropColumn('unit_id');
            }
            foreach (['waste_percent', 'cost_snapshot', 'is_optional'] as $col) {
                if (Schema::hasColumn('recipe_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('recipe_preparations');
        Schema::dropIfExists('recipe_versions');
        Schema::dropIfExists('recipe_headers');
    }
};
