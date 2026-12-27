@extends('layouts.app')

@section('title', 'Price List')
@section('page_heading', 'Company Price List')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="page-title">{{ $priceList->company->name }} Price List</h1>
                <span
                    class="badge {{ $priceList->status === 'final' ? 'badge-soft-success' : 'badge-soft-neutral' }}">{{ ucfirst($priceList->status) }}</span>
            </div>
            <div class="page-subtitle">{{ $priceList->period_month->format('F Y') }} · Version {{ $priceList->version }} ·
                Effective {{ $priceList->effective_date->format('d M Y') }}</div>
            @if ($priceList->title)
                <div class="small text-secondary mt-1">{{ $priceList->title }}</div>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('price-lists.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i>
                Back</a>
            <a href="{{ route('price-lists.print', $priceList) }}" target="_blank" class="btn btn-light border"><i
                    class="bi bi-printer me-1"></i> Print</a>
            @if (auth()->user()->hasPermission('price_lists.manage'))
                <a href="{{ route('price-lists.create', ['copy_from' => $priceList->id]) }}" class="btn btn-light border"><i
                        class="bi bi-copy me-1"></i> Copy Month</a>
                @if ($priceList->status !== 'final')
                    <a href="{{ route('price-lists.edit', $priceList) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>
                        Edit</a>
                @endif
                @include('price_lists._delete')
            @endif
        </div>
    </div>

    <div class="card-clean px-3 py-2 mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span><span class="text-secondary">Models:</span> <strong
                        class="text-dark">{{ number_format($priceList->items->count()) }}</strong></span>
                <span class="text-muted">|</span>
                <span><span class="text-secondary">GST:</span> <strong
                        class="text-dark">{{ rtrim(rtrim(number_format((float) $priceList->gst_rate, 3, '.', ''), '0'), '.') }}%</strong></span>
                <span class="text-muted">|</span>
                <span><span class="text-secondary">WHT:</span> <strong
                        class="text-dark">{{ rtrim(rtrim(number_format((float) $priceList->wht_rate, 3, '.', ''), '0'), '.') }}%</strong></span>
                <span class="text-muted">|</span>
                <span><span class="text-secondary">Discounts:</span> <strong
                        class="text-dark">{{ $priceList->discounts->map(fn($d) => rtrim(rtrim(number_format((float) $d->percentage, 3, '.', ''), '0'), '.') . '%')->implode(', ') ?: '—' }}</strong></span>
            </div>
        </div>
    </div>

    <div class="card-clean mb-3">
        <div class="table-responsive price-list-matrix-wrap">
            <table class="table table-clean price-list-matrix mb-0">
                <thead>
                    <tr>
                        <th class="sticky-model-col">Model</th>
                        <th class="text-center" scope="col">AH / V</th>
                        <th class="text-end">Base Price</th>
                        <th class="text-end">GST</th>
                        @if ((float) $priceList->wht_rate > 0)
                            <th class="text-end">WHT</th>
                        @endif
                        <th class="text-end">Consumer Price</th>
                        @foreach ($priceList->discounts as $discount)
                            @php
                                $pct = rtrim(rtrim(number_format((float) $discount->percentage, 3, '.', ''), '0'), '.');
                            @endphp
                            <th class="text-end">{{ $pct }}%</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="sticky-model-col">
                                <div class="fw-semibold">{{ $row['item']->model_snapshot }}</div>
                                @if (!$row['item']->product_id)
                                    <span class="badge badge-soft-neutral mt-1">Price-list only</span>
                                @endif
                            </td>
                            <td class="text-center text-secondary">
                                {{ collect([$row['item']->capacity_snapshot_display, $row['item']->voltage_snapshot_display])->filter(fn($value) => filled($value))->implode(' / ') ?: '—' }}
                            </td>
                            <td class="text-end">{{ number_format($row['calculation']['base_price'], 0) }}</td>
                            <td class="text-end">{{ number_format($row['calculation']['gst_amount'], 0) }}</td>
                            @if ((float) $priceList->wht_rate > 0)
                                <td class="text-end">{{ number_format($row['calculation']['wht_amount'], 0) }}</td>
                            @endif
                            <td class="text-end fw-semibold">{{ number_format($row['calculation']['consumer_price'], 0) }}
                            </td>
                            @foreach ($priceList->discounts as $discount)
                                <td class="text-end">
                                    {{ number_format($row['calculation']['discounted'][(string) $discount->percentage] ?? 0, 0) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-clean px-3 py-2 mb-3 small text-secondary d-flex flex-wrap align-items-center gap-2">
        <strong class="text-dark">Formula:</strong>
        <span>GST {{ rtrim(rtrim(number_format((float) $priceList->gst_rate, 3, '.', ''), '0'), '.') }}% on base</span>
        <span>&bull;</span>
        <span>WHT {{ rtrim(rtrim(number_format((float) $priceList->wht_rate, 3, '.', ''), '0'), '.') }}% on
            {{ $priceList->wht_basis === 'base_plus_gst' ? 'base + GST' : 'base' }}
            ({{ $priceList->wht_operation === 'subtract' ? 'subtracted' : 'added' }})</span>
        <span>&bull;</span>
        <span>Discount:
            @if ($priceList->discount_method === 'base_then_taxes')
                Base &times; (1 &minus; %)
            @elseif($priceList->discount_method === 'consumer_divide')
                Consumer &divide; (1 + %)
            @elseif($priceList->discount_method === 'base_discount_from_consumer')
                Consumer &minus; (Base &times; %)
            @else
                Consumer &times; (1 &minus; %)
            @endif
        </span>
    </div>

    @if ($priceList->notes)
        <div class="card-clean p-4 mt-4">
            <div class="fw-bold mb-2">Policy Notes</div>
            <div class="text-secondary" style="white-space:pre-line">{{ $priceList->notes }}</div>
        </div>
    @endif
@endsection
