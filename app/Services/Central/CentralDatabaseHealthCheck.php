<?php

namespace App\Services\Central;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class CentralDatabaseHealthCheck
{
    public function check(): array
    {
        $config = config('database.connections.central');

        if (strtolower((string) ($config['username'] ?? '')) === 'root') {
            throw new RuntimeException('Central runtime connection must not use the MySQL root account.');
        }

        $connection = DB::connection('central');

        if ($connection->getDriverName() === 'sqlite') {
            $connection->selectOne('SELECT 1 AS connectivity');

            return [
                'status' => 'ok',
                'driver' => 'sqlite',
                'database' => $connection->getConfig('database'),
            ];
        }

        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException('Central database health check does not support this driver.');
        }

        $identity = $connection->selectOne(
            'SELECT DATABASE() AS selected_database, VERSION() AS server_version, '
            .'@@character_set_connection AS character_set, @@collation_connection AS collation, '
            .'@@session.time_zone AS session_timezone'
        );

        if ($identity->selected_database !== $connection->getConfig('database')) {
            throw new RuntimeException('Central runtime connection selected an unexpected database.');
        }

        $tls = $connection->selectOne("SHOW SESSION STATUS LIKE 'Ssl_cipher'");

        if (! \is_string($tls->Value ?? null) || $tls->Value === '') {
            throw new RuntimeException('Central runtime connection is not using TLS.');
        }

        if ($identity->session_timezone !== '+00:00') {
            throw new RuntimeException('Central runtime session timezone is not UTC.');
        }

        return [
            'status' => 'ok',
            'driver' => 'mysql',
            'database' => $identity->selected_database,
            'server_version' => $identity->server_version,
            'character_set' => $identity->character_set,
            'collation' => $identity->collation,
            'session_timezone' => $identity->session_timezone,
            'tls_active' => true,
            'tls_certificate_verification' => (bool) ($config['verify_server_cert'] ?? true),
        ];
    }
}
