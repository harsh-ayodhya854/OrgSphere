<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Middleware\Central\RequireCentralReverification;
use App\Models\Central\PlatformUser;
use App\Services\Central\PlatformAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class CentralAuthController extends Controller
{
    public function __construct(
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'central-login:'.$email.'|'.$request->ip();
        $maxAttempts = (int) config('central.auth.login_max_attempts', 5);
        $decaySeconds = (int) config('central.auth.login_decay_seconds', 60);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($throttleKey);

            $this->auditLogger->record(
                action: 'central.login.throttled',
                result: 'failure',
                actorReference: $email,
                actorType: 'system',
                reasonCode: 'rate_limited',
                metadata: ['ip' => $request->ip(), 'retry_after' => $retryAfter],
            );

            return response()->json([
                'message' => 'Too many login attempts. Please try again later.',
                'retry_after' => $retryAfter,
            ], 429);
        }

        $user = PlatformUser::query()
            ->where('email', $email)
            ->first();

        if (! $user instanceof PlatformUser || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            $this->auditLogger->record(
                action: 'central.login.failure',
                result: 'failure',
                actorReference: $user?->getAuthIdentifier() ? (string) $user->getAuthIdentifier() : $email,
                actorType: $user ? 'platform_user' : 'system',
                reasonCode: 'invalid_credentials',
                metadata: ['ip' => $request->ip()],
            );

            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if (! $user->isActive()) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            $this->auditLogger->record(
                action: 'central.login.failure',
                result: 'failure',
                actorReference: (string) $user->getAuthIdentifier(),
                actorType: 'platform_user',
                reasonCode: 'inactive_account',
                metadata: ['status' => $user->status, 'ip' => $request->ip()],
            );

            return response()->json(['message' => 'Account is not active.'], 403);
        }

        if ($user->requiresWebAuthn()) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            $this->auditLogger->record(
                action: 'central.login.failure',
                result: 'failure',
                actorReference: (string) $user->getAuthIdentifier(),
                actorType: 'platform_user',
                reasonCode: 'webauthn_required',
                metadata: ['ip' => $request->ip()],
            );

            return response()->json([
                'message' => 'WebAuthn passkey authentication is required for this account.',
            ], 403);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('central')->login($user, false);
        $request->session()->regenerate();
        $request->session()->forget([
            RequireCentralReverification::SESSION_KEY,
            CentralRecoveryController::SESSION_RECOVERY_ONLY,
        ]);
        $user->forceFill(['last_login_at' => now('UTC')])->save();

        $this->auditLogger->record(
            action: 'central.login.success',
            result: 'success',
            actorReference: (string) $user->getAuthIdentifier(),
            actorType: 'platform_user',
            metadata: ['ip' => $request->ip(), 'auth_method' => 'password'],
        );

        return response()->json([
            'user' => $this->serializeUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = Auth::guard('central')->user();

        if ($user instanceof PlatformUser) {
            $this->auditLogger->record(
                action: 'central.logout',
                result: 'success',
                actorReference: (string) $user->getAuthIdentifier(),
                actorType: 'platform_user',
                metadata: ['ip' => $request->ip()],
            );
        }

        Auth::guard('central')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        return response()->json([
            'user' => $this->serializeUser($user),
        ]);
    }

    private function serializeUser(PlatformUser $user): array
    {
        $capabilities = $user->capabilities()
            ->where('status', 'active')
            ->pluck('capability')
            ->values()
            ->all();

        return [
            'id' => $user->id,
            'display_name' => $user->display_name,
            'email' => $user->email,
            'platform_role' => $user->platform_role,
            'status' => $user->status,
            'is_developer' => $user->isDeveloper(),
            'capabilities' => $capabilities,
        ];
    }
}
