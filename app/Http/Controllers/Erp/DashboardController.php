<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Broadcast;
use App\Models\Erp\Client;
use App\Models\Erp\Estate;
use App\Models\Erp\Payment;
use App\Models\Erp\Plot;
use App\Models\Erp\Purchase;
use App\Support\Erp\Reports;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $staff = Auth::guard('erp')->user();

        $data = [
            'staff' => $staff,
            'broadcasts' => Broadcast::with('sender')->latest()->take(5)->get(),
            'comingNext' => $staff->isMd() ? [] : (config('erp.coming_next')[$staff->role] ?? []),
        ];

        if ($staff->allows('estates.view') || $staff->allows('clients.view') || $staff->allows('payments.view')) {
            $data['stats'] = [
                'estates' => Estate::count(),
                'clients' => Client::count(),
                'plots' => Plot::count(),
                'plots_allocated' => Plot::allocated()->count(),
                'plots_available' => Plot::available()->count(),
                'transactions' => Payment::count(),
                'transactions_value' => (float) Payment::sum('amount'),
                'month_transactions' => Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                'month_value' => (float) Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            ];
        }

        if ($staff->allows('payments.view')) {
            $data['recentPayments'] = Payment::with('purchase.client', 'purchase.estate')->latest()->take(6)->get();
        }

        if ($staff->allows('reports.defaulters')) {
            $data['defaultersCount'] = Purchase::notCancelled()->withSum('payments', 'amount')->get()
                ->filter->isDefaulter()->count();
        }

        if ($staff->allows('reports.sales')) {
            $data['salesTop'] = Reports::salesPerformance()->take(5);
        }

        return view('erp.dashboard', $data);
    }
}
