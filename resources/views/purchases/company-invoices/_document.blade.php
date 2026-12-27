<div class="card-clean p-3 mb-4">
    <div class="row g-3 align-items-center">
        <div class="col-6 col-md-3">
            <div class="small text-secondary fw-semibold">Invoice Total</div>
            <div class="fs-4 fw-bold">Rs. {{ number_format((float) $invoice->total_amount) }}</div>
        </div>
        <div class="col-6 col-md-3">
            <div class="small text-secondary fw-semibold">Return Credits</div>
            <div class="fs-4 fw-bold">Rs. {{ number_format($invoice->credited_amount) }}</div>
        </div>
        <div class="col-6 col-md-3">
            <div class="small text-secondary fw-semibold">Paid</div>
            <div class="fs-4 fw-bold text-success">Rs. {{ number_format($invoice->paid_amount) }}</div>
        </div>
        <div class="col-6 col-md-3">
            <div class="small text-secondary fw-semibold">Balance Due</div>
            <div @class(['fs-4 fw-bold', 'text-danger' => $invoice->balance_due > 0, 'text-success' => $invoice->status === 'posted' && $invoice->balance_due <= 0])>
                Rs. {{ number_format($invoice->balance_due) }}
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card-clean h-100">
            <div class="p-3 border-bottom fw-bold">Invoiced Batteries</div>
            <div class="table-responsive">
                <table class="table table-clean align-middle mb-0">
                    <thead><tr><th>Battery Model</th><th class="text-end">Quantity</th></tr></thead>
                    <tbody>
                        @foreach ($invoice->billed_items as $line)
                            <tr><td class="fw-semibold">{{ $line['model'] }}</td><td class="text-end">{{ $line['quantity'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card-clean h-100">
            <div class="p-3 border-bottom fw-bold">Invoice Details</div>
            <div class="p-3">
                <dl class="mb-0">
                    <dt class="small text-secondary">Company Invoice Reference</dt>
                    <dd class="fw-semibold">{{ $invoice->company_reference }}</dd>
                    <dt class="small text-secondary">Stock Receipt</dt>
                    <dd><a class="fw-semibold" href="{{ route('purchases.show', $invoice->purchase) }}">{{ $invoice->purchase->purchase_number }}</a></dd>
                    @if ($invoice->gross_amount !== null)
                        <dt class="small text-secondary">Gross Amount</dt>
                        <dd class="fw-semibold">Rs. {{ number_format((float) $invoice->gross_amount) }}</dd>
                        <dt class="small text-secondary">Adjustment</dt>
                        <dd class="fw-semibold">{{ rtrim(rtrim(number_format((float) $invoice->adjustment_percent, 4, '.', ''), '0'), '.') }}%</dd>
                    @endif
                    @if ($invoice->amount_breakdown)
                        <dt class="small text-secondary">Rate and Adjustment Notes</dt>
                        <dd class="text-break mb-0">{!! nl2br(e($invoice->amount_breakdown)) !!}</dd>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>
