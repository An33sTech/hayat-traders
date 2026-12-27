<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Company Invoice {{ $invoice->invoice_number }} | {{ $businessSettings['business_name'] }}</title>
    <link rel="icon" type="image/png" href="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/favicon.png') }}">
    @include('layouts.print-document-styles')
</head>
<body>
    <div class="screen-toolbar">
        <strong>Company Invoice — {{ $invoice->invoice_number }}</strong>
        <div>
            <a href="{{ route('company-invoices.show', $invoice) }}" class="btn-back">&larr; Back to Invoice</a>
            <button type="button" class="btn-print" data-csp-print>Print</button>
        </div>
    </div>
    <x-print-preview width="210mm">
    <main class="print-sheet">
        @include('layouts.print-document-brand')
        <div class="doc-title-bar">
            <div class="doc-title">Company Invoice</div>
            <span @class(['doc-status', 'cancelled' => $invoice->status === 'voided'])>{{ strtoupper($invoice->payment_status_label) }}</span>
        </div>
        <div class="meta-grid">
            <div class="meta-box">
                <div class="meta-box-title">Company Information</div>
                <div class="meta-row"><span class="meta-label">Company</span><span class="meta-value">{{ $invoice->company->name }}</span></div>
                @if ($invoice->company->phone)
                    <div class="meta-row"><span class="meta-label">Phone</span><span class="meta-value">{{ $invoice->company->phone }}</span></div>
                @endif
            </div>
            <div class="meta-box">
                <div class="meta-box-title">Invoice Reference</div>
                <div class="meta-row"><span class="meta-label">Invoice #</span><span class="meta-value">{{ $invoice->invoice_number }}</span></div>
                <div class="meta-row"><span class="meta-label">Invoice Date</span><span class="meta-value">{{ $invoice->invoice_date->format('d M Y') }}</span></div>
                <div class="meta-row"><span class="meta-label">Company Reference</span><span class="meta-value">{{ $invoice->company_reference }}</span></div>
                <div class="meta-row"><span class="meta-label">Stock Receipt</span><span class="meta-value">{{ $invoice->purchase->purchase_number }}</span></div>
            </div>
        </div>

        <table class="items-table">
            <thead><tr><th>Battery Model</th><th class="text-end">Invoiced Quantity</th></tr></thead>
            <tbody>
                @foreach ($invoice->billed_items as $line)
                    <tr><td>{{ $line['model'] }}</td><td class="text-end">{{ $line['quantity'] }}</td></tr>
                @endforeach
            </tbody>
        </table>

        @if ($invoice->amount_breakdown)
            <p>{!! nl2br(e($invoice->amount_breakdown)) !!}</p>
        @endif
        <div class="summary-wrap">
            <div class="summary-box">
                @if ($invoice->gross_amount !== null)
                    <div class="summary-row"><span>Gross Amount</span><strong>Rs. {{ number_format((float) $invoice->gross_amount) }}</strong></div>
                    <div class="summary-row"><span>Adjustment</span><strong>{{ rtrim(rtrim(number_format((float) $invoice->adjustment_percent, 4, '.', ''), '0'), '.') }}%</strong></div>
                @endif
                <div class="summary-row"><span>Invoice Total</span><strong>Rs. {{ number_format((float) $invoice->total_amount) }}</strong></div>
                <div class="summary-row"><span>Credits</span><strong>Rs. {{ number_format($invoice->credited_amount) }}</strong></div>
                <div class="summary-row"><span>Paid</span><strong>Rs. {{ number_format($invoice->paid_amount) }}</strong></div>
                <div class="summary-row total-row"><span>Balance Due</span><strong>Rs. {{ number_format($invoice->balance_due) }}</strong></div>
            </div>
        </div>
    </main>
    </x-print-preview>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('click', event => { if (event.target.closest('[data-csp-print]')) window.print(); });
    </script>
</body>
</html>
