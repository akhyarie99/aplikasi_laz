<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\ReportService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(ReportService $reportService): Response
    {
        $reportData = $reportService->getReportData();
        $trend = $reportService->getTrendData(14);
        $monthlyTrend = $reportService->getMonthlyTrendData(6);
        $activeProgramsCount = \App\Models\Program::where('status', 'active')->count();

        $latestTransactions = Transaction::with(['donor', 'items.program'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Transaction $tx) => [
                'id' => $tx->id,
                'invoice_number' => $tx->invoice_number,
                'donor_name' => $tx->donor?->name ?? 'Donatur',
                'is_anonymous' => $tx->is_anonymous,
                'program_titles' => $tx->items->pluck('program.title')->filter()->implode(', '),
                'gross_amount' => (int) $tx->gross_amount,
                'net_amount' => (int) $tx->net_amount,
                'payment_type' => $tx->payment_type,
                'payment_channel' => $tx->payment_channel,
                'status' => $tx->status,
                'created_at' => $tx->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ]);

        return Inertia::render('Admin/Dashboard', [
            'summary' => $reportData['summary'],
            'grandTotal' => $reportData['grand_total'],
            'activeProgramsCount' => $activeProgramsCount,
            'filters' => $reportData['filters'],
            'trend' => $trend,
            'monthlyTrend' => $monthlyTrend,
            'latestTransactions' => $latestTransactions,
        ]);
    }
}
