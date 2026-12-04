<?php

namespace App\Services\Central;

use App\Enums\PlatformBootstrapStatus;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;

class PlatformBootstrapStateService
{
    public function __construct(private readonly PlatformAuditLogger $auditLogger) {}

    public function currentStatus(): PlatformBootstrapStatus
    {
        $state = DB::connection('central')
            ->table('platform_bootstrap_state')
            ->where('state_key', 'platform')
            ->first();

        if ($state === null) {
            throw new LogicException('Central bootstrap state row is missing.');
        }

        $status = PlatformBootstrapStatus::tryFrom($state->status);

        if ($status === null) {
            throw new LogicException('Central bootstrap state contains an unsupported status.');
        }

        return $status;
    }

    public function beginAttempt(): string
    {
        $connection = DB::connection('central');
        $attemptId = (string) Str::uuid();

        $connection->transaction(function () use ($connection, $attemptId): void {
            $state = $this->lockState($connection);

            if (! \in_array($state->status, [
                PlatformBootstrapStatus::Uninitialized->value,
                PlatformBootstrapStatus::FailedRecoverable->value,
            ], true)) {
                throw new LogicException('Central bootstrap cannot start from its current state.');
            }

            $now = now('UTC')->toDateTimeString();

            $connection->table('platform_bootstrap_state')
                ->where('state_key', 'platform')
                ->update([
                    'status' => PlatformBootstrapStatus::InProgress->value,
                    'attempt_id' => $attemptId,
                    'failure_code' => null,
                    'started_at' => $now,
                    'completed_at' => null,
                    'updated_at' => $now,
                ]);

            $this->auditLogger->record(
                action: 'platform.bootstrap.started',
                result: 'success',
                targetType: 'platform_bootstrap_state',
                targetReference: 'platform',
                correlationId: $attemptId,
            );
        });

        return $attemptId;
    }

    public function markFailed(string $attemptId, string $failureCode): void
    {
        if (preg_match('/\A[a-z0-9][a-z0-9._-]{0,79}\z/D', $failureCode) !== 1) {
            throw new RuntimeException('Central bootstrap failure code is invalid.');
        }

        $connection = DB::connection('central');

        $connection->transaction(function () use ($connection, $attemptId, $failureCode): void {
            $this->assertActiveAttempt($this->lockState($connection), $attemptId);
            $now = now('UTC')->toDateTimeString();

            $connection->table('platform_bootstrap_state')
                ->where('state_key', 'platform')
                ->update([
                    'status' => PlatformBootstrapStatus::FailedRecoverable->value,
                    'failure_code' => $failureCode,
                    'completed_at' => $now,
                    'updated_at' => $now,
                ]);

            $this->auditLogger->record(
                action: 'platform.bootstrap.failed',
                result: 'failure',
                targetType: 'platform_bootstrap_state',
                targetReference: 'platform',
                correlationId: $attemptId,
                reasonCode: $failureCode,
            );
        });
    }

    public function markInitialized(string $attemptId): void
    {
        $connection = DB::connection('central');

        $connection->transaction(function () use ($connection, $attemptId): void {
            $this->assertActiveAttempt($this->lockState($connection), $attemptId);

            if ($this->eligibleDeveloperCount($connection) !== 1) {
                throw new LogicException(
                    'Central bootstrap requires one active designated super_admin with Developer Console capability and an active primary credential record.'
                );
            }

            $now = now('UTC')->toDateTimeString();

            $connection->table('platform_bootstrap_state')
                ->where('state_key', 'platform')
                ->update([
                    'status' => PlatformBootstrapStatus::Initialized->value,
                    'failure_code' => null,
                    'completed_at' => $now,
                    'updated_at' => $now,
                ]);

            $this->auditLogger->record(
                action: 'platform.bootstrap.initialized',
                result: 'success',
                targetType: 'platform_bootstrap_state',
                targetReference: 'platform',
                correlationId: $attemptId,
            );
        });
    }

    private function lockState(Connection $connection): object
    {
        $state = $connection->table('platform_bootstrap_state')
            ->where('state_key', 'platform')
            ->lockForUpdate()
            ->first();

        if ($state === null) {
            throw new LogicException('Central bootstrap state row is missing.');
        }

        return $state;
    }

    private function assertActiveAttempt(object $state, string $attemptId): void
    {
        if ($state->status !== PlatformBootstrapStatus::InProgress->value
            || ! \is_string($state->attempt_id)
            || ! hash_equals($state->attempt_id, $attemptId)) {
            throw new LogicException('Central bootstrap attempt is not active.');
        }
    }

    private function eligibleDeveloperCount(Connection $connection): int
    {
        return $connection->table('platform_developer_identity as developer')
            ->join('platform_users as users', 'users.id', '=', 'developer.platform_user_id')
            ->where('developer.singleton_key', 'developer')
            ->where('developer.status', 'active')
            ->where('users.platform_role', 'super_admin')
            ->where('users.status', 'active')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('platform_user_capabilities')
                    ->whereColumn('platform_user_capabilities.platform_user_id', 'users.id')
                    ->where('platform_user_capabilities.capability', 'platform.developer_console.access')
                    ->where('platform_user_capabilities.status', 'active');
            })
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('platform_webauthn_credentials')
                    ->whereColumn('platform_webauthn_credentials.platform_user_id', 'users.id')
                    ->where('platform_webauthn_credentials.credential_kind', 'primary')
                    ->where('platform_webauthn_credentials.status', 'active');
            })
            ->count();
    }
}
