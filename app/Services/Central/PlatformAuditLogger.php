<?php

namespace App\Services\Central;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

class PlatformAuditLogger
{
    private const SENSITIVE_KEY_PATTERN = '/(?:password|passwd|secret|token|credential|private.?key|recovery.?code|passkey|authorization)/i';

    /**
     * @throws JsonException
     */
    public function record(
        string $action,
        string $result,
        ?string $actorReference = null,
        string $actorType = 'system',
        ?int $organizationId = null,
        ?string $targetType = null,
        ?string $targetReference = null,
        ?string $correlationId = null,
        ?string $reasonCode = null,
        array $metadata = [],
    ): void {
        if (! \in_array($actorType, ['system', 'platform_user'], true)) {
            throw new InvalidArgumentException('Unsupported Central audit actor type.');
        }

        if (! \in_array($result, ['success', 'failure'], true)) {
            throw new InvalidArgumentException('Unsupported Central audit result.');
        }

        DB::connection('central')->table('platform_audit_logs')->insert([
            'actor_type' => $actorType,
            'actor_reference' => $actorReference,
            'organization_id' => $organizationId,
            'action' => $action,
            'result' => $result,
            'target_type' => $targetType,
            'target_reference' => $targetReference,
            'correlation_id' => $correlationId,
            'reason_code' => $reasonCode,
            'metadata' => $metadata === [] ? null : json_encode($this->redact($metadata), JSON_THROW_ON_ERROR),
            'occurred_at' => now('UTC')->toDateTimeString(),
        ]);
    }

    private function redact(array $metadata): array
    {
        $sanitized = [];

        foreach ($metadata as $key => $value) {
            if (preg_match(self::SENSITIVE_KEY_PATTERN, (string) $key) === 1) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (\is_array($value)) {
                $sanitized[$key] = $this->redact($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
