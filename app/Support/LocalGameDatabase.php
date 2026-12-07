<?php

namespace App\Support;

class LocalGameDatabase
{
    public static function defaults(): array
    {
        // Local convenience only: reuse the existing game connection in memory.
        // Never copy secrets into source/.env, change the game file, or auto-connect to a remote server.
        if (env('APP_ENV') !== 'local' || (string) env('DB_USERNAME', '') !== '' || env('DB_URL')) {
            return [];
        }
        $file = '';
        foreach (['/SRC_NRO/Config.properties', '/NRONG_source/SRC_NRO/Config.properties'] as $relative) {
            $candidate = dirname(base_path()).$relative;
            if (is_file($candidate) && is_readable($candidate)) { $file = $candidate; break; }
        }
        if (!is_file($file) || !is_readable($file)) { return []; }
        $properties = @parse_ini_file($file, false, INI_SCANNER_RAW);
        if (!is_array($properties) || !in_array($properties['database.host'] ?? '', ['127.0.0.1', 'localhost', '::1'], true) || ($properties['database.name'] ?? '') !== 'b') {
            return [];
        }
        return [
            'host' => $properties['database.host'], 'port' => $properties['database.port'] ?? '3306',
            'database' => 'b', 'username' => $properties['database.user'] ?? '', 'password' => $properties['database.pass'] ?? '',
        ];
    }
}
