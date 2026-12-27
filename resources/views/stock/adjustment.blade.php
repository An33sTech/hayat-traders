@extends('layouts.app')
@section('title', 'Stock Adjustment')
@section('page_heading', 'Stock Adjustment')
@section('content')
    <div class="mb-4"><a href="{{ route('stock.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to stock</a></div>
    <div class="card-clean p-3 p-md-4">
        <div class="mb-4">
            <h1 class="page-title">Manual Stock Adjustment</h1>
        </div>
        <form method="POST" action="{{ route('stock.adjustment.store') }}">@csrf @include('components.financial-operation-key')
            <div class="row g-3">
                <div class="col-12"><label for="field-product-id_search" class="form-label">Battery <span
                            class="text-danger">*</span></label><x-remote-select id="field-product-id" name="product_id" :url="route('lookups.products')"
                        placeholder="Search battery company, model or capacity..." :value="old('product_id', $selectedProduct?->id)" :text="$selectedProduct
                            ? implode(
                                ' · ',
                                array_filter([
                                    $selectedProduct->company?->name,
                                    $selectedProduct->model,
                                    $selectedProduct->capacity_display,
                                    $selectedProduct->voltage_display,
                                ]),
                            )
                            : ''"
                        :subtitle="$selectedProduct
                            ? 'Current stock: ' . number_format($selectedProduct->current_stock) . ' units'
                            : ''" :required="true" />
                    <div class="form-text" id="current-stock-text"></div>
                </div>
                <div class="col-md-4"><label for="field-direction" class="form-label">Adjustment <span class="text-danger">*</span></label><select id="field-direction"
                        name="direction" class="form-select" required>
                        <option value="in" @selected(old('direction') === 'in')>Add Stock</option>
                        <option value="out" @selected(old('direction') === 'out')>Remove Stock</option>
                    </select></div>
                <div class="col-md-4"><label for="field-quantity" class="form-label">Quantity <span class="text-danger">*</span></label><input id="field-quantity"
                        type="number" min="1" name="quantity" value="{{ old('quantity') }}" class="form-control"
                        required></div>
                <div class="col-md-4"><label for="field-movement-date" class="form-label">Date <span class="text-danger">*</span></label><input id="field-movement-date"
                        type="date" name="movement_date" value="{{ old('movement_date', now()->format('Y-m-d')) }}"
                        class="form-control" required></div>
                <div class="col-12"><label for="field-note" class="form-label">Reason / Note <span class="text-danger">*</span></label>
                    <textarea id="field-note" name="note" class="form-control" rows="3" maxlength="1000" required
                        placeholder="e.g. Physical stock count correction">{{ old('note') }}</textarea>
                </div>
            </div>
            <div class="alert alert-warning mt-4 mb-0"><i class="bi bi-exclamation-triangle me-1"></i>Do not use this screen
                for purchases, sales or returns.</div>
            <div class="d-flex gap-2 mt-4"><button type="submit" class="btn btn-primary">Save Adjustment</button><a
                    href="{{ route('stock.index') }}" class="btn btn-light border">Cancel</a></div>
        </form>
    </div>
    @push('scripts')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            document.querySelector('[data-name="product_id"]')?.addEventListener('remote-select:selected', e => {
                document.getElementById('current-stock-text').textContent = 'Current stock: ' + Number(e.detail.meta
                    ?.stock || 0).toLocaleString() + ' units';
            });
        </script>
    @endpush
@endsection
