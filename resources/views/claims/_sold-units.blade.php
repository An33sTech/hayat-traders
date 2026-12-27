@php
    $remaining = $item->available_claim_quantity;
    $used = $item->claims->where('status', '!=', 'cancelled');
@endphp
<div class="d-flex flex-column align-items-start gap-1 mt-2">
    @if ($sale->status === 'active' && $remaining && auth()->user()->hasPermission('claims.create'))
        @foreach (array_unique($item->invoice_codes) as $code)
            @unless ($used->containsStrict('invoice_unit_code', $code))
                <a class="btn btn-sm btn-outline-primary" href="{{ route('claims.create', ['sale_item_id' => $item->id, 'code' => $code]) }}">
                    Create warranty claim &middot; {{ $code }}
                </a>
            @endunless
        @endforeach
        @if ($item->quantity - count($item->invoice_codes) > $used->whereNull('invoice_unit_code')->count())
            <a class="btn btn-sm btn-outline-primary" href="{{ route('claims.create', ['sale_item_id' => $item->id]) }}">Create claim for unit without recorded serial</a>
        @endif
    @endif
    @if (auth()->user()->hasPermission('claims.view'))
        @foreach ($item->claims as $history)
            <a class="small" href="{{ route('claims.show', $history) }}">{{ $history->claim_number }}
                &middot; {{ $history->serial_number ?: 'Serial unrecorded' }}
                @if ($history->replacement_serial) &rarr; {{ $history->replacement_serial }} @endif
                &middot; {{ $history->recovery_label }}</a>
        @endforeach
    @endif
    @if (! $remaining && $sale->status === 'active')
        <span class="small text-secondary">All units returned or claimed</span>
    @endif
</div>
