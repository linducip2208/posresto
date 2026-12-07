<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\TableMerge;
use App\Models\TableSession;
use App\Models\TableStatusEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur meja resto: buka sesi, transfer, gabung, tutup.
 * Satu meja hanya boleh punya 1 sesi open (aturan 9-11).
 */
class TableService
{
    public static function openSession(DiningTable $table, array $data, int $userId): TableSession
    {
        if ($table->active === false) {
            throw ValidationException::withMessages(['dining_table_id' => 'Meja tidak aktif.']);
        }

        return DB::transaction(function () use ($table, $data, $userId) {
            // Cek di dalam transaksi + kunci baris (anti race dua sesi paralel).
            $existing = TableSession::where('dining_table_id', $table->id)->where('status', 'open')->lockForUpdate()->first();
            if ($existing) {
                throw ValidationException::withMessages(['dining_table_id' => 'Meja sudah dipakai sesi '.$existing->session_number.'.']);
            }

            $session = TableSession::create([
                'outlet_id' => $table->outlet_id,
                'dining_table_id' => $table->id,
                'opened_by' => $userId,
                'session_number' => static::nextSessionNumber($table->outlet_id),
                'status' => 'open',
                'guest_count' => $data['guest_count'] ?? 1,
                'customer_name' => $data['customer_name'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            static::setTableStatus($table, 'occupied', $userId, $session->id);

            return $session;
        });
    }

    public static function transferSession(TableSession $session, DiningTable $target, int $userId): TableSession
    {
        return DB::transaction(function () use ($session, $target, $userId) {
            $session = TableSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($session->status !== 'open') {
                throw ValidationException::withMessages(['session' => 'Hanya sesi open yang bisa dipindah.']);
            }

            $conflict = TableSession::where('dining_table_id', $target->id)->where('status', 'open')->lockForUpdate()->first();
            if ($conflict) {
                throw ValidationException::withMessages(['dining_table_id' => 'Meja tujuan sedang dipakai.']);
            }

            $oldTable = $session->table;
            $session->update(['dining_table_id' => $target->id]);

            // Order aktif ikut sesi — riwayat preserved (aturan 10).
            Order::where('table_session_id', $session->id)->update(['dining_table_id' => $target->id]);

            if ($oldTable) {
                static::setTableStatus($oldTable, 'available', $userId, $session->id, 'Transfer ke '.$target->name);
            }
            static::setTableStatus($target, 'occupied', $userId, $session->id, 'Transfer dari '.($oldTable?->name ?? '-'));

            return $session->fresh();
        });
    }

    public static function mergeSessions(TableSession $target, TableSession $source, int $userId): TableMerge
    {
        if ($target->id === $source->id) {
            throw ValidationException::withMessages(['session' => 'Tidak bisa gabung sesi yang sama.']);
        }
        foreach ([$target, $source] as $s) {
            if ($s->status !== 'open') {
                throw ValidationException::withMessages(['session' => 'Hanya sesi open yang bisa digabung.']);
            }
        }
        if ($target->outlet_id !== $source->outlet_id) {
            throw ValidationException::withMessages(['session' => 'Beda outlet tidak bisa digabung.']);
        }

        return DB::transaction(function () use ($target, $source, $userId) {
            $target = TableSession::whereKey($target->id)->lockForUpdate()->firstOrFail();
            $source = TableSession::whereKey($source->id)->lockForUpdate()->firstOrFail();
            foreach ([$target, $source] as $s) {
                if ($s->status !== 'open') {
                    throw ValidationException::withMessages(['session' => 'Hanya sesi open yang bisa digabung.']);
                }
            }

            Order::where('table_session_id', $source->id)->update([
                'table_session_id' => $target->id,
                'dining_table_id' => $target->dining_table_id,
            ]);

            $source->update(['status' => 'merged', 'closed_at' => now(), 'closed_by' => $userId]);

            if ($source->table) {
                static::setTableStatus($source->table, 'available', $userId, $source->id, 'Digabung ke sesi '.$target->session_number);
            }

            return TableMerge::create([
                'outlet_id' => $target->outlet_id,
                'target_session_id' => $target->id,
                'source_session_id' => $source->id,
                'merged_by' => $userId,
            ]);
        });
    }

    public static function closeSession(TableSession $session, int $userId): TableSession
    {
        return DB::transaction(function () use ($session, $userId) {
            $session = TableSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $openOrders = Order::where('table_session_id', $session->id)
                ->whereNotIn('order_status', ['completed', 'cancelled'])
                ->lockForUpdate()
                ->count();
            if ($openOrders > 0) {
                throw ValidationException::withMessages(['session' => 'Masih ada '.$openOrders.' order aktif di sesi ini.']);
            }

            $session->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $userId]);
            if ($session->table) {
                static::setTableStatus($session->table, 'available', $userId, $session->id, 'Sesi ditutup');
            }

            return $session->fresh();
        });
    }

    public static function setTableStatus(DiningTable $table, string $to, ?int $userId, ?int $sessionId = null, ?string $notes = null): void
    {
        $from = $table->status;
        $table->update(['status' => $to]);
        TableStatusEvent::create([
            'dining_table_id' => $table->id,
            'table_session_id' => $sessionId,
            'user_id' => $userId,
            'from_status' => $from,
            'to_status' => $to,
            'notes' => $notes,
        ]);
    }

    protected static function nextSessionNumber(int $outletId): string
    {
        $date = now()->format('Ymd');
        $base = TableSession::where('outlet_id', $outletId)->whereDate('created_at', today())->count();

        // Retry anti-race: nomor unik, tabrakan paralel dicoba ulang.
        for ($i = 1; $i <= 5; $i++) {
            $candidate = sprintf('TS-%d-%s-%03d', $outletId, $date, $base + $i);
            if (! TableSession::where('session_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return sprintf('TS-%d-%s-%03d-%s', $outletId, $date, $base + 1, strtoupper(substr(uniqid(), -4)));
    }
}
