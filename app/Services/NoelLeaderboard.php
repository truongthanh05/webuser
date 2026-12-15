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
    public const REFRESH_SECONDS = 15;

    public function snapshot(): array
    {
        $connection = config('database.default');
        $database = config('database.connections.'.$connection.'.database');
        // Separate from the old inventory snapshot so its ten-minute cache is never reused.
        $key = 'noel-ranking-live-649-v2:'.hash('sha256', $connection.'|'.$database);
        $store = Cache::store();
        try {
            // The server publishes RAM inventory totals into this small indexed table.
            // Read it on every request; the cache below is only an outage fallback.
            $rows = $this->readStandings();
            $snapshot = ['rows' => $rows, 'updated_at' => now()->timestamp, 'status' => 'ready'];
        } catch (QueryException|\PDOException) {
            Log::warning('Cannot read the live Noel ranking table.');
            $cached = $store->get($key);
            return [
                'rows' => $cached['rows'] ?? [],
                'updated_at' => $cached['updated_at'] ?? null,
                'next_refresh_at' => now()->timestamp + self::REFRESH_SECONDS,
                'status' => isset($cached['updated_at']) ? 'stale' : 'unavailable',
            ];
        }
        $snapshot['next_refresh_at'] = now()->timestamp + self::REFRESH_SECONDS;
        $store->put($key, $snapshot, 86400);
        return $snapshot;
    }

    private function readStandings(): array
    {
        return DB::table('noel_ranking as r')
            ->join('player as p', 'p.id', '=', 'r.player_id')
            ->where('r.sock_count', '>', 0)
            ->orderByDesc('r.sock_count')->orderBy('r.player_id')
            ->limit(10)->get(['p.name', 'r.sock_count'])
            ->map(static fn (object $row): array => ['name' => (string) $row->name, 'total' => (int) $row->sock_count])
            ->all();
    }
}
