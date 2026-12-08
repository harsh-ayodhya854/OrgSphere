<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Middleware\Central\RequireCentralReverification;
use App\Models\Central\PlatformUser;
use App\Services\Central\PlatformAuditLogger;
use App\Services\Central\PlatformRecoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class CentralRecoveryController extends Controller
{
    public const SESSION_RECOVERY_ONLY = 'central_recovery_only';

    public function __construct(
        private readonly PlatformRecoveryService $recoveryService,
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    public function issueCodes(Request $request): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        if ($request->session()->get(self::SESSION_RECOVERY_ONLY, false) === true) {
            return response()->json([
                'message' => 'Recovery-only sessions cannot issue new recovery codes without passkey verification.',
            ], 403);
        }

        $codes = $this->recoveryService->issueCodes($user);

        return response()->json([
            'recovery_codes' => $codes,
        ], 201);
    }

    public function recover(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'recovery_code' => ['required', 'string', 'max:64'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'central-recovery:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, (int) config('central.auth.login_max_attempts', 5))) {
            $this->auditLogger->record(
                action: 'central.recovery.throttled',
                result: 'failure',
                actorReference: $email,
                actorType: 'system',
                reasonCode: 'rate_limited',
            );

            return response()->json(['message' => 'Too many recovery attempts.'], 429);
        }

        $user = PlatformUser::query()->where('email', $email)->first();

        if (! $user instanceof PlatformUser || ! $user->isActive()) {
            RateLimiter::hit($throttleKey, (int) config('central.auth.login_decay_seconds', 60));

            return response()->json(['message' => 'Recovery failed.'], 401);
        }

        if (! $this->recoveryService->consumeCode($user, $validated['recovery_code'])) {
            RateLimiter::hit($throttleKey, (int) config('central.auth.login_decay_seconds', 60));

            return response()->json(['message' => 'Recovery failed.'], 401);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('central')->login($user, false);
        $request->session()->regenerate();
        $request->session()->forget(RequireCentralReverification::SESSION_KEY);
        $request->session()->put(self::SESSION_RECOVERY_ONLY, true);

        $this->auditLogger->record(
            action: 'central.recovery.session_started',
            result: 'success',
            actorReference: (string) $user->id,
            actorType: 'platform_user',
            metadata: ['ip' => $request->ip()],
        );

        return response()->json([
            'recovered' => true,
            'recovery_only' => true,
        ]);
    }
}
