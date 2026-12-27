@php
    $hasOldItems = session()->hasOldInput('items');
    $oldItems = collect(old('items', []))->filter(fn ($row) => is_array($row))->values();
    $oldProducts = $oldItems->filter(fn ($row) => filled($row['product_id'] ?? null))->keyBy(fn ($row) => (string) $row['product_id']);
    // Rebuild custom rows from the submitted values after a validation failure.
    if ($hasOldItems) {
        $items = $items->filter(fn ($row) => filled($row['product_id'] ?? null))->concat(
            $oldItems->filter(fn ($row) => blank($row['product_id'] ?? null))->map(fn ($row) => [
                'product_id' => null,
                'custom' => true,
                'include' => true,
                'model' => is_scalar($row['model'] ?? null) ? $row['model'] : '',
                'capacity' => $row['capacity'] ?? null,
                'voltage' => $row['voltage'] ?? null,
                'base_price' => is_scalar($row['base_price'] ?? null) ? $row['base_price'] : '',
            ])
        )->values();
    }
@endphp

<div class="card-clean mb-4">
    <div class="px-3 py-2 border-bottom">
        <div class="fw-bold">Price List Details</div>
    </div>
    <div class="p-3">
        <input type="hidden" name="company_id" value="{{ $selectedCompany->id }}">
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="priceListCompany" class="form-label">Company</label>
                <input id="priceListCompany" class="form-control" value="{{ $selectedCompany->name }}" disabled>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label for="field-period-month" class="form-label">Policy / Price List Month <span class="text-danger">*</span></label>
                <input id="field-period-month" type="month" name="period_month" class="form-control"
                    value="{{ substr((string) old('period_month', $defaults['period_month']), 0, 7) }}" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label for="field-effective-date" class="form-label">Effective Date <span class="text-danger">*</span></label>
                <input id="field-effective-date" type="date" name="effective_date" class="form-control"
                    value="{{ old('effective_date', $defaults['effective_date']) }}" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="field-title" class="form-label">Optional Title</label>
                <input id="field-title" type="text" name="title" class="form-control" maxlength="180"
                    value="{{ old('title', $defaults['title']) }}" placeholder="e.g. Dealer Rate List - September">
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label for="field-status" class="form-label">Status</label>
                <select id="field-status" name="status" class="form-select">
                    <option value="draft" @selected(old('status', $defaults['status']) === 'draft')>Draft</option>
                    <option value="final" @selected(old('status', $defaults['status']) === 'final')>Final</option>
                </select>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-6 col-sm-4 col-md-2">
                <label for="field-version" class="form-label">Version <span class="text-danger">*</span></label>
                <input id="field-version" type="number" name="version" class="form-control" min="1" max="99"
                    value="{{ old('version', $defaults['version']) }}" required>
            </div>
            <div class="col-6 col-sm-4 col-md-2">
                <label for="field-gst-rate" class="form-label">GST % <span class="text-danger">*</span></label>
                <div class="input-group"><input id="field-gst-rate" type="number" step="0.001" min="0" max="100" name="gst_rate"
                        class="form-control" value="{{ old('gst_rate', $defaults['gst_rate']) }}" required><span
                        class="input-group-text">%</span></div>
            </div>
            <div class="col-12 col-sm-4 col-md-2">
                <label for="field-wht-rate" class="form-label">WHT %</label>
                <div class="input-group"><input id="field-wht-rate" type="number" step="0.001" min="0" max="100" name="wht_rate"
                        class="form-control" value="{{ old('wht_rate', $defaults['wht_rate']) }}" required><span
                        class="input-group-text">%</span></div>
            </div>
            <div class="col-12 col-md-6">
                <label for="discount_percentages" class="form-label">Discount Percentages <span class="text-danger">*</span></label>
                <input type="text" id="discount_percentages" name="discount_percentages" class="form-control"
                    value="{{ old('discount_percentages', $defaults['discount_percentages']) }}"
                    placeholder="10, 11, 12" required>
                <div class="form-text">Example: 18, 19, 20</div>
                <div id="discountPreview" class="d-flex flex-wrap gap-1 mt-2"></div>
            </div>
        </div>

        <input type="hidden" name="wht_basis" value="base_price">
        <input type="hidden" name="wht_operation" value="add">
        <input type="hidden" name="discount_method" value="base_discount_from_consumer">
    </div>

    <div class="p-3 border-bottom d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <div>
            <div class="fw-bold">Battery Models &amp; Base Prices</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="search" id="modelSearch" aria-label="Find battery model" class="form-control form-control-sm flex-grow-1 flex-md-grow-0"
                style="width:220px;min-width:160px" placeholder="Find battery model">
            <button type="button" id="addCustomBattery" class="btn btn-sm btn-outline-primary flex-shrink-0"><i
                    class="bi bi-plus-lg me-1"></i>Add Custom Battery</button>
            <button type="button" id="toggleAllModels" class="btn btn-sm btn-light border flex-shrink-0">Select
                All</button>
        </div>
    </div>
    <div class="table-responsive price-model-scroll">
        <table class="table table-clean mb-0 transaction-items-table price-model-table" id="modelTable" role="table">
            <thead class="sticky-top">
                <tr>
                    <th style="width:70px">Use</th>
                    <th>Battery Model</th>
                    <th>Ampere</th>
                    <th>Voltage (V)</th>
                    <th style="min-width:190px">Base / Retail Price</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $index => $row)
                    @php
                        $isCustom = (bool) ($row['custom'] ?? $row['product_id'] === null);
                        $oldRow = $isCustom ? null : $oldProducts->get((string) $row['product_id']);
                        $included = $hasOldItems && !$isCustom ? (bool) $oldRow : (bool) ($row['include'] ?? true);
                        $basePrice = $oldRow['base_price'] ?? $row['base_price'];
                        $capacityDisplay = \App\Support\BatterySpecification::display($row['capacity'], 'AH');
                        $voltageDisplay = \App\Support\BatterySpecification::display($row['voltage'], 'V');
                    @endphp
                    <tr class="model-row {{ $isCustom ? 'custom-model-row' : '' }}"
                        data-model="{{ strtolower($row['model'] . ' ' . ($capacityDisplay ?? '') . ' ' . ($voltageDisplay ?? '') . ' ' . str_replace(' ', '', $capacityDisplay ?? '') . ' ' . str_replace('V', ' V', $voltageDisplay ?? '')) }}"
                        data-custom="{{ $isCustom ? '1' : '0' }}">
                        <td data-label="Use">
                            <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $row['product_id'] }}">
                            <input type="hidden" name="items[{{ $index }}][custom]" value="{{ $isCustom ? 1 : 0 }}">
                            <input class="form-check-input model-check" type="checkbox" name="items[{{ $index }}][include]"
                                value="1" aria-label="Include {{ $isCustom ? 'custom battery ' . $loop->iteration : $row['model'] }}" @checked($included)>
                        </td>
                        <td data-label="Battery">
                            @if ($isCustom)
                                <input type="text" name="items[{{ $index }}][model]"
                                    class="form-control form-control-sm custom-model-field" aria-label="Custom battery model"
                                    value="{{ $row['model'] }}" maxlength="150" required>
                                <div class="small text-primary">Price-list only</div>
                            @else
                                <div class="fw-semibold">{{ $row['model'] }}</div>
                            @endif
                            @if (!empty($row['inactive']))
                                <div class="small text-danger">Inactive model — historical list item</div>
                            @endif
                        </td>
                        <td data-label="Ampere">
                            @if ($isCustom)
                                <div><x-battery-spec-input :name="'items[' . $index . '][capacity]'" unit="AH" :value="$row['capacity']" class="custom-capacity-field" :compact="true" /></div>
                            @else
                                {{ $capacityDisplay ?: '—' }}
                            @endif
                        </td>
                        <td data-label="Voltage (V)">
                            @if ($isCustom)
                                <div><x-battery-spec-input :name="'items[' . $index . '][voltage]'" unit="V" :value="$row['voltage']" class="custom-voltage-field" :compact="true" /></div>
                            @else
                                {{ $voltageDisplay ?: '—' }}
                            @endif
                        </td>
                        <td data-label="Base / Retail Price">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">Rs.</span>
                                <input type="number" step="1" min="0" name="items[{{ $index }}][base_price]"
                                    class="form-control model-price" aria-label="Base / retail price for {{ $isCustom ? 'custom battery ' . $loop->iteration : $row['model'] }}"
                                    value="{{ is_numeric($basePrice) ? number_format((float) $basePrice, 0, '.', '') : $basePrice }}"
                                    required>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($items->isEmpty())
        <x-empty-state title="No active battery models are available for this company." icon="bi-battery" />
    @endif
