<div class="row g-3">
    <div class="col-md-6">
        <label for="field-company-id" class="form-label">Battery Company <span class="text-danger">*</span></label>
        <select id="field-company-id" name="company_id" class="form-select" required>
            <option value="">Select company</option>
            @foreach($companies as $companyOption)
                <option value="{{ $companyOption->id }}" @selected((string) old('company_id', $product->company_id ?? '') === (string) $companyOption->id)>{{ $companyOption->name }}{{ $companyOption->is_active ? '' : ' (Inactive)' }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label for="field-model" class="form-label">Model <span class="text-danger">*</span></label>
        <input id="field-model" type="text" name="model" class="form-control" value="{{ old('model', $product->model ?? '') }}" maxlength="150" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="capacity">Ampere</label>
        <x-battery-spec-input name="capacity" id="capacity" unit="AH" :value="old('capacity', $product->capacity ?? null)" />
        @error('capacity')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="voltage">Voltage</label>
        <x-battery-spec-input name="voltage" id="voltage" unit="V" :value="old('voltage', $product->voltage ?? null)" />
        @error('voltage')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
    </div>
    @if(!isset($product) || auth()->user()->hasPermission('products.prices'))
    <div class="col-md-4">
        <label for="field-purchase-price" class="form-label">Purchase Price <span class="text-danger">*</span></label>
        <div class="input-group"><span class="input-group-text">Rs.</span><input id="field-purchase-price" type="number" step="1" min="0" name="purchase_price" class="form-control" value="{{ old('purchase_price', isset($product) ? number_format((float) $product->purchase_price, 0, '.', '') : 0) }}" required></div>
    </div>
    <div class="col-md-4">
        <label for="field-selling-price" class="form-label">Selling Price <span class="text-danger">*</span></label>
        <div class="input-group"><span class="input-group-text">Rs.</span><input id="field-selling-price" type="number" step="1" min="0" name="selling_price" class="form-control" value="{{ old('selling_price', isset($product) ? number_format((float) $product->selling_price, 0, '.', '') : 0) }}" required></div>
    </div>
    @elseif(isset($product))
    <div class="col-md-8">
        <div class="alert alert-light border mb-0 h-100 d-flex align-items-center">Price fields are hidden because your role cannot manage battery prices.</div>
    </div>
    @endif
    <div class="col-md-4">
        <label for="field-low-stock-level" class="form-label">Low Stock Alert Level <span class="text-danger">*</span></label>
        <input id="field-low-stock-level" type="number" min="0" name="low_stock_level" class="form-control" value="{{ old('low_stock_level', $product->low_stock_level ?? 0) }}" required>
    </div>
    @if(isset($product) && auth()->user()->hasPermission('products.prices'))
        <div class="col-12">
            <label for="field-price-change-note" class="form-label">Price Change Note</label>
            <input id="field-price-change-note" type="text" name="price_change_note" class="form-control" value="{{ old('price_change_note') }}" maxlength="255" placeholder="Optional note if purchase/selling price is changed">
        </div>
    @endif
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked(old('is_active', $product->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active battery model</label>
        </div>
    </div>
</div>
