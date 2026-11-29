<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\EmailLog;
use App\Models\Erp\Estate;
use App\Support\Erp\Reports;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function defaulters(Request $request): View
    {
        $estateId = $request->integer('estate_id') ?: null;

        return view('erp.reports.defaulters', [
            'defaulters' => Reports::defaulters($estateId),
            'estates' => Estate::orderBy('name')->get(),
            'estateId' => $estateId,
        ]);
    }

    public function sales(): View
    {
        return view('erp.reports.sales', ['rows' => Reports::salesPerformance()]);
    }

    /** Payment Reporters: receipts and documents emailed to clients. */
    public function emails(Request $request): View
    {
        $status = $request->input('status');
        $kind = $request->input('kind');

        $logs = EmailLog::with(['client', 'payment', 'document', 'sender'])
            ->when(in_array($status, ['sent', 'failed'], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($kind, ['receipt', 'document'], true), fn ($q) => $q->where('kind', $kind))
            ->latest()
            ->paginate(40)
            ->withQueryString();

        return view('erp.reports.emails', [
            'logs' => $logs,
            'status' => $status,
            'kind' => $kind,
            'failedCount' => EmailLog::where('status', 'failed')->count(),
        ]);
    }
}
