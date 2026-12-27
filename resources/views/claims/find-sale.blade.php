@extends('layouts.app')
@section('title', 'Find Original Sale')
@section('page_heading', 'New Warranty Claim')
@section('content')
    <x-record-header title="Find original sale" :back-url="auth()->user()->hasPermission('claims.view') ? route('claims.index') : null" back-label="Claims Register">
        <x-slot:actions><a class="btn btn-outline-secondary" href="{{ route('claims.create', ['manual' => 1]) }}">Original sale unavailable</a></x-slot:actions>
    </x-record-header>
    <form class="card-clean p-3 mb-4" method="GET" action="{{ route('claims.create') }}">
        <label class="form-label" for="saleSearch">Invoice number, battery serial, customer, phone or vehicle</label>
        <div class="input-group"><input class="form-control" id="saleSearch" name="search" value="{{ $term }}" required>
            <button class="btn btn-primary">Find sale</button></div>
    </form>
    @if ($sales)
        @forelse ($sales as $sale)
            <section class="card-clean mb-3">
                <div class="p-3 border-bottom"><strong>{{ $sale->invoice_number }}</strong> &middot; {{ $sale->customer_display_name }}
                    <span class="small text-secondary">{{ $sale->invoice_date->format('d M Y') }}</span>
                    @if ($sale->status !== 'active')<span class="badge badge-soft-danger">Cancelled</span>@endif
                </div>
                @foreach ($sale->items as $item)
                    <div class="p-3 border-bottom">
                        <strong>{{ $item->company_name_snapshot }} {{ $item->product_model_snapshot }}</strong>
                        <div class="small text-secondary">{{ $item->quantity }} sold &middot; {{ $item->returned_quantity }} returned</div>
                        @include('claims._sold-units')
                    </div>
                @endforeach
            </section>
        @empty
            <x-empty-state title="No matching sales" description="Try the invoice number, another serial or the customer’s phone." />
        @endforelse
        {{ $sales->links() }}
    @endif
@endsection
