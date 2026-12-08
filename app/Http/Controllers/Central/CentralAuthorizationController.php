<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\PlatformUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CentralAuthorizationController extends Controller
{
    public function superAdminStatus(): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        return response()->json([
            'authorized' => true,
            'role' => $user->platform_role,
            'is_developer' => $user->isDeveloper(),
        ]);
    }

    public function developerCapabilityCheck(): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        return response()->json([
            'authorized' => true,
            'developer_id' => $user->id,
            'capability' => PlatformUser::CAPABILITY_DEVELOPER_CONSOLE,
        ]);
    }
}
