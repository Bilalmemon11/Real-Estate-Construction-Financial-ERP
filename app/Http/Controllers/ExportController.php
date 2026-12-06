<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Receivable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function csv(Request $request): StreamedResponse
    {
        $type = $request->input('type', 'receivables') === 'expenses' ? 'expenses' : 'receivables';
        $projectId = $request->filled('project_id') && $request->input('project_id') !== 'all'
            ? (int) $request->input('project_id')
            : null;
        $category = $request->input('category');
        $paymentMode = $request->input('payment_mode');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $search = trim((string) $request->input('search', ''));

        $filename = sprintf('buildledger_%s_%s.csv', $type, now()->format('Ymd_His'));

        return response()->streamDownload(function () use ($type, $projectId, $category, $paymentMode, $startDate, $endDate, $search) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            if ($type === 'receivables') {
                fputcsv($handle, [
                    'ID',
                    'Date',
                    'Project',
                    'Client / Investor',
                    'Unit / Plot Ref',
                    'Category',
                    'Payment Mode',
                    'Bank / Cheque Ref',
                    'Amount (PKR)',
                    'Notes',
                ]);

                $query = Receivable::query()->with('project:id,name');
                if ($projectId) {
                    $query->where('project_id', $projectId);
                }
                if ($category && $category !== 'all') {
                    $query->where('category', $category);
                }
                if ($paymentMode && $paymentMode !== 'all') {
                    $query->where('payment_mode', $paymentMode);
                }
                if ($startDate) {
                    $query->whereDate('transaction_date', '>=', $startDate);
                }
                if ($endDate) {
                    $query->whereDate('transaction_date', '<=', $endDate);
                }
                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('payer_name', 'like', "%{$search}%")
                            ->orWhere('unit_reference', 'like', "%{$search}%")
                            ->orWhere('reference_no', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%");
                    });
                }

                $total = 0.0;
                foreach ($query->orderByDesc('transaction_date')->orderByDesc('id')->cursor() as $row) {
                    $total += (float) $row->amount;
                    fputcsv($handle, [
                        $row->id,
                        $row->transaction_date?->format('Y-m-d'),
                        $row->project?->name ?? '',
                        $row->payer_name,
                        $row->unit_reference ?? '',
                        $row->category,
                        strtoupper($row->payment_mode),
                        $row->reference_no ?? '',
                        number_format((float) $row->amount, 2, '.', ''),
                        $row->notes ?? '',
                    ]);
                }

                fputcsv($handle, ['', '', '', '', '', '', '', 'TOTAL (PKR)', number_format($total, 2, '.', ''), '']);
            } else {
                fputcsv($handle, [
                    'ID',
                    'Date',
                    'Project',
                    'Vendor / Contractor',
                    'Category',
                    'Payment Mode',
                    'Receipt / Voucher No',
                    'Amount (PKR)',
                    'Notes',
                ]);

                $query = Expense::query()->with('project:id,name');
                if ($projectId) {
                    $query->where('project_id', $projectId);
                }
                if ($category && $category !== 'all') {
                    $query->where('category', $category);
                }
                if ($paymentMode && $paymentMode !== 'all') {
                    $query->where('payment_mode', $paymentMode);
                }
                if ($startDate) {
                    $query->whereDate('transaction_date', '>=', $startDate);
                }
                if ($endDate) {
                    $query->whereDate('transaction_date', '<=', $endDate);
                }
                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('vendor_name', 'like', "%{$search}%")
                            ->orWhere('voucher_no', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%");
                    });
                }

                $total = 0.0;
                foreach ($query->orderByDesc('transaction_date')->orderByDesc('id')->cursor() as $row) {
                    $total += (float) $row->amount;
                    fputcsv($handle, [
                        $row->id,
                        $row->transaction_date?->format('Y-m-d'),
                        $row->project?->name ?? '',
                        $row->vendor_name,
                        $row->category,
                        strtoupper($row->payment_mode),
                        $row->voucher_no ?? '',
                        number_format((float) $row->amount, 2, '.', ''),
                        $row->notes ?? '',
                    ]);
                }

                fputcsv($handle, ['', '', '', '', '', '', 'TOTAL (PKR)', number_format($total, 2, '.', ''), '']);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
