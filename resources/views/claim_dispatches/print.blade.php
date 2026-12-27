<x-print-document title="Claim Dispatch Challan" :reference="$dispatch->dispatch_number"
    :back-url="auth()->user()->hasPermission('claims.dispatch') ? route('claim-dispatches.show', $dispatch) : null"
    back-label="Back to Dispatch">
    <x-slot:status>
        <x-status-badge :status="$dispatch->status" :label="$dispatch->status_label" class="doc-status" />
    </x-slot:status>

    <div class="meta-grid">
        <section class="meta-box">
            <h3 class="meta-box-title">Dispatch Details</h3>
            <div class="meta-row">
                <span class="meta-label">Dispatch</span>
                <span class="meta-value">{{ $dispatch->dispatch_number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Date</span>
                <span class="meta-value">{{ $dispatch->dispatch_date?->format('d M Y') }}</span>
            </div>
        </section>
        <section class="meta-box">
            <h3 class="meta-box-title">Handover Details</h3>
            <div class="meta-row">
                <span class="meta-label">Company</span>
                <span class="meta-value">{{ $dispatch->company->name }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Representative</span>
                <span class="meta-value">{{ $dispatch->representative_name ?: '—' }}</span>
            </div>
            @if ($dispatch->representative_phone)
                <div class="meta-row">
                    <span class="meta-label">Mobile</span>
                    <span class="meta-value">{{ $dispatch->representative_phone }}</span>
                </div>
            @endif
        </section>
    </div>

    <h3 class="document-section-title">Batteries Handed Over</h3>
    <table class="items-table">
        <thead>
            <tr>
                <th scope="col">Claim</th>
                <th scope="col">Battery</th>
                <th scope="col">Serial / Warranty Card</th>
                <th scope="col">Customer</th>
                <th scope="col">Reported Defect</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dispatch->claims as $claim)
                <tr>
                    <td class="font-mono"><strong>{{ $claim->claim_number }}</strong></td>
                    <td>
                        <strong>{{ $claim->product->model }}</strong>
                        @if ($claim->product->capacity_display)
                            <br>{{ $claim->product->capacity_display }}
                        @endif
                    </td>
                    <td>
                        @if ($claim->serial_number)
                            <div>Serial {{ $claim->serial_number }}</div>
                        @endif
                        @if ($claim->warranty_card_no)
                            <div>Card {{ $claim->warranty_card_no }}</div>
                        @endif
                        @if (!$claim->serial_number && !$claim->warranty_card_no)
                            —
                        @endif
                    </td>
                    <td>{{ $claim->customer_display_name }}</td>
                    <td>{{ $claim->defect_description ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No claims are listed on this dispatch.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4"><strong>Total Batteries</strong></td>
                <td class="text-end font-mono"><strong>{{ $dispatch->claims->count() }}</strong></td>
            </tr>
        </tfoot>
    </table>

    @if ($dispatch->notes)
        <p class="document-note"><strong>Dispatch Notes</strong><br>{{ $dispatch->notes }}</p>
    @endif

    <p class="document-note">
        <strong>Handover Acknowledgment</strong><br>
        The defective battery units listed above have been verified and received in physical custody for manufacturer inspection and technical report by the authorized company representative.
    </p>
</x-print-document>

