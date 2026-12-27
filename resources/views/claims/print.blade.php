<x-print-document title="Warranty Claim Voucher" :reference="$claim->claim_number" :compact="true"
    :back-url="auth()->user()->hasPermission('claims.view') ? route('claims.show', $claim) : null" back-label="Back to Claim">
    <x-slot:status>
        <x-status-badge :status="$claim->status" :label="$claim->replacement_issued && $claim->status !== 'cancelled' ? 'Replacement handed over' : $claim->status_label" class="doc-status" />
    </x-slot:status>

    <div class="meta-grid">
        <section class="meta-box">
            <h3 class="meta-box-title">Customer</h3>
            <div class="meta-row">
                <span class="meta-label">Name</span>
                <span class="meta-value">{{ $claim->customer_display_name }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Mobile</span>
                <span class="meta-value">{{ $claim->customer_phone ?: ($claim->customer?->mobile ?: '—') }}</span>
            </div>
            @if ($claim->customer?->address)
                <div class="meta-row">
                    <span class="meta-label">Address</span>
                    <span class="meta-value">{{ $claim->customer->address }}</span>
                </div>
            @endif
        </section>
        <section class="meta-box">
            <h3 class="meta-box-title">Intake Details</h3>
            @if ($claim->saleItem)
                <div class="meta-row"><span class="meta-label">Sales invoice</span><span class="meta-value">{{ $claim->saleItem->sale->invoice_number }}</span></div>
            @endif
            <div class="meta-row">
                <span class="meta-label">Claim</span>
                <span class="meta-value">{{ $claim->claim_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Received</span>
                <span class="meta-value">{{ $claim->claim_date?->format('d M Y') }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Purchased</span>
                <span class="meta-value">{{ $claim->battery_purchase_date?->format('d M Y') ?? 'Unknown' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Received By</span>
                <span class="meta-value">{{ $claim->creator?->name ?? 'System User' }}</span>
            </div>
        </section>
    </div>

    <h3 class="document-section-title">Defective Battery</h3>
    <table class="items-table">
        <thead>
            <tr>
                <th scope="col">Battery</th>
                <th scope="col">Serial Number</th>
                <th scope="col">Warranty Card</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ $claim->company->name }} {{ $claim->product->model }}</strong>
                    @if ($claim->product->capacity_display)
                        <br>{{ $claim->product->capacity_display }}
                    @endif
                </td>
                <td>{{ $claim->serial_number ?: '—' }}</td>
                <td>{{ $claim->warranty_card_no ?: '—' }}</td>
            </tr>
        </tbody>
    </table>
    @if ($claim->defect_description)
        <p class="document-note"><strong>Reported Defect</strong><br>{{ $claim->defect_description }}</p>
    @endif

    <div class="meta-grid">
        <section class="meta-box">
            <h3 class="meta-box-title">Replacement</h3>
            @if ($claim->replacement_issued)
                <div class="meta-row">
                    <span class="meta-label">Issued</span>
                    <span class="meta-value">{{ $claim->replacement_issued_at?->format('d M Y') ?? '—' }}</span>
                </div>
                @if ($claim->replacement_serial)
                    <div class="meta-row"><span class="meta-label">Replacement serial</span><span class="meta-value">{{ $claim->replacement_serial }}</span></div>
                @endif
                @if ($claim->replacementProduct)
                    <div class="meta-row">
                        <span class="meta-label">Battery</span>
                        <span class="meta-value">{{ $claim->replacementProduct->model }} {{ $claim->replacementProduct->capacity_display }}</span>
                    </div>
                @endif
            @else
                <div class="meta-row">Not issued</div>
            @endif
        </section>
        <section class="meta-box">
            <h3 class="meta-box-title">Charges</h3>
            <div class="meta-row">
                <span class="meta-label">
                    @if ((float) $claim->charges_amount > 0)
                        {{ $claim->charges_type === 'charge_customer' ? 'Customer Charge' : 'Customer Refund' }}
                    @else
                        No charge
                    @endif
                </span>
                <span class="meta-value">Rs. {{ number_format((float) $claim->charges_amount, 0) }}</span>
            </div>
            @if ((float) $claim->charges_amount > 0 && $claim->payment_method)
                <div class="meta-row">
                    <span class="meta-label">Method</span>
                    <span class="meta-value">{{ \Illuminate\Support\Str::headline($claim->payment_method) }}</span>
                </div>
            @endif
        </section>
    </div>

    @if ($claim->replacement_issued && $claim->status !== 'cancelled')
        <p class="document-note"><strong>Replacement handed over.</strong> Please retain this voucher with your sales invoice.</p>
    @else
    <section class="document-note">
        <h3 class="document-section-title">Warranty Terms</h3>
        <ol>
            <li>All warranty claims are subject to physical inspection and technical testing by the official manufacturer.</li>
            <li>Physically damaged casing, broken/melted terminals, or acid contamination are void of warranty.</li>
            <li>Please retain this original voucher for collection and warranty correspondence.</li>
        </ol>
    </section>
    @endif
</x-print-document>

