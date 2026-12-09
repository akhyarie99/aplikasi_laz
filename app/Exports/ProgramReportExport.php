<?php

namespace App\Exports;

use App\Exports\Sheets\ProgramSummarySheet;
use App\Exports\Sheets\TransactionDetailSheet;
use App\Services\ReportService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ProgramReportExport implements WithMultipleSheets
{
    public function __construct(
        protected ReportService $reportService,
        protected array $filters = []
    ) {
    }

    public function sheets(): array
    {
        $reportData = $this->reportService->getReportData($this->filters);
        $items = $this->reportService->getFilteredTransactionItems($this->filters);

        return [
            new ProgramSummarySheet($reportData),
            new TransactionDetailSheet($items),
        ];
    }
}
