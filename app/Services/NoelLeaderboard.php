<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NoelLeaderboard
{
    public const ARTICLE_SLUG = 'su-kien-noel-san-nguoi-tuyet';
    public const ITEM_ID = 649;
    public const REFRESH_SECONDS = 600;

    public function snapshot(): array
    {
        $connection = config('database.default');
        $database = config('database.connections.'.$connection.'.database');
        $key = 'noel-ranking-649-v1:'.hash('sha256', $connection.'|'.$database);
        $store = Cache::store();
        $cached = $store->get($key);
        if ($cached && $cached['next_refresh_at'] > now()->timestamp) {
            return $cached;
        }

        // Only one request scans inventories when the shared ten-minute snapshot expires.
        $lock = $store->lock($key.':refresh', 120);
        if (!$lock->get()) {
            return [
                'rows' => $cached['rows'] ?? [],
                'updated_at' => $cached['updated_at'] ?? null,
                'next_refresh_at' => now()->timestamp + 15,
                'status' => 'updating',
            ];
        }
        try {
            $cached = $store->get($key);
            if ($cached && $cached['next_refresh_at'] > now()->timestamp) {
                return $cached;
            }
            try {
                $rows = $this->readStandings();
                $snapshot = ['rows' => $rows, 'updated_at' => now()->timestamp, 'status' => 'ready'];
            } catch (QueryException|\PDOException) {
                Log::warning('Cannot refresh the Noel inventory leaderboard.');
                $snapshot = [
                    'rows' => $cached['rows'] ?? [],
                    'updated_at' => $cached['updated_at'] ?? null,
                    'status' => isset($cached['updated_at']) ? 'stale' : 'unavailable',
                ];
            }
            $snapshot['next_refresh_at'] = now()->timestamp + self::REFRESH_SECONDS;
            // Retain the last successful standings if the game database is temporarily unavailable.
            $store->put($key, $snapshot, 86400);
            return $snapshot;
        } finally {
            $lock->release();
        }
    }

    private function readStandings(): array
    {
        return DB::connection()->transaction(function (): array {
            $top = [];
            DB::table('player')->select(['id', 'name', 'items_bag', 'items_box'])
                ->chunkById(250, function ($players) use (&$top): void {
                    foreach ($players as $player) {
                        $total = $this->countStockings($player->items_bag) + $this->countStockings($player->items_box);
                        if ($total === 0 || trim((string) $player->name) === '') {
                            continue;
                        }
                        $top[] = ['id' => (int) $player->id, 'name' => (string) $player->name, 'total' => $total];
                        usort($top, static fn (array $a, array $b): int =>
                            ($b['total'] <=> $a['total']) ?: ($a['id'] <=> $b['id']));
                        if (count($top) > 10) {
                            array_pop($top);
                        }
                    }
                });

            return array_map(static fn (array $row): array => ['name' => $row['name'], 'total' => $row['total']], $top);
        });
    }

    private function countStockings(?string $json): int
    {
        $slots = json_decode($json ?? '', true, 64, JSON_BIGINT_AS_STRING);
        if (!is_array($slots) || !array_is_list($slots)) {
            return 0;
        }
        $total = 0;
        foreach ($slots as $slot) {
            // Game saves each slot as a JSON string inside the outer JSON array.
            $slot = is_string($slot) ? json_decode($slot, true, 64, JSON_BIGINT_AS_STRING) : $slot;
            if (!is_array($slot) || !in_array($slot[0] ?? null, [self::ITEM_ID, (string) self::ITEM_ID], true)) {
                continue;
            }
            $quantity = filter_var($slot[1] ?? null, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2_147_483_647]]);
            if ($quantity !== false) {
                // Do not filter options: bound (option 30) and tradable stockings both count.
                $total += $quantity;
            }
        }
        return $total;
    }
}
