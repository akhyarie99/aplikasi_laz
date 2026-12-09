<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Models\PwaInstall;
use Inertia\Inertia;
use Inertia\Response;

class MarketingAnalyticsController extends Controller
{
    public function index(): Response
    {
        $totalInstalls = PwaInstall::count();
        $activeInstalls30d = PwaInstall::where('last_seen_at', '>=', now('Asia/Jakarta')->subDays(30))->count();

        $platformBreakdown = PwaInstall::query()
            ->selectRaw('platform, COUNT(*) as total')
            ->groupBy('platform')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['platform' => $r->platform, 'total' => (int) $r->total]);

        $browserBreakdown = PwaInstall::query()
            ->selectRaw('browser, COUNT(*) as total')
            ->groupBy('browser')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['browser' => $r->browser, 'total' => (int) $r->total]);

        $totalSubscribers = PushSubscription::count();
        $donorSubscribers = PushSubscription::where('role_group', 'donor')->count();
        $adminSubscribers = PushSubscription::where('role_group', 'admin')->count();

        $totalSent = (int) PushCampaign::sum('sent_count');
        $totalDelivered = (int) PushCampaign::sum('delivered_count');
        $totalClicked = (int) PushCampaign::sum('clicked_count');

        $deliveryRate = $totalSent > 0
            ? min(100.0, round(($totalDelivered / $totalSent) * 100, 1))
            : 0.0;

        $openBase = $totalDelivered > 0 ? $totalDelivered : $totalSent;
        $openRate = $openBase > 0
            ? min(100.0, round(($totalClicked / $openBase) * 100, 1))
            : 0.0;

        $campaigns = PushCampaign::with('announcement')
            ->latest('sent_at')
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (PushCampaign $c) => [
                'id' => $c->id,
                'uuid' => $c->uuid,
                'title' => $c->title,
                'target_url' => $c->target_url,
                'target_group' => $c->target_group,
                'sent_count' => (int) $c->sent_count,
                'failed_count' => (int) $c->failed_count,
                'expired_count' => (int) $c->expired_count,
                'delivered_count' => (int) $c->delivered_count,
                'clicked_count' => (int) $c->clicked_count,
                'delivery_rate' => $c->deliveryRate(),
                'open_rate' => $c->openRate(),
                'sent_at' => $c->sent_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ]);

        $topInfos = Announcement::query()
            ->orderByDesc('views_count')
            ->limit(10)
            ->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'slug' => $a->slug,
                'category' => $a->category,
                'views_count' => (int) $a->views_count,
                'wa_clicks_count' => (int) $a->wa_clicks_count,
                'last_pushed_at' => $a->last_pushed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ]);

        return Inertia::render('Admin/Analytics/Marketing', [
            'kpi' => [
                'total_installs' => $totalInstalls,
                'active_installs_30d' => $activeInstalls30d,
                'total_subscribers' => $totalSubscribers,
                'donor_subscribers' => $donorSubscribers,
                'admin_subscribers' => $adminSubscribers,
                'total_campaigns' => PushCampaign::count(),
                'total_sent' => $totalSent,
                'total_delivered' => $totalDelivered,
                'total_clicked' => $totalClicked,
                'delivery_rate' => $deliveryRate,
                'open_rate' => $openRate,
                'total_info_views' => (int) Announcement::sum('views_count'),
                'total_wa_clicks' => (int) Announcement::sum('wa_clicks_count'),
            ],
            'platformBreakdown' => $platformBreakdown,
            'browserBreakdown' => $browserBreakdown,
            'campaigns' => $campaigns,
            'topInfos' => $topInfos,
        ]);
    }
}
