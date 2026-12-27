@props(['status', 'label' => null])
@php
    $tone = match (strtolower((string) $status)) {
        'paid', 'invoiced', 'posted', 'completed', 'active', 'settled', 'final', 'open' => 'success',
        'pending', 'unbilled', 'partial', 'partially_settled' => 'warning',
        'unpaid', 'rejected', 'failed' => 'danger',
        'submitted', 'received', 'replacement_issued', 'ledger_posted' => 'info',
        default => 'neutral',
    };
@endphp
<span {{ $attributes->class(['badge', 'badge-soft-'.$tone]) }}>{{ $label ?? ucwords(str_replace('_', ' ', (string) $status)) }}</span>
