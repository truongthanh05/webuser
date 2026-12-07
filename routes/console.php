<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

Artisan::command('portal:check-db', function () {
    try {
        $columns = Schema::getColumnListing('account');
        if (array_diff(['id', 'username', 'password', 'ban', 'active'], $columns)) {
            $this->error('The account table is missing required fields. No schema changes were made.');
            return 1;
        }
        $this->info('Game database connection and account fields OK. Direct username/password login is ready.');
        return 0;
    } catch (\Throwable) {
        $this->error('Cannot connect to the game database. Start MySQL or check existing connection settings.');
        return 1;
    }
})->purpose('Read-only check of the existing game account table');
