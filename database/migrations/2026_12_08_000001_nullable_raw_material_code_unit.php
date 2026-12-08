<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tanpa doctrine/dbal: pakai SQL mentah (MySQL/MariaDB) atau
        // rebuild tabel generik (SQLite).
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            $this->rebuildSqlite();
        } else {
            DB::statement('ALTER TABLE raw_materials MODIFY COLUMN code VARCHAR(50) NULL');
            DB::statement('ALTER TABLE raw_materials MODIFY COLUMN unit_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'sqlite') {
            DB::statement("UPDATE raw_materials SET code = CONCAT('BB-', id) WHERE code IS NULL");
            DB::statement('ALTER TABLE raw_materials MODIFY COLUMN code VARCHAR(50) NOT NULL');
        }
    }

    /**
     * Bangun ulang tabel SQLite kolom-per-kolom (definisi diambil dari
     * PRAGMA), kecuali code & unit_id dijadikan NULL-able.
     */
    protected function rebuildSqlite(): void
    {
        $cols = DB::select('PRAGMA table_info(raw_materials)');
        if ($cols === []) {
            return;
        }
        $defs = [];
        foreach ($cols as $c) {
            $name = '"' . str_replace('"', '""', $c->name) . '"';
            if ((int) $c->pk === 1) {
                $defs[] = $name . ' INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL';
                continue;
            }
            $def = $name . ' ' . $c->type;
            $nullable = ((int) $c->notnull === 0);
            if (in_array($c->name, ['code', 'unit_id'], true)) {
                $nullable = true;
            }
            $def .= $nullable ? ' NULL' : ' NOT NULL';
            if ($c->dflt_value !== null) {
                $def .= ' DEFAULT ' . $c->dflt_value;
            }
            $defs[] = $def;
        }
        DB::statement('PRAGMA foreign_keys=OFF');
        DB::statement('CREATE TABLE __raw_materials_new (' . implode(', ', $defs) . ')');
        $names = implode(', ', array_map(fn ($c) => '"' . str_replace('"', '""', $c->name) . '"', $cols));
        DB::statement("INSERT INTO __raw_materials_new ({$names}) SELECT {$names} FROM raw_materials");
        DB::statement('DROP TABLE raw_materials');
        DB::statement('ALTER TABLE __raw_materials_new RENAME TO raw_materials');
        DB::statement('PRAGMA foreign_keys=ON');
    }
};
