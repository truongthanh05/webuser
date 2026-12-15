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
        Schema::create('player', function ($table) {
            $table->integer('id')->primary();
            $table->string('name');
            $table->text('items_bag');
            $table->text('items_box');
        });
    }

    private function inventory(array $slots): string
    {
        return json_encode(array_map(static fn (array $slot): string => json_encode($slot), $slots));
    }

    private function player(int $id, string $name, array $bag, array $box = []): void
    {
        DB::table('player')->insert(['id' => $id, 'name' => $name,
            'items_bag' => $this->inventory($bag), 'items_box' => $this->inventory($box)]);
    }

    public function test_counts_locked_and_tradable_stockings_in_bag_and_box_only(): void
    {
        $this->player(1, 'Chiến binh', [[649, 7, '[]'], [649, 11, '["[30,0]"]'], [648, 9000, '[]']],
            [[649, 13, '[]'], [649, 17, '["[30,0]"]'], [-1, 0, '[]']]);
        $this->player(2, 'Không có Tất', [[650, 1000, '[]']]);
        $snapshot = app(NoelLeaderboard::class)->snapshot();
        $this->assertSame('ready', $snapshot['status']);
        $this->assertSame([['name' => 'Chiến binh', 'total' => 48]], $snapshot['rows']);
        $this->assertSame(now()->timestamp + 600, $snapshot['next_refresh_at']);
    }

    public function test_limits_to_ten_and_breaks_ties_by_player_id_without_publishing_ids(): void
    {
        foreach (range(15, 1) as $id) {
            $this->player($id, 'Player '.$id, [[649, 100, '[]']]);
        }
        $rows = app(NoelLeaderboard::class)->snapshot()['rows'];
        $this->assertCount(10, $rows);
        $this->assertSame(array_map(static fn ($id) => 'Player '.$id, range(1, 10)), array_column($rows, 'name'));
        $this->assertSame(['name', 'total'], array_keys($rows[0]));
    }

    public function test_use_and_trade_change_current_holdings_after_the_ten_minute_cache_expires(): void
    {
        $this->freezeTime();
        $this->player(1, 'A', [[649, 100, '[]']]);
        $this->player(2, 'B', [[649, 10, '[]']]);
        $service = app(NoelLeaderboard::class);
        $before = $service->snapshot();
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        $this->assertSame($before, $service->snapshot());
        $this->assertSame([], $queries, 'Cache hits must not scan the game database.');

        // A used 20 and traded 50 to B; the fixture represents the game's committed save.
        DB::table('player')->where('id', 1)->update(['items_bag' => $this->inventory([[649, 30, '[]']])]);
        DB::table('player')->where('id', 2)->update(['items_bag' => $this->inventory([[649, 10, '[]']]),
            'items_box' => $this->inventory([[649, 50, '[]']])]);
        $this->travel(599)->seconds();
        $this->assertSame($before, $service->snapshot());
        $this->travel(1)->seconds();
        $this->assertSame([['name' => 'B', 'total' => 60], ['name' => 'A', 'total' => 30]], $service->snapshot()['rows']);
    }

    public function test_reads_all_player_chunks_and_handles_empty_and_malformed_slots(): void
    {
        $players = [];
        foreach (range(1, 251) as $id) {
            $players[] = ['id' => $id, 'name' => 'Empty '.$id, 'items_bag' => '[]', 'items_box' => '[]'];
        }
        DB::table('player')->insert($players);
        DB::table('player')->where('id', 251)->update(['name' => 'Cuối danh sách',
            'items_bag' => $this->inventory([[649, 3, '[]'], [649, -10, '[]'], [649, 'invalid', '[]'], [649, 0, '[]']]),
            'items_box' => json_encode(['broken slot', [649, 4, []], null])]);
        $this->player(252, 'Hỏng JSON', []);
        DB::table('player')->where('id', 252)->update(['items_bag' => '{broken']);
        $this->assertSame([['name' => 'Cuối danh sách', 'total' => 7]], app(NoelLeaderboard::class)->snapshot()['rows']);
    }

    public function test_public_event_renders_escaped_names_assets_and_polling_fragment_without_database_writes(): void
    {
        $this->player(1, '<script>alert(1)</script>', [[649, 99, '[]']]);
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        $this->get('/cam-nang/'.NoelLeaderboard::ARTICLE_SLUG)->assertOk()
            ->assertSee('Top 10 Tất, vớ Giáng Sinh')->assertSee('noel-leaderboard.js')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->assertGuest();
        foreach ($queries as $sql) {
            $this->assertStringStartsWith('select', strtolower(ltrim($sql)), 'Leaderboard must only read the game DB.');
        }
        $queries = [];
        $response = $this->getJson('/su-kien/noel/bang-xep-hang')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $html = $response->json('html');
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertSame([], $queries);
        $this->get('/cam-nang/lo-trinh-khoi-dau')->assertOk()->assertDontSee('noel-leaderboard.js')->assertDontSee('Top 10 Tất, vớ Giáng Sinh');
    }

    public function test_database_outage_keeps_the_event_readable_and_preserves_previous_standings(): void
    {
        $this->freezeTime();
        $this->player(1, 'Giữ kết quả', [[649, 23, '[]']]);
        $service = app(NoelLeaderboard::class);
        $before = $service->snapshot();
        Schema::drop('player');
        $this->travel(600)->seconds();
        $after = $service->snapshot();
        $this->assertSame('stale', $after['status']);
        $this->assertSame($before['rows'], $after['rows']);
        $this->assertSame($before['updated_at'], $after['updated_at']);
        $this->get('/cam-nang/'.NoelLeaderboard::ARTICLE_SLUG)->assertOk()->assertSee('Giữ kết quả')->assertSee('Chưa tải được dữ liệu mới');
        Cache::flush();
        $this->get('/cam-nang/'.NoelLeaderboard::ARTICLE_SLUG)->assertOk()->assertSee('Chưa kết nối được dữ liệu xếp hạng')->assertDontSee('SQLSTATE');
    }

    public function test_a_concurrent_refresh_serves_the_existing_snapshot_without_a_second_scan(): void
    {
        $this->freezeTime();
        $this->player(1, 'Cache', [[649, 5, '[]']]);
        $service = app(NoelLeaderboard::class);
        $before = $service->snapshot();
        $this->travel(600)->seconds();
        $key = 'noel-ranking-649-v1:'.hash('sha256', 'sqlite|:memory:').':refresh';
        $lock = Cache::lock($key, 120);
        $this->assertTrue($lock->get());
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });
        try {
            $snapshot = $service->snapshot();
            $this->assertSame('updating', $snapshot['status']);
            $this->assertSame($before['rows'], $snapshot['rows']);
            $this->assertSame([], $queries);
        } finally {
            $lock->release();
        }
    }
}
