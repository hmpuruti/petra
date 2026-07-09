<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const EXPORTABLE = ['donations', 'by_channel', 'by_fund', 'by_campaign', 'by_project', 'pledge_aging'];

    public function index(ReportService $reports): Response
    {
        return Inertia::render('Reports/Index', [
            'trend' => $reports->monthlyTrend(),
            'byChannel' => $reports->byChannel(),
            'byFund' => $reports->byFund(),
            'byCampaign' => $reports->byCampaign(),
            'byProject' => $reports->byProject(),
            'aging' => $reports->pledgeAging(),
            'reconciliation' => $reports->reconciliationSummary(),
            'exportable' => self::EXPORTABLE,
        ]);
    }

    /**
     * Stream a report as CSV. Every export is written to the audit trail
     * (spec 11: log who exported donor/payment data and when).
     */
    public function export(Request $request, string $report, ReportService $reports): StreamedResponse
    {
        abort_unless(in_array($report, self::EXPORTABLE, true), 404);

        $rows = $reports->exportRows($report);

        activity()
            ->causedBy($request->user())
            ->withProperties(['report' => $report, 'rows' => count($rows) - 1])
            ->log('report_exported');

        $filename = 'petra-'.str_replace('_', '-', $report).'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
