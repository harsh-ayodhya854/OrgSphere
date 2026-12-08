<?php

namespace App\Http\Middleware\Central;

use App\Models\Central\PlatformUser;
use App\Services\Central\PlatformAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireDeveloperIdentity
{
    public function __construct(
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('central')->user();

        if (! $user instanceof PlatformUser || ! $user->isDeveloper()) {
            $this->auditLogger->record(
                action: 'central.authorization.denied',
                result: 'failure',
                actorReference: $user instanceof PlatformUser ? (string) $user->getAuthIdentifier() : null,
                actorType: $user instanceof PlatformUser ? 'platform_user' : 'system',
                reasonCode: 'developer_identity_required',
                metadata: ['path' => $request->path()],
            );

            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }
}