</div>

<div class="card-clean px-3 py-2 mt-2">
    <label for="field-notes" class="form-label">Notes</label>
    <textarea id="field-notes" name="notes" class="form-control" rows="3" maxlength="3000"
        placeholder="Optional company policy notes">{{ old('notes', $defaults['notes']) }}</textarea>
</div>

@push('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            const discountInput = document.getElementById('discount_percentages');
            const preview = document.getElementById('discountPreview');
            const renderDiscounts = () => {
                const values = [...new Set((discountInput?.value || '').split(/[,;\s]+/).map(v => v.trim()).filter(
                    Boolean))];
                preview.innerHTML = values.map(v => `<span class="badge badge-soft-neutral">${v}%</span>`).join('');
            };
            discountInput?.addEventListener('input', renderDiscounts);
            renderDiscounts();

            const search = document.getElementById('modelSearch');
            search?.addEventListener('input', function () {
                const term = this.value.toLowerCase().trim();
                document.querySelectorAll('.model-row').forEach(row => {
                    row.style.display = !term || row.dataset.model.includes(term) ? '' : 'none';
                });
            });

            const syncRowState = (row) => {
                const checked = row.querySelector('.model-check').checked;
                const price = row.querySelector('.model-price');
                price.disabled = !checked;
                row.querySelectorAll('.custom-model-field, .custom-capacity-field, .custom-voltage-field').forEach(field => field.disabled = !checked);
                row.classList.toggle('opacity-50', !checked);
            };
            const syncCustomSearch = (row) => {
                if (row.dataset.custom !== '1') return;
                const model = row.querySelector('.custom-model-field').value;
                const capacity = row.querySelector('.custom-capacity-field').value;
                const voltage = row.querySelector('.custom-voltage-field').value;
                row.dataset.model = [model, capacity && `${capacity} AH`, capacity && `${capacity}AH`, voltage && `${voltage}V`, voltage && `${voltage} V`].filter(Boolean).join(' ').toLowerCase();
            };
            const initRow = (row) => {
                row.querySelector('.model-check').addEventListener('change', () => syncRowState(row));
                row.addEventListener('input', () => syncCustomSearch(row));
                syncCustomSearch(row);
                syncRowState(row);
            };
            document.querySelectorAll('.model-row').forEach(initRow);

            document.getElementById('toggleAllModels')?.addEventListener('click', function () {
                const visible = [...document.querySelectorAll('.model-row')].filter(row => row.style.display !==
                    'none');
                const shouldCheck = visible.some(row => !row.querySelector('.model-check').checked);
                visible.forEach(row => {
                    row.querySelector('.model-check').checked = shouldCheck;
                    syncRowState(row);
                });
                this.textContent = shouldCheck ? 'Unselect Visible' : 'Select Visible';
            });

            let customIndex = document.querySelectorAll('.model-row').length;
            document.getElementById('addCustomBattery')?.addEventListener('click', function () {
                const index = customIndex++;
                const row = document.createElement('tr');
                row.className = 'model-row custom-model-row';
                row.dataset.custom = '1';
                row.dataset.model = '';
                row.innerHTML =
                    `
                <td data-label="Use">
                    <input type="hidden" name="items[${index}][product_id]" value="">
                    <input type="hidden" name="items[${index}][custom]" value="1">
                    <input class="form-check-input model-check" type="checkbox" name="items[${index}][include]" value="1" aria-label="Include custom battery ${index + 1}" checked>
                </td>
                <td data-label="Battery"><input type="text" name="items[${index}][model]" class="form-control form-control-sm custom-model-field" aria-label="Custom battery model" maxlength="150" required><div class="small text-primary">Price-list only</div></td>
                <td data-label="Ampere"><div class="input-group input-group-sm"><input type="number" name="items[${index}][capacity]" class="form-control custom-capacity-field" min="0.001" max="99999.999" step="0.001" inputmode="decimal" aria-label="Ampere" placeholder="110"><span class="input-group-text" aria-hidden="true">AH</span></div></td>
                <td data-label="Voltage (V)"><div class="input-group input-group-sm"><input type="number" name="items[${index}][voltage]" class="form-control custom-voltage-field" min="0.001" max="99999.999" step="0.001" inputmode="decimal" aria-label="Voltage (V)" placeholder="12"><span class="input-group-text" aria-hidden="true">V</span></div></td>
                <td data-label="Base / Retail Price"><div class="input-group input-group-sm"><span class="input-group-text">Rs.</span><input type="number" step="1" min="0" name="items[${index}][base_price]" class="form-control model-price" aria-label="Base / retail price for custom battery ${index + 1}" required></div></td>`;
                document.querySelector('#modelTable tbody').appendChild(row);
                initRow(row);
                search.value = '';
                search.dispatchEvent(new Event('input'));
                row.querySelector('.custom-model-field').focus();
            });
        })();
    </script>
@endpush
