<?php

namespace App\Http\Middleware\Central;

use App\Models\Central\PlatformUser;
use App\Services\Central\PlatformAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePlatformUser
{
    public function __construct(
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('central')->user();
        $freshUser = $user instanceof PlatformUser
            ? PlatformUser::query()->find($user->getAuthIdentifier())
            : null;

        if (! $freshUser instanceof PlatformUser || ! $freshUser->isActive()) {
            if ($user instanceof PlatformUser) {
                $this->auditLogger->record(
                    action: 'central.session.revoked_inactive',
                    result: 'failure',
                    actorReference: (string) $user->getAuthIdentifier(),
                    actorType: 'platform_user',
                    reasonCode: 'inactive_platform_user',
                    metadata: ['status' => $freshUser?->status ?? $user->status],
                );
            }

            Auth::guard('central')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        Auth::guard('central')->setUser($freshUser);

        return $next($request);
    }
}
