<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Middleware\Central\RequireCentralReverification;
use App\Models\Central\PlatformUser;
use App\Services\Central\CentralWebAuthnService;
use App\Services\Central\PlatformAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CentralReverificationController extends Controller
{
    private const SESSION_REVERIFY_CHALLENGE = 'central_webauthn_reverify';

    public function __construct(
        private readonly CentralWebAuthnService $webAuthnService,
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    public function webauthnOptions(Request $request): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        try {
            $payload = $this->webAuthnService->createAssertionOptions($user);

            $request->session()->put(self::SESSION_REVERIFY_CHALLENGE, [
                'user_id' => $user->id,
                'options_json' => $payload['options_json'],
                'expires_at' => $payload['expires_at'],
            ]);

            return response()->json(['options' => $payload['options']]);
        } catch (Throwable) {
            return response()->json(['message' => 'Unable to initiate re-verification.'], 422);
        }
    }

    public function webauthnVerify(Request $request): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        $validated = $request->validate([
            'credential' => ['required', 'array'],
        ]);

        $challengeState = $request->session()->pull(self::SESSION_REVERIFY_CHALLENGE);

        if (! \is_array($challengeState)
            || ($challengeState['user_id'] ?? null) !== $user->id
            || ($challengeState['expires_at'] ?? 0) < now('UTC')->getTimestamp()) {
            $this->auditLogger->record(
                action: 'central.reverification.failure',
                result: 'failure',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                reasonCode: 'challenge_missing_or_expired',
            );

            return response()->json(['message' => 'Re-verification challenge is missing or expired.'], 401);
        }

        try {
            $credentialJson = json_encode($validated['credential'], JSON_THROW_ON_ERROR);
            $this->webAuthnService->verifyAssertion(
                user: $user,
                credentialJson: $credentialJson,
                optionsJson: (string) $challengeState['options_json'],
            );

            $request->session()->put(RequireCentralReverification::SESSION_KEY, now('UTC')->getTimestamp());
            $request->session()->forget(CentralRecoveryController::SESSION_RECOVERY_ONLY);

            $this->auditLogger->record(
                action: 'central.reverification.success',
                result: 'success',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                metadata: ['method' => 'webauthn'],
            );

            return response()->json(['reverified' => true]);
        } catch (Throwable) {
            $this->auditLogger->record(
                action: 'central.reverification.failure',
                result: 'failure',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                reasonCode: 'assertion_verification_failed',
            );

            return response()->json(['message' => 'Re-verification failed.'], 401);
        }
    }

    public function passwordVerify(Request $request): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        if ($user->requiresWebAuthn()) {
            return response()->json([
                'message' => 'WebAuthn passkey re-verification is required for this account.',
            ], 403);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! $user->password || ! Hash::check($validated['password'], $user->password)) {
            $this->auditLogger->record(
                action: 'central.reverification.failure',
                result: 'failure',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                reasonCode: 'invalid_credentials',
            );

            return response()->json(['message' => 'Re-verification failed.'], 401);
        }

        $request->session()->put(RequireCentralReverification::SESSION_KEY, now('UTC')->getTimestamp());

        $this->auditLogger->record(
            action: 'central.reverification.success',
            result: 'success',
            actorReference: (string) $user->id,
            actorType: 'platform_user',
            metadata: ['method' => 'password'],
        );

        return response()->json(['reverified' => true]);
    }
}
