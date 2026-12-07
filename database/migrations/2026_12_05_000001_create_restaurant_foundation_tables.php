<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * POS RESTO fondasi — forward-only.
 *
 * Tidak menghapus / mengubah migrasi lama. Tabel resto yang pernah di-drop
 * (2026_10_04) diganti dengan domain baru berawalan dining, kitchen,
 * modifier, dan menu agar histori tetap bermakna dan instalasi lama bisa di-upgrade.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── C. TABLE MANAGEMENT ──────────────────────────────────────────
        Schema::create('dining_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('area_type')->default('indoor'); // indoor/outdoor/vip/floor
            $table->integer('floor')->default(1);
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['outlet_id', 'active']);
        });

        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dining_area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('code');
            $table->integer('capacity')->default(4);
            $table->string('status')->default('available'); // available/occupied/reserved/maintenance/cleaning
            $table->string('shape')->default('square'); // square/round/rectangle/bar
            $table->integer('pos_x')->default(0);
            $table->integer('pos_y')->default(0);
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'code']);
            $table->index(['outlet_id', 'status']);
        });

        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dining_table_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('session_number')->unique();
            $table->string('status')->default('open'); // open/closed/merged/transferred
            $table->integer('guest_count')->default(1);
            $table->string('customer_name')->nullable();
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'status']);
            $table->index(['dining_table_id', 'status']);
        });

        Schema::create('table_status_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_table_id')->constrained()->cascadeOnDelete();
            $table->foreignId('table_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('dining_table_id');
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_number')->unique();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dining_table_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->date('reservation_date');
            $table->time('time_slot');
            $table->integer('guest_count')->default(1);
            $table->decimal('deposit_amount', 15, 2)->default(0);
            $table->string('deposit_status')->default('none'); // none/pending/paid/refunded
            $table->string('status')->default('booked'); // booked/confirmed/seated/cancelled/no_show/completed
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['outlet_id', 'reservation_date', 'status']);
        });

        Schema::create('reservation_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->integer('seat_order')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('waiting_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->integer('guest_count')->default(1);
            $table->string('status')->default('waiting'); // waiting/called/seated/cancelled/expired
            $table->timestamp('queued_at')->useCurrent();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'status']);
        });

        Schema::create('table_merges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_session_id')->constrained('table_sessions')->cascadeOnDelete();
            $table->foreignId('source_session_id')->constrained('table_sessions')->cascadeOnDelete();
            $table->foreignId('merged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ── B. MENU: modifier / combo / availability ─────────────────────
        Schema::create('modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); // Level gula, Topping, Pedas
            $table->string('code')->nullable();
            $table->string('selection_type')->default('single'); // single/multiple
            $table->integer('min_select')->default(0);
            $table->integer('max_select')->default(1);
            $table->boolean('required')->default(false);
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['outlet_id', 'active']);
        });

        Schema::create('modifier_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modifier_group_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Less sugar, Extra cheese
            $table->decimal('price_delta', 15, 2)->default(0);
            $table->integer('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index('modifier_group_id');
        });

        Schema::create('menu_item_modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_group_id')->constrained()->cascadeOnDelete();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'modifier_group_id'], 'mimg_product_group_unique');
        });

        Schema::create('menu_combos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('combo_price', 15, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_combo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_combo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('quantity')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('menu_channel_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel'); // dine_in/takeaway/delivery/qr/online
            $table->decimal('price', 15, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'product_variant_id', 'channel'], 'mcp_product_variant_channel_unique');
        });

        Schema::create('menu_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('day_of_week')->nullable(); // mon..sun, null = semua hari
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('available')->default(true);
            $table->boolean('sold_out')->default(false);
            $table->timestamps();
            $table->index(['product_id', 'outlet_id']);
        });

        // ── E. KITCHEN DISPLAY SYSTEM ────────────────────────────────────
        Schema::create('kitchen_stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Hot kitchen, Beverage, Grill...
            $table->string('code');
            $table->string('printer_name')->nullable();
            $table->boolean('active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['outlet_id', 'code']);
        });

        Schema::create('menu_item_stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kitchen_station_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['product_id', 'kitchen_station_id'], 'mis_product_station_unique');
        });

        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kitchen_station_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('table_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('new'); // new/accepted/preparing/ready/served/cancelled
            $table->string('priority')->default('normal'); // normal/high/vip
            $table->boolean('is_delayed')->default(false);
            $table->text('notes')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'status']);
            $table->index(['kitchen_station_id', 'status']);
            $table->index('order_id');
        });

        Schema::create('kitchen_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('product_name_snapshot');
            $table->decimal('quantity', 15, 2);
            $table->decimal('completed_quantity', 15, 2)->default(0);
            $table->string('status')->default('new'); // new/preparing/ready/served/cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('kitchen_ticket_id');
        });

        Schema::create('kitchen_ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('kitchen_ticket_id');
        });

        Schema::create('kitchen_station_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_station_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['kitchen_station_id', 'user_id'], 'ksu_station_user_unique');
        });

        Schema::create('kitchen_printer_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kitchen_station_id')->nullable()->constrained()->nullOnDelete();
            $table->string('printer_name');
            $table->boolean('auto_print')->default(true);
            $table->integer('copies')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // ── D. ORDER EXTENSIONS (aman di-upgrade) ────────────────────────
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'dining_table_id')) {
                $table->foreignId('dining_table_id')->nullable()->after('outlet_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'table_session_id')) {
                $table->foreignId('table_session_id')->nullable()->after('dining_table_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'order_channel')) {
                $table->string('order_channel', 50)->default('walk_in')->after('order_type');
            }
            if (! Schema::hasColumn('orders', 'service_charge_amount')) {
                $table->decimal('service_charge_amount', 15, 2)->default(0)->after('tax_amount');
            }
            if (! Schema::hasColumn('orders', 'tip_amount')) {
                $table->decimal('tip_amount', 15, 2)->default(0)->after('service_charge_amount');
            }
            if (! Schema::hasColumn('orders', 'guest_count')) {
                $table->integer('guest_count')->default(1)->after('queue_number');
            }
        });

        // MySQL: samakan default order_type/channel ke resto-friendly.
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement("ALTER TABLE `orders` MODIFY `order_type` VARCHAR(255) NOT NULL DEFAULT 'dine_in'");
            } catch (\Throwable) {
            }
        }

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'item_notes')) {
                $table->text('item_notes')->nullable()->after('subtotal');
            }
            if (! Schema::hasColumn('order_items', 'production_status')) {
                $table->string('production_status', 50)->default('new')->after('item_notes');
            }
            if (! Schema::hasColumn('order_items', 'product_name_snapshot')) {
                $table->string('product_name_snapshot')->nullable()->after('production_status');
            }
            if (! Schema::hasColumn('order_items', 'unit_price_snapshot')) {
                $table->decimal('unit_price_snapshot', 15, 2)->nullable()->after('product_name_snapshot');
            }
            if (! Schema::hasColumn('order_items', 'tax_snapshot')) {
                $table->decimal('tax_snapshot', 15, 2)->default(0)->after('unit_price_snapshot');
            }
            if (! Schema::hasColumn('order_items', 'discount_snapshot')) {
                $table->decimal('discount_snapshot', 15, 2)->default(0)->after('tax_snapshot');
            }
        });

        Schema::create('order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('modifier_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('modifier_option_id')->nullable()->constrained()->nullOnDelete();
            $table->string('group_name_snapshot');
            $table->string('option_name_snapshot');
            $table->decimal('price_delta_snapshot', 15, 2)->default(0);
            $table->decimal('quantity', 15, 2)->default(1);
            $table->timestamps();
            $table->index('order_item_id');
        });

        Schema::create('order_status_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('order_id');
        });

        Schema::create('order_fulfillments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('fulfillment_type'); // delivery/pickup/dine_in_serve
            $table->string('status')->default('pending'); // pending/assigned/on_the_way/delivered/picked_up/served/cancelled
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('delivery_fee', 15, 2)->default(0);
            $table->text('delivery_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('order_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stage'); // before_production/in_production/after_served
            $table->string('reason');
            $table->boolean('stock_restored')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('reason')->nullable();
            $table->string('status')->default('pending'); // pending/approved/rejected/completed
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('order_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('adjustment_type'); // discount_extra/service_charge_waive/rounding/correction
            $table->decimal('amount', 15, 2);
            $table->string('reason');
            $table->timestamps();
            $table->index('order_id');
        });

        // ── B. MENU: perluasan products ──────────────────────────────────
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'is_menu_item')) {
                $table->boolean('is_menu_item')->default(true)->after('active');
            }
            if (! Schema::hasColumn('products', 'menu_type')) {
                $table->string('menu_type', 50)->default('food')->after('is_menu_item');
            }
            if (! Schema::hasColumn('products', 'preparation_time')) {
                $table->integer('preparation_time')->default(0)->after('menu_type');
            }
            if (! Schema::hasColumn('products', 'is_sold_out')) {
                $table->boolean('is_sold_out')->default(false)->after('preparation_time');
            }
            if (! Schema::hasColumn('products', 'is_combo')) {
                $table->boolean('is_combo')->default(false)->after('is_sold_out');
            }
        });
    }

    public function down(): void
    {
        // PENTING: lepas kolom FK di orders DULU sebelum tabel induk
        // (table_sessions) di-drop — kalau tidak rollback MySQL gagal.
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'dining_table_id')) {
                try {
                    $table->dropForeign(['dining_table_id']);
                } catch (\Throwable) {
                }
                $table->dropColumn('dining_table_id');
            }
            if (Schema::hasColumn('orders', 'table_session_id')) {
                try {
                    $table->dropForeign(['table_session_id']);
                } catch (\Throwable) {
                }
                $table->dropColumn('table_session_id');
            }
            foreach (['order_channel', 'service_charge_amount', 'tip_amount', 'guest_count'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('order_adjustments');
        Schema::dropIfExists('order_refunds');
        Schema::dropIfExists('order_cancellations');
        Schema::dropIfExists('order_fulfillments');
        Schema::dropIfExists('order_status_events');
        Schema::dropIfExists('order_item_modifiers');
        Schema::dropIfExists('kitchen_printer_settings');
        Schema::dropIfExists('kitchen_station_users');
        Schema::dropIfExists('kitchen_ticket_events');
        Schema::dropIfExists('kitchen_ticket_items');
        Schema::dropIfExists('kitchen_tickets');
        Schema::dropIfExists('menu_item_stations');
        Schema::dropIfExists('kitchen_stations');
        Schema::dropIfExists('menu_availability');
        Schema::dropIfExists('menu_channel_prices');
        Schema::dropIfExists('menu_combo_items');
        Schema::dropIfExists('menu_combos');
        Schema::dropIfExists('menu_item_modifier_groups');
        Schema::dropIfExists('modifier_options');
        Schema::dropIfExists('modifier_groups');
        Schema::dropIfExists('table_merges');
        Schema::dropIfExists('waiting_lists');
        Schema::dropIfExists('reservation_guests');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('table_status_events');
        Schema::dropIfExists('table_sessions');

        Schema::table('order_items', function (Blueprint $table) {
            foreach (['item_notes', 'production_status', 'product_name_snapshot', 'unit_price_snapshot', 'tax_snapshot', 'discount_snapshot'] as $col) {
                if (Schema::hasColumn('order_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            foreach (['is_menu_item', 'menu_type', 'preparation_time', 'is_sold_out', 'is_combo'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('dining_tables');
        Schema::dropIfExists('dining_areas');
    }
};
