@extends('layouts.app')
@section('title', 'Dispatch '.$dispatch->dispatch_number)
@section('page_heading', 'Claim Dispatch')
@section('content')
    @php
        $user = auth()->user();
        $pendingClaims = $dispatch->claims->filter(fn ($claim) => $claim->isOpen());
        $decisions = $dispatch->claims->countBy('status');
        $canViewClaims = $user->hasPermission('claims.view');
        $canSettle = $dispatch->status !== 'completed' && $pendingClaims->isNotEmpty() && $user->hasPermission('claims.settle');
    @endphp

    <x-record-header :title="$dispatch->dispatch_number" :back-url="route('claim-dispatches.index')" back-label="Back to Claim Dispatches">
        <x-slot:status>
            <x-status-badge :status="$dispatch->status" :label="$dispatch->status_label" />
        </x-slot:status>
        <x-slot:subtitle>{{ $dispatch->company->name }} &middot; {{ $dispatch->dispatch_date?->format('d M Y') }}</x-slot:subtitle>
        <x-slot:actions>
            @if ($user->hasPermission('claims.print'))
                <a href="{{ route('claim-dispatches.print', $dispatch) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>Print
                </a>
            @endif
            @if ($canSettle)
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#batchSettleModal">
                    <i class="bi bi-check-all me-1" aria-hidden="true"></i>Batch Settle Claims
                </button>
            @endif
        </x-slot:actions>
    </x-record-header>

    <div class="card-clean p-3 mb-4">
        <h2 class="h6 fw-bold mb-3">Dispatch Details</h2>
        <dl class="row g-3 mb-0">
            <div class="col-sm-6 col-lg-4">
                <dt class="small text-secondary">Batteries Handed Over</dt>
                <dd class="mb-0">
                    <span class="fw-semibold">{{ $dispatch->claims->count() }}</span>
                    <div class="small text-secondary">
                        {{ $decisions->get('settled', 0) }} approved &middot;
                        {{ $decisions->get('rejected', 0) }} rejected &middot;
                        {{ $pendingClaims->count() }} pending
                        @if ($decisions->get('cancelled', 0))
                            &middot; {{ $decisions['cancelled'] }} cancelled
                        @endif
                    </div>
                </dd>
            </div>
            <div class="col-sm-6 col-lg-4">
                <dt class="small text-secondary">Representative</dt>
                <dd class="mb-0 text-break">
                    <span class="fw-semibold">{{ $dispatch->representative_name ?: '—' }}</span>
                    @if ($dispatch->representative_phone)
                        <div class="small text-secondary">{{ $dispatch->representative_phone }}</div>
                    @endif
                </dd>
            </div>
            <div class="col-sm-6 col-lg-4">
                <dt class="small text-secondary">Created By</dt>
                <dd class="fw-semibold mb-0 text-break">{{ $dispatch->creator?->name ?? 'Staff' }}</dd>
            </div>
            @if ($dispatch->notes)
                <div class="col-12">
                    <dt class="small text-secondary">Dispatch Notes</dt>
                    <dd class="mb-0 text-break">{{ $dispatch->notes }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="card-clean">
        <div class="p-3 border-bottom">
            <h2 class="h6 fw-bold mb-0">Dispatched Claims</h2>
        </div>
        <x-scroll-table label="Dispatched claims">
            <table class="table table-clean align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="record-reference">Claim</th>
                        <th scope="col">Battery</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Reported Defect</th>
                        <th scope="col">Decision</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dispatch->claims as $claim)
                        <tr>
                            <td class="record-reference fw-semibold">
                                @if ($canViewClaims)
                                    <a href="{{ route('claims.show', $claim) }}" class="link-dark text-decoration-underline">{{ $claim->claim_number }}</a>
                                @else
                                    {{ $claim->claim_number }}
                                @endif
                            </td>
                            <td class="text-break">
                                <div class="fw-semibold">{{ $claim->product->model }}</div>
                                @if ($claim->product->capacity_display)
                                    <div class="small text-secondary">{{ $claim->product->capacity_display }}</div>
                                @endif
                                @if ($claim->serial_number)
                                    <div class="small text-secondary">Serial {{ $claim->serial_number }}</div>
                                @endif
                                @if ($claim->warranty_card_no)
                                    <div class="small text-secondary">Card {{ $claim->warranty_card_no }}</div>
                                @endif
                            </td>
                            <td class="text-break">{{ $claim->customer_display_name }}</td>
                            <td class="text-break">{{ $claim->defect_description ?: '—' }}</td>
                            <td>
                                <x-status-badge :status="$claim->status" :label="$claim->status_label" class="text-wrap text-start" />
                                @if ($claim->status === 'settled' && $claim->settlement_type === 'company_credit')
                                    <div class="small text-secondary mt-1">Credit Rs. {{ number_format((float) $claim->company_accepted_amount, 0) }}</div>
                                @elseif ($claim->status === 'settled' && $claim->settlement_type === 'fresh_battery')
                                    <div class="small text-secondary mt-1 text-break">Fresh battery {{ $claim->settlementFreshProduct?->model }}</div>
                                @elseif ($claim->status === 'rejected' && $claim->rejection_reason)
                                    <div class="small text-secondary mt-1 text-break">{{ $claim->rejection_reason }} &middot; {{ $claim->location_label }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"><x-empty-state title="No claims in this dispatch" icon="bi-inbox" /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-scroll-table>
    </div>

    @if ($canSettle)
        @include('claim_dispatches._batch-settlement')
    @endif
@endsection

