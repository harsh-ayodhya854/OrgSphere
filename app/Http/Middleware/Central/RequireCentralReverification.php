<?php

namespace App\Http\Middleware\Central;

use App\Models\Central\PlatformUser;
use App\Services\Central\PlatformAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireCentralReverification
{
    public const SESSION_KEY = 'central_reverified_at';

    public function __construct(
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('central')->user();
        $reverifiedAt = $request->hasSession() ? (int) $request->session()->get(self::SESSION_KEY, 0) : 0;
        $ttl = (int) config('central.auth.reverification_ttl_seconds', 300);

        if ($reverifiedAt <= 0 || (now('UTC')->getTimestamp() - $reverifiedAt) > $ttl) {
            $this->auditLogger->record(
                action: 'central.reverification.required',
                result: 'failure',
                actorReference: $user instanceof PlatformUser ? (string) $user->getAuthIdentifier() : null,
                actorType: $user instanceof PlatformUser ? 'platform_user' : 'system',
                reasonCode: 'reverification_required',
                metadata: ['path' => $request->path()],
            );

            return response()->json([
                'message' => 'Sensitive operation requires recent re-verification.',
            ], 403);
        }

        return $next($request);
    }
}
