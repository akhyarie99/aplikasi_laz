<?php

namespace App\Services;

use App\Models\Disbursement;
use App\Models\Program;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Resolve filter parameters with defaults for current month (Asia/Jakarta).
     */
    public function resolveFilters(array $filters = []): array
    {
        $now = Carbon::now('Asia/Jakarta');

        $startDate = ! empty($filters['start_date'])
            ? Carbon::parse($filters['start_date'], 'Asia/Jakarta')->toDateString()
            : $now->copy()->startOfMonth()->toDateString();

        $endDate = ! empty($filters['end_date'])
            ? Carbon::parse($filters['end_date'], 'Asia/Jakarta')->toDateString()
            : $now->copy()->endOfMonth()->toDateString();

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'category_id' => ! empty($filters['category_id']) ? (int) $filters['category_id'] : null,
            'channel' => ! empty($filters['channel']) ? (string) $filters['channel'] : 'all',
        ];
    }

    /**
     * Build complete real-time financial report data separated per program + Grand Total.
     */
    public function getReportData(array $rawFilters = []): array
    {
        $filters = $this->resolveFilters($rawFilters);
        $startAt = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        $programsQuery = Program::with('category')->orderBy('code');
        if ($filters['category_id']) {
            $programsQuery->where('category_id', $filters['category_id']);
        }
        $programs = $programsQuery->get();

        $paidTransactions = Transaction::with(['items'])
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$startAt, $endAt]);

        $this->applyChannelFilter($paidTransactions, $filters['channel']);

        $transactions = $paidTransactions->get();

        // Aggregate per program with proportional MDR allocation when a transaction has multiple items
        $programStats = [];
        $uniqueDonorsByAll = [];
        $channelStats = [];

        foreach ($programs as $program) {
            $programStats[$program->id] = [
                'program_id' => $program->id,
                'code' => $program->code,
                'title' => $program->title,
                'category_name' => $program->category?->name ?? '-',
                'category_code' => $program->category?->code ?? '-',
                'transaction_ids' => [],
                'gross_amount' => 0,
                'admin_fee' => 0,
                'net_amount' => 0,
                'target_amount' => (int) $program->target_amount,
                'disbursed_amount' => 0,
            ];
        }

        $totalMatchedTransactions = 0;

        foreach ($transactions as $transaction) {
            $matchingItems = $transaction->items->filter(function (TransactionItem $item) use ($programStats) {
                return isset($programStats[$item->program_id]);
            });

            if ($matchingItems->isEmpty()) {
                continue;
            }

            $totalMatchedTransactions++;
            $uniqueDonorsByAll[$transaction->donor_id] = true;

            $txGross = max(1, (int) $transaction->gross_amount);
            $txFee = (int) $transaction->admin_fee;
            $remainingFeeToAllocate = $txFee;
            $itemList = $matchingItems->values();
            $lastIdx = $itemList->count() - 1;

            $txMatchedGross = 0;
            $txMatchedFee = 0;

            foreach ($itemList as $idx => $item) {
                $itemGross = (int) $item->amount;
                if ($idx === $lastIdx && $matchingItems->count() === $transaction->items->count()) {
                    $itemFee = $remainingFeeToAllocate;
                } else {
                    $itemFee = (int) round(($itemGross / $txGross) * $txFee);
                    $itemFee = min($itemFee, $remainingFeeToAllocate);
                    $remainingFeeToAllocate -= $itemFee;
                }

                $itemNet = max(0, $itemGross - $itemFee);

                $programStats[$item->program_id]['transaction_ids'][$transaction->id] = true;
                $programStats[$item->program_id]['gross_amount'] += $itemGross;
                $programStats[$item->program_id]['admin_fee'] += $itemFee;
                $programStats[$item->program_id]['net_amount'] += $itemNet;

                $txMatchedGross += $itemGross;
                $txMatchedFee += $itemFee;
            }

            $channelKey = $transaction->payment_type . ':' . strtolower($transaction->payment_channel);
            if (! isset($channelStats[$channelKey])) {
                $channelStats[$channelKey] = [
                    'payment_type' => $transaction->payment_type,
                    'payment_channel' => $transaction->payment_channel,
                    'label' => $this->formatChannelLabel($transaction->payment_type, $transaction->payment_channel),
                    'transaction_count' => 0,
                    'gross_amount' => 0,
                    'admin_fee' => 0,
                    'net_amount' => 0,
                ];
            }

            $channelStats[$channelKey]['transaction_count']++;
            $channelStats[$channelKey]['gross_amount'] += $txMatchedGross;
            $channelStats[$channelKey]['admin_fee'] += $txMatchedFee;
            $channelStats[$channelKey]['net_amount'] += max(0, $txMatchedGross - $txMatchedFee);
        }

        // Disbursements per program within the selected date range
        $disbursements = Disbursement::query()
            ->whereIn('program_id', $programs->pluck('id'))
            ->whereBetween('disbursed_at', [$filters['start_date'], $filters['end_date']])
            ->selectRaw('program_id, SUM(amount) as total_disbursed')
            ->groupBy('program_id')
            ->pluck('total_disbursed', 'program_id');

        $programRows = [];
        $grandTotal = [
            'transaction_count' => $totalMatchedTransactions,
            'gross_amount' => 0,
            'admin_fee' => 0,
            'net_amount' => 0,
            'target_amount' => 0,
            'disbursed_amount' => 0,
            'remaining_balance' => 0,
        ];

        foreach ($programStats as $programId => $row) {
            $disbursed = (int) ($disbursements[$programId] ?? 0);
            $net = $row['net_amount'];
            $remaining = $net - $disbursed;
            $target = $row['target_amount'];
            $achievement = $target > 0 ? round(($row['gross_amount'] / $target) * 100, 1) : 0.0;

            $formattedRow = [
                'program_id' => $programId,
                'code' => $row['code'],
                'title' => $row['title'],
                'category_name' => $row['category_name'],
                'category_code' => $row['category_code'],
                'transaction_count' => count($row['transaction_ids']),
                'gross_amount' => $row['gross_amount'],
                'admin_fee' => $row['admin_fee'],
                'net_amount' => $net,
                'target_amount' => $target,
                'achievement_percent' => $achievement,
                'disbursed_amount' => $disbursed,
                'remaining_balance' => $remaining,
            ];

            $programRows[] = $formattedRow;

            $grandTotal['gross_amount'] += $formattedRow['gross_amount'];
            $grandTotal['admin_fee'] += $formattedRow['admin_fee'];
            $grandTotal['net_amount'] += $formattedRow['net_amount'];
            $grandTotal['target_amount'] += $formattedRow['target_amount'];
            $grandTotal['disbursed_amount'] += $formattedRow['disbursed_amount'];
            $grandTotal['remaining_balance'] += $formattedRow['remaining_balance'];
        }

        $grandTotal['achievement_percent'] = $grandTotal['target_amount'] > 0
            ? round(($grandTotal['gross_amount'] / $grandTotal['target_amount']) * 100, 1)
            : 0.0;

        return [
            'filters' => $filters,
            'summary' => [
                'gross_total' => $grandTotal['gross_amount'],
                'mdr_total' => $grandTotal['admin_fee'],
                'net_total' => $grandTotal['net_amount'],
                'transaction_count' => $totalMatchedTransactions,
                'unique_donor_count' => count($uniqueDonorsByAll),
                'disbursement_total' => $grandTotal['disbursed_amount'],
                'remaining_balance' => $grandTotal['remaining_balance'],
            ],
            'programs' => $programRows,
            'grand_total' => $grandTotal,
            'channels' => array_values($channelStats),
        ];
    }

    /**
     * Get detailed paid transactions for a specific program (for drill-down & Excel Sheet 2).
     */
    public function getProgramTransactions(int $programId, array $rawFilters = []): Collection
    {
        $filters = $this->resolveFilters($rawFilters);
        $startAt = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        $query = TransactionItem::with(['transaction.donor', 'program.category'])
            ->where('program_id', $programId)
            ->whereHas('transaction', function ($q) use ($startAt, $endAt, $filters) {
                $q->where('status', 'paid')
                    ->whereBetween('paid_at', [$startAt, $endAt]);
                $this->applyChannelFilter($q, $filters['channel']);
            });

        return $query->get()->sortByDesc(fn ($item) => $item->transaction->paid_at)->values();
    }

    /**
     * Get all paid transaction items matching filters (for Excel Sheet 2 export).
     */
    public function getFilteredTransactionItems(array $rawFilters = []): Collection
    {
        $filters = $this->resolveFilters($rawFilters);
        $startAt = Carbon::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::parse($filters['end_date'], 'Asia/Jakarta')->endOfDay();

        $query = TransactionItem::with(['transaction.donor', 'program.category'])
            ->whereHas('transaction', function ($q) use ($startAt, $endAt, $filters) {
                $q->where('status', 'paid')
                    ->whereBetween('paid_at', [$startAt, $endAt]);
                $this->applyChannelFilter($q, $filters['channel']);
            });

        if ($filters['category_id']) {
            $query->whereHas('program', fn ($q) => $q->where('category_id', $filters['category_id']));
        }

        return $query->get()->sortByDesc(fn ($item) => $item->transaction->paid_at)->values();
    }

    /**
     * Daily donation trend over the last N days for Chart.js on Admin Dashboard.
     */
    public function getTrendData(int $days = 14): array
    {
        $end = Carbon::now('Asia/Jakarta')->endOfDay();
        $start = Carbon::now('Asia/Jakarta')->subDays($days - 1)->startOfDay();

        $transactions = Transaction::where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'gross_amount', 'net_amount']);

        $buckets = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now('Asia/Jakarta')->subDays($i)->toDateString();
            $buckets[$date] = [
                'date' => $date,
                'label' => Carbon::parse($date)->translatedFormat('d M'),
                'gross' => 0,
                'net' => 0,
            ];
        }

        foreach ($transactions as $tx) {
            $date = $tx->paid_at->timezone('Asia/Jakarta')->toDateString();
            if (isset($buckets[$date])) {
                $buckets[$date]['gross'] += (int) $tx->gross_amount;
                $buckets[$date]['net'] += (int) $tx->net_amount;
            }
        }

        return array_values($buckets);
    }

    /**
     * Monthly donation trend over the last N months for Admin Dashboard.
     */
    public function getMonthlyTrendData(int $months = 6): array
    {
        $end = Carbon::now('Asia/Jakarta')->endOfMonth();
        $start = Carbon::now('Asia/Jakarta')->subMonths($months - 1)->startOfMonth();

        $transactions = Transaction::where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['paid_at', 'gross_amount', 'net_amount']);

        $buckets = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $dt = Carbon::now('Asia/Jakarta')->subMonths($i);
            $key = $dt->format('Y-m');
            $buckets[$key] = [
                'month' => $key,
                'label' => $dt->translatedFormat('M'),
                'gross' => 0,
                'net' => 0,
            ];
        }

        foreach ($transactions as $tx) {
            $key = $tx->paid_at->timezone('Asia/Jakarta')->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['gross'] += (int) $tx->gross_amount;
                $buckets[$key]['net'] += (int) $tx->net_amount;
            }
        }

        return array_values($buckets);
    }

    protected function applyChannelFilter($query, string $channel): void
    {
        if ($channel === 'online') {
            $query->where('payment_type', '!=', 'offline');
        } elseif ($channel === 'offline') {
            $query->where('payment_type', 'offline');
        } elseif ($channel !== 'all' && $channel !== '') {
            $query->where('payment_channel', $channel);
        }
    }

    protected function formatChannelLabel(string $paymentType, string $paymentChannel): string
    {
        if ($paymentType === 'offline') {
            return 'Offline / ' . ucfirst($paymentChannel);
        }

        if ($paymentType === 'qris') {
            return 'QRIS Dinamis';
        }

        if ($paymentType === 'bank_transfer') {
            if (str_starts_with(strtolower($paymentChannel), 'moota_')) {
                return 'Transfer Bank ' . strtoupper(substr($paymentChannel, 6)) . ' (Moota)';
            }

            return 'Virtual Account ' . strtoupper($paymentChannel);
        }

        return ucfirst($paymentType) . ' (' . strtoupper($paymentChannel) . ')';
    }
}
