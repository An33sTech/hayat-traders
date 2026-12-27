@php
    // Supplier balances use the opposite sign from customer balances.
    $balance = (float) $sale->resulting_balance_snapshot * ($sale->supplier_id ? -1 : 1);
    $showBalance = $sale->supplier_id ? auth()->user()->hasPermission('suppliers.view') : (bool) $sale->customer;
@endphp
<table class="summary-table">
    @if ((float) $sale->discount_amount > 0 || (float) $sale->scrap_amount > 0)
        <tr>
            <td class="sum-label">Subtotal:</td>
            <td class="sum-val">Rs. {{ number_format((float) $sale->subtotal, 0) }}</td>
        </tr>
    @endif
    @if ((float) $sale->discount_amount > 0)
        <tr>
            <td class="sum-label">Discount:</td>
            <td class="sum-val">- Rs.
                {{ number_format((float) $sale->discount_amount, 0) }}
            </td>
        </tr>
    @endif
    @if ((float) $sale->scrap_amount > 0)
        <tr>
            <td class="sum-label">Scrap Adj:</td>
            <td class="sum-val">- Rs. {{ number_format((float) $sale->scrap_amount, 0) }}
            </td>
        </tr>
    @endif
    <tr class="total-row">
        <td class="sum-label" style="color:#d61821;">Total:</td>
        <td class="sum-val" style="color:#d61821;">Rs.
            {{ number_format((float) $sale->total_amount, 0) }}
        </td>
    </tr>
    <tr>
        <td class="sum-label">Cash / Paid:</td>
        <td class="sum-val">Rs. {{ number_format((float) $sale->initial_received_snapshot, 0) }}</td>
    </tr>
    <tr>
        <td class="sum-label">Balance Due:</td>
        <td class="sum-val">Rs. {{ number_format((float) $sale->collectible_balance, 0) }}
        </td>
    </tr>
    @if ($showBalance && $balance != 0)
        <tr style="border-top:1px dashed #aaa;font-size:9.5px;">
            <td class="sum-label">Account Balance:</td>
            <td class="sum-val">Rs. {{ number_format(abs($balance), 0) }} {{ $balance > 0 ? 'Dr' : 'Cr' }}</td>
        </tr>
    @endif
</table>
