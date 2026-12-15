<?php

namespace Tests\Feature;

use App\Services\NoelLeaderboard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NoelLeaderboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        // Deliberately omit inventory JSON: the website must use the live projection only.
        Schema::create('player', function ($table) {
            $table->integer('id')->primary();
            $table->string('name');
        });
        Schema::create('noel_ranking', function ($table) {
            $table->bigInteger('player_id')->primary();
            $table->bigInteger('sock_count');
            $table->timestamp('updated_at');
        });
    }

    private function player(int $id, string $name, int $count): void
    {
        DB::table('player')->insert(['id' => $id, 'name' => $name]);
        DB::table('noel_ranking')->insert(['player_id' => $id, 'sock_count' => $count, 'updated_at' => '2020-01-01 00:00:00']);
    }

    public function test_reads_server_aggregated_totals_without_inventory_json_or_waiting_for_logout(): void
    {
        $this->freezeTime();
        $this->player(1, 'Chiến binh', 48);
        $this->player(2, 'Không có Tất', 0);
        $snapshot = app(NoelLeaderboard::class)->snapshot();
        $this->assertSame('ready', $snapshot['status']);
        $this->assertSame([['name' => 'Chiến binh', 'total' => 48]], $snapshot['rows']);
        $this->assertSame(now()->timestamp + 15, $snapshot['next_refresh_at']);
        $this->assertSame(now()->timestamp, $snapshot['updated_at'], 'Read time is independent of unchanged server row timestamps.');
    }

    public function test_limits_to_ten_breaks_ties_by_player_id_and_excludes_orphan_rankings(): void
    {
        foreach (range(15, 1) as $id) $this->player($id, 'Player '.$id, 100);
        DB::table('noel_ranking')->insert(['player_id' => 9999, 'sock_count' => 999999, 'updated_at' => now()]);
        $rows = app(NoelLeaderboard::class)->snapshot()['rows'];
        $this->assertCount(10, $rows);
        $this->assertSame(array_map(static fn ($id) => 'Player '.$id, range(1, 10)), array_column($rows, 'name'));
        $this->assertSame(['name', 'total'], array_keys($rows[0]));
    }

    public function test_used_up_and_traded_stockings_change_rank_as_soon_as_the_server_updates_the_table(): void
    {
        $this->freezeTime();
        $this->player(1, 'OldChampion', 3113);
        $this->player(2, 'NewChampion', 463);
        $service = app(NoelLeaderboard::class);
        $this->assertSame('OldChampion', $service->snapshot()['rows'][0]['name']);
        DB::table('noel_ranking')->where('player_id', 1)->update(['sock_count' => 0]);
        DB::table('noel_ranking')->where('player_id', 2)->update(['sock_count' => 501]);
        $this->travel(15)->seconds();
        $this->assertSame([['name' => 'NewChampion', 'total' => 501]], $service->snapshot()['rows']);
        $response = $this->getJson('/su-kien/noel/bang-xep-hang')->assertOk()->assertJsonPath('refresh_after', 15);
        $this->assertStringNotContainsString('OldChampion', $response->json('html'));
        $this->assertStringContainsString('NewChampion', $response->json('html'));
        $this->assertStringContainsString('501', $response->json('html'));
    }

    public function test_old_ten_minute_cache_is_ignored_and_every_request_reads_the_live_top_ten(): void
    {
        $this->player(1, 'Current', 100);
        Cache::put('noel-ranking-649-v1:'.hash('sha256', 'sqlite|:memory:'), [
            'rows' => [['name' => 'Old cached player', 'total' => 9999]],
            'next_refresh_at' => now()->timestamp + 600, 'updated_at' => now()->timestamp, 'status' => 'ready',
        ], 86400);
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        $first = app(NoelLeaderboard::class)->snapshot();
        $second = app(NoelLeaderboard::class)->snapshot();
        $this->assertSame('Current', $first['rows'][0]['name']);
        $this->assertSame($first['rows'], $second['rows']);
        $this->assertCount(2, $queries);
        foreach ($queries as $sql) {
            $this->assertStringContainsString('noel_ranking', $sql);
            $this->assertStringContainsString('limit 10', strtolower($sql));
            $this->assertStringNotContainsString('items_bag', $sql);
            $this->assertStringNotContainsString('items_box', $sql);
        }
    }

    public function test_public_event_and_polling_escape_names_and_only_execute_selects(): void
    {
        $this->player(1, '<script>alert(1)</script>', 3000000000);
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        $this->get('/cam-nang/'.NoelLeaderboard::ARTICLE_SLUG)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Top 10 Tất, vớ Giáng Sinh')->assertSee('noel-leaderboard.js')
            ->assertSee('3.000.000.000')->assertSee('Tự làm mới mỗi 15 giây')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->assertGuest();
        $response = $this->getJson('/su-kien/noel/bang-xep-hang')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertJsonPath('refresh_after', 15);
        $html = $response->json('html');
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        foreach ($queries as $sql) $this->assertStringStartsWith('select', strtolower(ltrim($sql)));
        $this->assertCount(2, $queries);
        $this->get('/cam-nang/lo-trinh-khoi-dau')->assertOk()->assertDontSee('noel-leaderboard.js')->assertDontSee('Top 10 Tất, vớ Giáng Sinh');
    }

    public function test_table_outage_keeps_the_event_readable_then_recovers_without_waiting_ten_minutes(): void
    {
        $this->freezeTime();
        $this->player(1, 'Giữ kết quả', 23);
        $service = app(NoelLeaderboard::class);
        $before = $service->snapshot();
        Schema::rename('noel_ranking', 'ranking_temporarily_offline');
        $this->travel(15)->seconds();
        $after = $service->snapshot();
        $this->assertSame('stale', $after['status']);
        $this->assertSame($before['rows'], $after['rows']);
        $this->assertSame($before['updated_at'], $after['updated_at']);
        $this->get('/cam-nang/'.NoelLeaderboard::ARTICLE_SLUG)->assertOk()->assertSee('Giữ kết quả')->assertSee('Chưa tải được dữ liệu mới');
        Cache::flush();
        $this->get('/cam-nang/'.NoelLeaderboard::ARTICLE_SLUG)->assertOk()->assertSee('Chưa đọc được dữ liệu từ bảng noel_ranking')->assertDontSee('SQLSTATE');
        Schema::rename('ranking_temporarily_offline', 'noel_ranking');
        DB::table('noel_ranking')->where('player_id', 1)->update(['sock_count' => 0]);
        $recovered = $service->snapshot();
        $this->assertSame('ready', $recovered['status']);
        $this->assertSame([], $recovered['rows']);
        $this->get('/cam-nang/'.NoelLeaderboard::ARTICLE_SLUG)->assertOk()->assertSee('Đường đua đang chờ bạn!')->assertDontSee('Giữ kết quả');
    }
}
