<?php

namespace App\Services\Central;

use App\Enums\PlatformBootstrapStatus;
use App\Models\Central\PlatformDeveloperIdentity;
use App\Models\Central\PlatformUser;
use App\Models\Central\PlatformUserCapability;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class PlatformBootstrapService
{
    public function __construct(
        private readonly PlatformBootstrapStateService $bootstrapStateService,
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    /**
     * Begin controlled bootstrap for the initial Super Admin and singleton Developer identity.
     * The bootstrap state remains in_progress until a primary WebAuthn passkey is registered
     * and completeDeveloperBootstrap() is called.
     *
     * @return array{user: PlatformUser, attempt_id: string}
     *
     * @throws LogicException
     */
    public function beginDeveloperBootstrap(string $displayName, string $email): array
    {
        if ($this->bootstrapStateService->currentStatus() === PlatformBootstrapStatus::Initialized) {
            throw new LogicException('Platform is already initialized.');
        }

        if (PlatformDeveloperIdentity::query()->exists()) {
            throw new LogicException('Developer singleton designation already exists.');
        }

        $attemptId = $this->bootstrapStateService->beginAttempt();

        try {
            $developer = DB::connection('central')->transaction(function () use ($displayName, $email): PlatformUser {
                $user = new PlatformUser([
                    'display_name' => $displayName,
                    'email' => Str::lower(trim($email)),
                ]);
                $user->platform_role = PlatformUser::ROLE_SUPER_ADMIN;
                $user->status = 'active';
                $user->save();

                PlatformUserCapability::query()->create([
                    'platform_user_id' => $user->id,
                    'capability' => PlatformUser::CAPABILITY_DEVELOPER_CONSOLE,
                    'status' => 'active',
                    'granted_by_platform_user_id' => $user->id,
                    'granted_at' => now('UTC'),
                ]);

                PlatformDeveloperIdentity::query()->create([
                    'singleton_key' => PlatformDeveloperIdentity::SINGLETON_KEY,
                    'platform_user_id' => $user->id,
                    'status' => 'active',
                    'designated_at' => now('UTC'),
                ]);

                return $user;
            });

            $this->auditLogger->record(
                action: 'central.bootstrap.super_admin',
                result: 'success',
                actorReference: (string) $developer->id,
                actorType: 'platform_user',
                targetType: 'platform_user',
                targetReference: (string) $developer->id,
                correlationId: $attemptId,
            );

            $this->auditLogger->record(
                action: 'central.bootstrap.developer',
                result: 'success',
                actorReference: (string) $developer->id,
                actorType: 'platform_user',
                targetType: 'platform_developer_identity',
                targetReference: PlatformDeveloperIdentity::SINGLETON_KEY,
                correlationId: $attemptId,
            );

            return [
                'user' => $developer,
                'attempt_id' => $attemptId,
            ];
        } catch (\Throwable $e) {
            $this->bootstrapStateService->markFailed($attemptId, 'bootstrap_failed');

            $this->auditLogger->record(
                action: 'central.bootstrap.developer',
                result: 'failure',
                actorType: 'system',
                correlationId: $attemptId,
                reasonCode: 'bootstrap_failed',
            );

            throw $e;
        }
    }

    public function completeDeveloperBootstrap(string $attemptId): void
    {
        $this->bootstrapStateService->markInitialized($attemptId);
    }
}
