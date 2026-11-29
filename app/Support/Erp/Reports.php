<?php

namespace App\Support\Erp;

use App\Models\Erp\Payment;
use App\Models\Erp\Purchase;
use App\Models\Erp\Staff;
use Illuminate\Support\Collection;

class Reports
{
    /**
     * Per marketer: properties sold, total sales value and amount collected.
     */
    public static function salesPerformance(): Collection
    {
        $sales = Purchase::notCancelled()
            ->whereNotNull('marketer_id')
            ->selectRaw('marketer_id, count(*) as sold, sum(total_amount) as sales_value')
            ->groupBy('marketer_id')
            ->get()
            ->keyBy('marketer_id');

        $collected = Payment::query()
            ->join('erp_purchases', 'erp_purchases.id', '=', 'erp_payments.purchase_id')
            ->where('erp_purchases.status', '!=', 'cancelled')
            ->whereNotNull('erp_purchases.marketer_id')
            ->selectRaw('erp_purchases.marketer_id, sum(erp_payments.amount) as collected, count(erp_payments.id) as transactions')
            ->groupBy('erp_purchases.marketer_id')
            ->get()
            ->keyBy('marketer_id');

        return Staff::whereIn('id', $sales->keys())->get()
            ->map(fn (Staff $staff) => (object) [
                'staff' => $staff,
                'sold' => (int) $sales[$staff->id]->sold,
                'sales_value' => (float) $sales[$staff->id]->sales_value,
                'collected' => (float) ($collected[$staff->id]->collected ?? 0),
                'transactions' => (int) ($collected[$staff->id]->transactions ?? 0),
            ])
            ->sortByDesc('sales_value')
            ->values();
    }

    /**
     * Purchases behind their instalment plan, most behind first.
     */
    public static function defaulters(?int $estateId = null): Collection
    {
        return Purchase::notCancelled()
            ->with(['client', 'estate', 'plot'])
            ->withSum('payments', 'amount')
            ->when($estateId, fn ($q) => $q->where('estate_id', $estateId))
            ->get()
            ->filter->isDefaulter()
            ->sortByDesc(fn (Purchase $p) => $p->arrears())
            ->values();
    }
}
