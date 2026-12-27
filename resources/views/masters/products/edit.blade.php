@extends('layouts.app')
@section('title', 'Edit Battery')
@section('page_heading', 'Edit Battery Product')
@section('content')
    <div class="mb-4"><a href="{{ route('products.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to battery products</a></div>
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-clean p-4">
                <div class="mb-4">
                    <h1 class="page-title">{{ $product->company->name }} {{ $product->model }}</h1>
                </div>
                <form method="POST" action="{{ route('products.update', $product) }}">@csrf @method('PUT')
                    @include('masters.products._form')<div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save
                            Changes</button><a href="{{ route('products.index') }}" class="btn btn-light border">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-xl-4">
            @if ($canManagePrices)
                <div class="card-clean">
                    <div class="p-3 border-bottom">
                        <div class="fw-bold">Price History</div>
                        <div class="small text-secondary">Historical invoice prices will remain independent.</div>
                    </div>
                    <div class="p-3">
                        @forelse($product->priceHistory->take(10) as $history)
                            <div class="pb-3 mb-3 border-bottom last-border-0">
                                <div class="d-flex justify-content-between gap-2"><span class="fw-semibold">Rs.
                                        {{ number_format((float) $history->selling_price, 0) }}</span><small
                                        class="text-secondary">{{ $history->effective_at?->format('d M Y') }}</small></div>
                                <div class="small text-secondary">Purchase: Rs.
                                    {{ number_format((float) $history->purchase_price, 0) }}</div>
                                <div class="small mt-1">{{ $history->note ?: 'Price updated' }}</div>
                                <div class="small text-secondary">{{ $history->changedBy?->name ?? 'System' }}</div>
                            </div>
                        @empty<div class="text-secondary small">No price history yet.</div>
                        @endforelse
                    </div>
                </div>
            @else
                <div class="card-clean p-3 text-secondary small">Price history is hidden for your role.</div>
            @endif
        </div>
    </div>
@endsection
