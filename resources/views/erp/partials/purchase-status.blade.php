@if ($purchase->status === 'cancelled')
    <span class="badge text-bg-secondary">Cancelled</span>
@elseif ($purchase->isFullyPaid())
    <span class="badge erp-badge-completed">Completed</span>
@elseif ($purchase->isDefaulter())
    <span class="badge erp-badge-overdue">Behind by @naira($purchase->arrears())</span>
@else
    <span class="badge erp-badge-pending">Paying</span>
@endif
