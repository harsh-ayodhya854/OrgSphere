<?php

namespace App\Http\Middleware\Central;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCentralSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $cookieName = config('central.session.cookie', 'orgsphere_central_session');

        config([
            'session.cookie' => $cookieName,
            'session.domain' => null,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.secure' => $request->isSecure() || app()->environment('production'),
        ]);

        if (app()->resolved('session')) {
            $manager = app('session');
            if ($manager->driver()->getName() !== $cookieName) {
                $manager->forgetDrivers();
            }
        }

        return $next($request);
    }
}
