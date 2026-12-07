<?php

return [
    'defaults' => ['guard' => 'web'],
    'guards' => ['web' => ['driver' => 'session', 'provider' => 'game_accounts']],
    'providers' => ['game_accounts' => ['driver' => 'eloquent', 'model' => \App\Models\GameAccount::class]],
    'passwords' => [],
];
