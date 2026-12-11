<?php

\Illuminate\Support\Facades\Artisan::command('payments:install {--confirm : Explicitly apply additive payment schema}', function () {
    if (!$this->option('confirm')) { $this->error('Use --confirm after backup and review of payments/schema.sql and extensions.sql.'); return 1; }
    app(\App\Services\Payments::class)->service()->install();
    $this->info('Payment schema installed additively. No player data imported/reset.');
});
\Illuminate\Support\Facades\Artisan::command('payments:tick {--force}', function () {
    if (!config('payments.enabled')) { $this->info('SePay disabled.'); return; }
    $p=app(\App\Services\Payments::class);
    $this->info(json_encode($p->service()->tick($p->client(),(bool)$this->option('force')),JSON_UNESCAPED_UNICODE));
});
\Illuminate\Support\Facades\Schedule::command('payments:tick')->everyMinute()->withoutOverlapping(10)->when(fn()=>config('payments.enabled'));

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
