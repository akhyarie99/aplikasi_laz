<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ProgramReportExport;
use App\Http\Controllers\Controller;
use App\Models\FundCategory;
use App\Models\Program;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService): Response
    {
        $report = $reportService->getReportData($request->only([
            'start_date',
            'end_date',
            'category_id',
            'channel',
        ]));

        $categories = FundCategory::orderBy('id')->get();

        return Inertia::render('Admin/Reports/ProgramReport', [
            'report' => $report,
            'categories' => $categories,
        ]);
    }

    public function programTransactions(Request $request, Program $program, ReportService $reportService): JsonResponse
    {
        $items = $reportService->getProgramTransactions($program->id, $request->only([
            'start_date',
            'end_date',
            'channel',
        ]));

        return response()->json([
            'program' => [
                'id' => $program->id,
                'code' => $program->code,
                'title' => $program->title,
            ],
            'transactions' => $items->map(fn ($item) => [
                'invoice_number' => $item->transaction->invoice_number,
                'donor_name' => $item->transaction->donor?->name ?? '-',
                'phone_whatsapp' => $item->transaction->donor?->phone_whatsapp ?? '-',
                'is_anonymous' => $item->transaction->is_anonymous,
                'amount' => (int) $item->amount,
                'payment_type' => $item->transaction->payment_type,
                'payment_channel' => $item->transaction->payment_channel,
                'paid_at' => $item->transaction->paid_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'prayer_message' => $item->prayer_message,
            ]),
        ]);
    }

    public function exportExcel(Request $request, ReportService $reportService): BinaryFileResponse
    {
        $filters = $request->only(['start_date', 'end_date', 'category_id', 'channel']);
        $resolved = $reportService->resolveFilters($filters);
        $filename = "Laporan-Donasi-LAZ-{$resolved['start_date']}-sd-{$resolved['end_date']}.xlsx";

        return Excel::download(new ProgramReportExport($reportService, $filters), $filename);
    }

    public function exportPdf(Request $request, ReportService $reportService): HttpResponse
    {
        $filters = $request->only(['start_date', 'end_date', 'category_id', 'channel']);
        $report = $reportService->getReportData($filters);

        $pdf = Pdf::loadView('pdf.program-report', [
            'report' => $report,
        ])->setPaper('a4', 'landscape');

        $filename = "Laporan-Donasi-LAZ-{$report['filters']['start_date']}-sd-{$report['filters']['end_date']}.pdf";

        return $pdf->download($filename);
    }
}
