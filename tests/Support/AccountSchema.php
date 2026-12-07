<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait AccountSchema
{
    protected function prepareAccountSchema(): void
    {
        // Isolated synthetic fixtures; never run migrations or import the real dump.
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Schema::create('account', function ($t) {
            $t->increments('id'); $t->string('username', 20)->unique(); $t->string('password', 100);
            $t->boolean('ban')->default(false); $t->integer('active')->default(1); $t->boolean('is_admin')->default(false);
            $t->timestamp('last_time_login')->default('2002-07-30 17:00:00');
            $t->timestamp('last_time_logout')->default('2002-07-30 17:00:00');
        });
        Schema::create('player', function ($t) {
            $t->increments('id'); $t->integer('account_id')->unique(); $t->string('name', 20); $t->integer('gender')->default(0); $t->integer('head')->default(102);
        });
        $manifest = json_decode(file_get_contents(base_path('content/schema-reference.json')), true);
        foreach ($manifest['tables'] as $name => $definition) {
            if (!str_starts_with($name, 'web_')) { continue; }
            $columns = [];
            foreach ($definition['columns'] as $column => $sql) {
                if (str_contains($sql, 'AUTO_INCREMENT')) { $columns[] = '"'.$column.'" INTEGER PRIMARY KEY AUTOINCREMENT'; continue; }
                $type = preg_match('/^(?:bigint|int|tinyint)/i', $sql) ? 'INTEGER' : 'TEXT';
                $default = '';
                if (preg_match('/DEFAULT (\S+)/', $sql, $matches)) { $default = ' DEFAULT '.str_ireplace('current_timestamp(3)', 'CURRENT_TIMESTAMP', $matches[1]); }
                $columns[] = '"'.$column.'" '.$type.(str_contains($sql, 'NOT NULL') ? ' NOT NULL' : '').$default;
            }
            if ($name === 'web_sessions') { $columns[] = 'PRIMARY KEY (id)'; }
            if ($name === 'web_users') { $columns[] = 'UNIQUE (game_account_id)'; }
            DB::statement('CREATE TABLE "'.$name.'" ('.implode(',', $columns).')');
        }
        DB::table('account')->insert([
            ['id' => 11, 'username' => 'player-one', 'password' => 'fixture-password', 'ban' => false, 'active' => 1, 'is_admin' => true],
            ['id' => 22, 'username' => 'player-two', 'password' => 'other-password', 'ban' => false, 'active' => 0, 'is_admin' => false],
        ]);
        DB::table('player')->insert(['id' => 101, 'account_id' => 11, 'name' => 'Chiến binh', 'gender' => 0, 'head' => 102]);
    }
}
