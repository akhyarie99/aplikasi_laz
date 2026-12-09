<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
            'content_encoding' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $sessionDonorId = $request->session()->get('donor_id');
        $donorId = ($sessionDonorId && Donor::whereKey($sessionDonorId)->exists())
            ? (int) $sessionDonorId
            : PushSubscription::where('endpoint', $validated['endpoint'])->value('donor_id');

        PushSubscription::updateOrCreate(
            ['endpoint' => $validated['endpoint']],
            [
                'user_id' => $user?->id,
                'donor_id' => $donorId,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'role_group' => $user ? 'admin' : 'donor',
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
            ]
        );

        return response()->json(['status' => 'subscribed', 'donor_id' => $donorId]);
    }

    public function bindDonor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
        ]);

        $donorId = $request->session()->get('donor_id');
        if (! $donorId || ! Donor::whereKey($donorId)->exists()) {
            return response()->json(['status' => 'skipped']);
        }

        $updated = PushSubscription::where('endpoint', $validated['endpoint'])
            ->update(['donor_id' => (int) $donorId]);

        return response()->json([
            'status' => $updated > 0 ? 'bound' : 'not_found',
            'donor_id' => (int) $donorId,
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
        ]);

        PushSubscription::where('endpoint', $validated['endpoint'])->delete();

        return response()->json(['status' => 'unsubscribed']);
    }

    public function sendBroadcast(Request $request, WebPushService $webPush): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:250'],
            'url' => ['nullable', 'string', 'max:250'],
            'target_group' => ['required', 'in:all,donor,admin'],
            'image' => ['nullable', 'image', 'max:2048'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);

        if (! $webPush->isConfigured()) {
            return back()->with('error', 'VAPID keys Web Push belum dikonfigurasi.');
        }

        $imageUrl = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('push-broadcasts', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        $roleGroup = $validated['target_group'] === 'all' ? null : $validated['target_group'];
        $result = $webPush->sendNotification(
            $validated['title'],
            $validated['body'],
            $validated['url'] ?: '/',
            $roleGroup,
            $imageUrl,
            null,
            $request->user()?->id
        );

        return back()->with(
            'success',
            "Push notifikasi diproses: {$result['sent']} terkirim, {$result['failed']} gagal, {$result['expired']} kedaluwarsa dihapus."
        );
    }
}
