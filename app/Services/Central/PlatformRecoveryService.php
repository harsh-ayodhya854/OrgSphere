<?php

namespace App\Services\Central;

use App\Models\Central\PlatformRecoveryCode;
use App\Models\Central\PlatformUser;
use Illuminate\Support\Facades\DB;

class PlatformRecoveryService
{
    public function __construct(
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    /**
     * Issue a fresh set of cryptographically secure single-use recovery codes.
     * Any previously unused codes for the user are invalidated.
     *
     * @return list<string> Plaintext codes (returned once only; never persisted or logged).
     */
    public function issueCodes(PlatformUser $user, int $count = 8, int $ttlDays = 90): array
    {
        $now = now('UTC');
        $expiresAt = $now->copy()->addDays($ttlDays)->toDateTimeString();
        $nowStr = $now->toDateTimeString();

        $plaintextCodes = [];

        DB::connection('central')->transaction(function () use ($user, $count, $nowStr, $expiresAt, &$plaintextCodes): void {
            PlatformRecoveryCode::query()
                ->where('platform_user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => $nowStr]);

            for ($i = 0; $i < $count; $i++) {
                $raw = strtoupper(bin2hex(random_bytes(5)));
                $formatted = substr($raw, 0, 5).'-'.substr($raw, 5, 5);
                $plaintextCodes[] = $formatted;

                PlatformRecoveryCode::query()->create([
                    'platform_user_id' => $user->id,
                    'code_hash' => $this->hashCode($formatted),
                    'expires_at' => $expiresAt,
                    'created_at' => $nowStr,
                ]);
            }
        });

        $this->auditLogger->record(
            action: 'central.recovery_codes.issued',
            result: 'success',
            actorReference: (string) $user->id,
            actorType: 'platform_user',
            targetType: 'platform_recovery_codes',
            targetReference: (string) $user->id,
            metadata: ['count' => $count],
        );

        return $plaintextCodes;
    }

    /**
     * Atomically consume a single-use recovery code.
     */
    public function consumeCode(PlatformUser $user, string $plainCode): bool
    {
        $hash = $this->hashCode($plainCode);
        $nowStr = now('UTC')->toDateTimeString();

        $affected = DB::connection('central')->transaction(function () use ($user, $hash, $nowStr): int {
            return PlatformRecoveryCode::query()
                ->where('platform_user_id', $user->id)
                ->where('code_hash', $hash)
                ->whereNull('used_at')
                ->where(function ($query) use ($nowStr): void {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', $nowStr);
                })
                ->update(['used_at' => $nowStr]);
        });

        if ($affected === 1) {
            $this->auditLogger->record(
                action: 'central.recovery.consumed',
                result: 'success',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                targetType: 'platform_recovery_code',
                targetReference: (string) $user->id,
            );

            return true;
        }

        $this->auditLogger->record(
            action: 'central.recovery.failed',
            result: 'failure',
            actorReference: (string) $user->id,
            actorType: 'platform_user',
            reasonCode: 'invalid_or_used_recovery_code',
        );

        return false;
    }

    private function hashCode(string $plainCode): string
    {
        $normalized = strtoupper(str_replace(['-', ' '], '', trim($plainCode)));

        return hash('sha256', $normalized);
    }
}
