<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushCampaign;
use App\Models\PwaInstall;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function trackPwaInstall(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_uuid' => ['required', 'string', 'min:8', 'max:64'],
            'platform' => ['required', 'string', 'max:32'],
            'browser' => ['nullable', 'string', 'max:40'],
            'install_source' => ['nullable', 'in:appinstalled,standalone'],
        ]);

        $now = now('Asia/Jakarta');

        $existing = PwaInstall::where('device_uuid', $validated['device_uuid'])->first();
        if ($existing) {
            $existing->update([
                'platform' => $validated['platform'],
                'browser' => $validated['browser'] ?? $existing->browser,
                'last_seen_at' => $now,
            ]);
        } else {
            PwaInstall::create([
                'device_uuid' => $validated['device_uuid'],
                'platform' => $validated['platform'],
                'browser' => $validated['browser'] ?? 'Lainnya',
                'install_source' => $validated['install_source'] ?? 'standalone',
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'installed_at' => $now,
                'last_seen_at' => $now,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function trackPushDelivered(string $uuid): JsonResponse
    {
        PushCampaign::where('uuid', $uuid)->increment('delivered_count');

        return response()->json(['status' => 'ok']);
    }

    public function trackPushClicked(string $uuid): JsonResponse
    {
        PushCampaign::where('uuid', $uuid)->increment('clicked_count');

        return response()->json(['status' => 'ok']);
    }
}
