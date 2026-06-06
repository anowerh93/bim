<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDeviceTokenRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    /**
     * Register/refresh the caller's FCM device token. The app calls this on
     * login and whenever FCM rotates the token.
     */
    public function store(StoreDeviceTokenRequest $request): JsonResponse
    {
        $request->user()->forceFill(['fcm_token' => $request->validated('fcm_token')])->save();

        return response()->json(['message' => 'Device token registered.']);
    }

    /**
     * Clear the caller's device token (e.g. on sign-out of this device).
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->forceFill(['fcm_token' => null])->save();

        return response()->json(['message' => 'Device token cleared.']);
    }
}
