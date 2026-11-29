@if ($q->status === 'closed')
    <span class="badge text-bg-secondary">Closed</span>
@elseif ($q->status === 'responded')
    <span class="badge erp-badge-completed">Answered</span>
@elseif ($q->isOverdue())
    <span class="badge erp-badge-overdue">Response overdue</span>
@else
    <span class="badge erp-badge-pending">Awaiting response</span>
@endif
