<div class="card-clean">
    <div class="p-3 border-bottom d-flex justify-content-between">
        <div>
            <div class="fw-bold">Recent Sales Invoices</div>
            <div class="small text-secondary">Latest invoices for this {{ $partyType }}</div>
        </div>
        @if($partyType === 'customer')
            <a href="{{ route('sales.index', ['customer_id' => $customer->id]) }}"
            class="btn btn-sm btn-outline-secondary">View All</a>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-clean">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th class="text-end">Net</th>
                    <th class="text-end">Due</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentSales as $sale)
                    <tr>
                        <td><a class="fw-semibold"
                                href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
                        <td>{{ $sale->invoice_date?->format('d M Y') }}</td>
                        <td>@if($sale->status === 'cancelled')<span
                        class="badge badge-soft-neutral">Cancelled</span>@else<x-status-badge
                                :status="$sale->payment_status" />@endif</td>
                        <td
                            class="text-end {{ $sale->status === 'cancelled' ? 'text-decoration-line-through text-secondary' : '' }}">
                            Rs. {{ number_format((float) $sale->net_amount, 0) }}</td>
                        <td class="text-end {{ (float) $sale->collectible_balance > 0 ? 'text-danger' : '' }}">Rs.
                            {{ number_format((float) $sale->collectible_balance, 0) }}</td>
                </tr>@empty<tr>
                    <td colspan="5"><x-empty-state title="No sales invoices yet." /></td>
                </tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
