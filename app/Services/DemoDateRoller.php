<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoDateRoller
{
    /**
     * @var array<string, array{date?: list<string>, datetime?: list<string>}>
     */
    private const TABLES = [
        'purchase_orders' => [
            'date' => ['expected_delivery_date'],
            'datetime' => ['sent_at', 'closed_at', 'created_at', 'updated_at'],
        ],
        'purchase_order_items' => [
            'datetime' => ['created_at', 'updated_at'],
        ],
        'goods_receipts' => [
            'datetime' => ['received_at', 'created_at', 'updated_at'],
        ],
        'goods_receipt_items' => [
            'datetime' => ['created_at', 'updated_at'],
        ],
        'inventory_transactions' => [
            'datetime' => ['created_at'],
        ],
        'inventory_adjustments' => [
            'datetime' => ['approved_at', 'created_at', 'updated_at'],
        ],
        'inventory_adjustment_items' => [
            'datetime' => ['created_at', 'updated_at'],
        ],
        'stock_transfers' => [
            'datetime' => ['shipped_at', 'received_at', 'completed_at', 'created_at', 'updated_at'],
        ],
        'stock_transfer_items' => [
            'datetime' => ['created_at', 'updated_at'],
        ],
        'inventory_counts' => [
            'datetime' => ['scheduled_at', 'started_at', 'completed_at', 'created_at', 'updated_at'],
        ],
        'inventory_count_items' => [
            'datetime' => ['created_at', 'updated_at'],
        ],
        'activity_log' => [
            'datetime' => ['created_at', 'updated_at'],
        ],
        'audit_logs' => [
            'datetime' => ['created_at'],
        ],
        'notifications' => [
            'datetime' => ['read_at', 'created_at', 'updated_at'],
        ],
    ];

    public function rollIfNeeded(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            return;
        }

        if (! Schema::hasTable('purchase_orders') || ! Schema::hasTable('inventory_transactions')) {
            return;
        }

        $this->ensureMetaTable();

        $today = now()->toDateString();

        if ($this->rolledOn() === $today) {
            return;
        }

        $newest = $this->newestOperationalDate();

        if ($newest === null) {
            $this->markRolled($today);

            return;
        }

        $anchor = Carbon::parse($newest)->startOfDay();
        $todayStart = now()->startOfDay();

        if ($anchor->greaterThanOrEqualTo($todayStart)) {
            $this->markRolled($today);

            return;
        }

        $days = (int) $anchor->diffInDays($todayStart, true);

        if ($days < 1) {
            $this->markRolled($today);

            return;
        }

        DB::transaction(function () use ($days, $today) {
            foreach (self::TABLES as $table => $columns) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $this->shiftTable($table, $columns, $days);
            }

            $this->markRolled($today);
        });

        app(DashboardService::class)->clearCache();
    }

    private function newestOperationalDate(): ?string
    {
        $dates = array_filter([
            Schema::hasTable('purchase_orders') ? DB::table('purchase_orders')->max('created_at') : null,
            Schema::hasTable('inventory_transactions') ? DB::table('inventory_transactions')->max('created_at') : null,
        ]);

        if ($dates === []) {
            return null;
        }

        return max($dates);
    }

    /**
     * @param  array{date?: list<string>, datetime?: list<string>}  $columns
     */
    private function shiftTable(string $table, array $columns, int $days): void
    {
        $sets = [];

        foreach ($columns['date'] ?? [] as $column) {
            if (! SqliteSchema::hasColumn($table, $column)) {
                continue;
            }

            $sets[] = sprintf(
                "%s = CASE WHEN %s IS NULL THEN NULL ELSE date(%s, '+%d days') END",
                $column,
                $column,
                $column,
                $days
            );
        }

        foreach ($columns['datetime'] ?? [] as $column) {
            if (! SqliteSchema::hasColumn($table, $column)) {
                continue;
            }

            $sets[] = sprintf(
                "%s = CASE WHEN %s IS NULL THEN NULL ELSE datetime(%s, '+%d days') END",
                $column,
                $column,
                $column,
                $days
            );
        }

        if ($sets === []) {
            return;
        }

        DB::update('UPDATE '.$table.' SET '.implode(', ', $sets));
    }

    private function ensureMetaTable(): void
    {
        if (Schema::hasTable('demo_meta')) {
            return;
        }

        Schema::create('demo_meta', function ($table) {
            $table->string('key')->primary();
            $table->string('value');
        });
    }

    private function rolledOn(): ?string
    {
        if (! Schema::hasTable('demo_meta')) {
            return null;
        }

        $value = DB::table('demo_meta')->where('key', 'rolled_on')->value('value');

        return is_string($value) ? $value : null;
    }

    private function markRolled(string $date): void
    {
        DB::table('demo_meta')->updateOrInsert(
            ['key' => 'rolled_on'],
            ['value' => $date]
        );
    }
}
