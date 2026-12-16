<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Exports\FinanceReportExport;
use App\Modules\Finance\Services\FinanceReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class FinanceExportController
{
    /**
     * @return array{title:string, headings:list<string>, rows:list<list<mixed>>, totals:array<string,string>}
     */
    private function dataset(string $report, string $from, string $to): array
    {
        $service = app(FinanceReportService::class);

        if ($report === 'income') {
            $data = $service->incomeStatement($from, $to);

            return [
                'title' => 'Laba Rugi',
                'headings' => ['Kode', 'Akun', 'Tipe', 'Debit', 'Kredit'],
                'rows' => $data['revenue']->concat($data['expenses'])->map(fn ($row) => [
                    $row->code, $row->name, $row->type, $row->debit, $row->credit,
                ])->values()->all(),
                'totals' => [
                    'Pendapatan' => $data['total_revenue'],
                    'Beban' => $data['total_expense'],
                    'Laba/Rugi' => $data['net'],
                ],
            ];
        }

        if ($report === 'cash') {
            $data = $service->cashFlow($from, $to);

            return [
                'title' => 'Arus Kas',
                'headings' => ['Kode', 'Akun', 'Kas Masuk', 'Kas Keluar'],
                'rows' => $data['accounts']->map(fn ($row) => [$row->code, $row->name, $row->inflow, $row->outflow])->all(),
                'totals' => [
                    'Saldo awal' => $data['beginning'],
                    'Kas masuk' => $data['inflow'],
                    'Kas keluar' => $data['outflow'],
                    'Saldo akhir' => $data['ending'],
                ],
            ];
        }

        return [
            'title' => 'Neraca Saldo',
            'headings' => ['Kode', 'Akun', 'Tipe', 'Debit', 'Kredit'],
            'rows' => $service->trialBalance($from, $to)->map(fn ($row) => [
                $row->code, $row->name, $row->type, $row->debit, $row->credit,
            ])->all(),
            'totals' => [],
        ];
    }

    public function pdf(Request $request, FinanceReportService $service): Response
    {
        abort_unless(auth()->user()?->can('finance.report.view'), 403);

        $from = (string) $request->query('from', now()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', now()->toDateString());
        $report = (string) $request->query('report', 'trial');

        $data = $this->dataset($report, $from, $to);

        $pdf = Pdf::loadView('pdf.finance-report', $data + ['from' => $from, 'to' => $to]);

        return $pdf->download('laporan-'.$report.'-'.$from.'-'.$to.'.pdf');
    }

    public function excel(Request $request): Response
    {
        abort_unless(auth()->user()?->can('finance.report.view'), 403);

        $from = (string) $request->query('from', now()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', now()->toDateString());
        $report = (string) $request->query('report', 'trial');

        $data = $this->dataset($report, $from, $to);

        return Excel::download(
            new FinanceReportExport($data['headings'], $data['rows'], $data['title']),
            'laporan-'.$report.'-'.$from.'-'.$to.'.xlsx',
        );
    }
}
