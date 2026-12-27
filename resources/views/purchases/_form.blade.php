@php
    $isEdit = isset($purchase);
    $formItems = old(
        'items',
        $isEdit
        ? $purchase->items
            ->map(
                fn($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ],
            )
            ->values()
            ->all()
        : [['product_id' => '', 'quantity' => 1, 'unit_price' => '']],
    );
    $source = $isEdit ? $purchase->source : old('source', $initialSource ?? 'supplier');
    $receiptOnly = $source === 'company_receipt';
    $productMeta = $products->mapWithKeys(
        fn($product) => [
            (string) $product->id => [
                'label' => implode(
                    ' · ',
                    array_filter([$product->company?->name, $product->model, $product->capacity_display, $product->voltage_display]),
                ),
                'price' => $receiptOnly ? null : (float) $product->purchase_price,
                'stock' => (int) $product->current_stock,
            ],
        ],
    );
    $company = $selectedCompany ?? ($purchase->company ?? null);
    $supplier = $selectedSupplier ?? ($purchase->supplier ?? null);
@endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card-clean transaction-items-card mb-4">
            <div class="p-3 border-bottom">
                <div class="fw-bold">Purchase Details</div>
            </div>
            <div class="p-3 row g-3">
                @if ($isEdit)
                    <div class="col-md-6"><label for="purchaseCounterparty" class="form-label">{{ $supplier ? 'Supplier' : 'Company' }}</label>
                        <input id="purchaseCounterparty" type="text" class="form-control" value="{{ $purchase->counterparty?->name }}" disabled>
                    </div>
                @else
                    <div class="col-md-3">
                        <label for="purchaseSource" class="form-label">Purchase From <span class="text-danger">*</span></label>
                        <select id="purchaseSource" name="source" class="form-select" required>
                            <option value="supplier" @selected($source === 'supplier')>Supplier</option>
                            <option value="company_receipt" @selected($receiptOnly)>Company</option>
                        </select>
                    </div>
                    <div @class(['col-md-6', 'd-none' => $receiptOnly]) id="purchaseSupplier">
                        <label class="form-label" for="battery_purchase_supplier_search">Supplier <span class="text-danger">*</span></label>
                        <x-remote-select id="battery_purchase_supplier" name="supplier_id" :url="route('lookups.suppliers')"
                            placeholder="Search suppliers..." :value="old('supplier_id', $supplier?->id)"
                            :text="$supplier?->business_name ?: ($supplier?->name ?? '')" :required="true" />
                    </div>
                    <div @class(['col-md-6', 'd-none' => ! $receiptOnly]) id="purchaseCompany">
                        <label class="form-label" for="battery_purchase_company_search">Battery Company <span class="text-danger">*</span></label>
                        <x-remote-select id="battery_purchase_company" name="company_id" :url="route('lookups.companies')"
                            placeholder="Search companies..." :value="old('company_id', $company?->id)"
                            :text="$company?->name ?? ''" :required="true" />
                    </div>
                @endif
                <div class="col-md-3"><label for="field-purchase-date" class="form-label">Purchase Date <span
                            class="text-danger">*</span></label><input id="field-purchase-date" type="date" name="purchase_date"
                        class="form-control"
                        value="{{ old('purchase_date', $isEdit ? $purchase->purchase_date?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                        required></div>
                <div @class(['col-md-3', 'd-none' => $receiptOnly]) data-financial><label for="field-supplier-invoice-number" class="form-label">Invoice Reference</label><input id="field-supplier-invoice-number" type="text"
                        name="supplier_invoice_number" class="form-control"
                        value="{{ old('supplier_invoice_number', $purchase->supplier_invoice_number ?? '') }}"></div>
            </div>
            <div class="p-3 border-top border-bottom d-flex justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-bold">Battery Items</div>
                    <div class="small text-secondary" id="batteryItemHint">{{ $receiptOnly && !$company ? 'Select a company to find its battery models.' : 'Search by company, model, capacity or voltage.' }}</div>
                </div><button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0" id="addItem"><i
                        class="bi bi-plus-lg me-1"></i>Add Battery</button>
            </div>
            <div class="text-danger small fw-semibold px-3 pt-2 d-none" id="entryError"></div>
            <div class="table-responsive">
                <table class="table table-clean align-middle transaction-items-table">
                    <thead>
                        <tr>
                            <th style="min-width:300px">Battery</th>
                            <th>Current Stock</th>
                            <th style="width:120px">Qty</th>
                            <th @class(['d-none' => $receiptOnly]) data-financial style="width:160px">Purchase Rate</th>
                            <th @class(['text-end', 'd-none' => $receiptOnly]) data-financial>Amount</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="batteryEntryBar">
                            <td data-label="Battery">
                                <div class="remote-select" id="entryRemoteSelect" data-remote-select
                                    data-url="{{ route('lookups.products', ['context' => 'purchase']) }}">
                                    <div class="input-group flex-nowrap"><span class="input-group-text"><i
                                                class="bi bi-search"></i></span><input type="text"
                                            class="form-control remote-select-search w-auto" id="entryProductSearch"
                                            autocomplete="off" placeholder="Search battery..."></div><input
                                        type="hidden" class="remote-select-value" id="entryProductId" value="">
                                    <div class="remote-select-results shadow-sm" hidden></div>
                                    <div class="form-text remote-select-selected" id="entryProductMeta"></div>
                                </div>
                            </td>
                            <td data-label="Current stock" id="entryStock" class="text-secondary">—</td>
                            <td data-label="Quantity"><input type="number" min="1" step="1" class="form-control"
                                    id="entryQty" aria-label="Quantity" value="1"></td>
                            <td @class(['d-none' => $receiptOnly]) data-financial data-label="Purchase rate"><input type="number" min="0" step="1" class="form-control"
                                    id="entryRate" aria-label="Purchase rate" placeholder="0"></td>
                            <td data-financial data-label="Amount" id="entryLineTotal" @class(['text-end fw-semibold', 'd-none' => $receiptOnly])>Rs. 0</td>
                            <td></td>
                        </tr>
                    </tbody>
                    <tbody id="purchaseItems"></tbody>
                </table>
            </div>
            <div class="p-3 border-top">
                <label for="field-notes" class="form-label">Notes</label>
                <textarea id="field-notes" name="notes" class="form-control"
                    rows="2">{{ old('notes', $purchase->notes ?? '') }}</textarea>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-clean p-3 mb-4 sticky-lg-top" style="top:90px">
            <div @class(['d-none' => $receiptOnly]) data-financial>
            <div class="fw-bold mb-3">Summary</div>
            <div class="d-flex justify-content-between py-2 border-bottom"><span
                    class="text-secondary">Subtotal</span><strong id="subtotalText">Rs. 0</strong></div>
            @if (!$isEdit)
                <div class="mt-3"><label for="paymentMethod" class="form-label">Payment Type <span class="text-danger">*</span></label><select
                        name="initial_payment_method" id="paymentMethod" class="form-select">
                        <option value="credit" @selected(old('initial_payment_method', 'credit') === 'credit')>Credit</option>
                        <option value="cash" @selected(old('initial_payment_method') === 'cash')>Cash</option>
                        <option value="bank" @selected(old('initial_payment_method') === 'bank')>Bank</option>
                    </select></div>
                <div class="mt-3"><label for="paidAmount" class="form-label">Amount Paid</label><input type="number" step="1" min="0"
                        name="paid_amount" id="paidAmount" class="form-control" value="{{ old('paid_amount', 0) }}"></div>
                <div class="mt-3"><label for="field-payment-reference-no" class="form-label">Bank / Payment Reference</label><input id="field-payment-reference-no" type="text"
                        name="payment_reference_no" class="form-control" value="{{ old('payment_reference_no') }}">
                </div>
                <div class="d-flex justify-content-between py-2 mt-2"><span class="text-secondary">Remaining</span><strong
                        id="dueText">Rs. 0</strong></div>
            @else
                <div class="alert alert-light border small mt-3 mb-0">Existing payments are not changed here. Use
                    <strong>{{ $supplier ? 'Supplier Payments' : 'Company Payments' }}</strong> for payments.
                </div>
            @endif
            </div>
            <button type="submit" id="savePurchase" class="btn btn-primary w-100 mt-3"><i
                    class="bi bi-check2-circle me-1"></i><span id="savePurchaseLabel">{{ $isEdit ? 'Save Changes' : ($receiptOnly ? 'Receive Stock' : 'Save Purchase') }}</span></button>
        </div>
    </div>
</div>
@push('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const initialMeta = @json($productMeta),
                initialItems = @json($formItems),
                body = document.getElementById('purchaseItems');
            let nextIndex = 0;
            const baseProductLookupUrl = @json(route('lookups.products', ['context' => 'purchase']));
            let selectedCompanyId = {{ (int) old('company_id', $company?->id ?? 0) }};
            const sourceField = document.getElementById('purchaseSource');
            const source = () => sourceField?.value || @json($source);
            const receiptOnly = () => source() === 'company_receipt';
            function productLookupUrl() {
                const url = new URL(baseProductLookupUrl, window.location.origin);
                if (receiptOnly()) url.searchParams.set('context', 'company_receipt');
                if (source() !== 'supplier' && selectedCompanyId) url.searchParams.set('company_id', selectedCompanyId);
                return url.toString();
            }
            const money = v => 'Rs. ' + Number(v || 0).toLocaleString('en-PK', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
            const whole = v => (v === '' || v === null || v === undefined) ? '' : Math.round(Number(v || 0));
            const esc = v => String(v ?? '').replace(/[&<>'"]/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#039;',
                '"': '&quot;'
            }[c]));
            const entryRemoteSelect = document.getElementById('entryRemoteSelect');
            const entryProductSearch = document.getElementById('entryProductSearch');
            const entryProductId = document.getElementById('entryProductId');
            const entryProductMeta = document.getElementById('entryProductMeta');
            const entryStock = document.getElementById('entryStock');
            const entryQty = document.getElementById('entryQty');
            const entryRate = document.getElementById('entryRate');
            const entryLineTotal = document.getElementById('entryLineTotal');
            const entryError = document.getElementById('entryError');
            const addButton = document.getElementById('addItem');
            const formEl = body?.closest('form');
            let entrySelectedStock = '';

            function showEntryError(msg) {
                if (!entryError) return;
                entryError.textContent = msg;
                entryError.classList.remove('d-none');
            }

            function clearEntryError() {
                if (!entryError) return;
                entryError.textContent = '';
                entryError.classList.add('d-none');
            }

            function updateEntryLineTotal() {
                if (!entryLineTotal) return;
                const total = Math.max(0, Number(entryQty?.value || 0)) * Math.max(0, Number(entryRate?.value || 0));
                entryLineTotal.textContent = money(total);
            }

            function resetEntryBar() {
                if (entryRemoteSelect?._remoteSelect) {
                    entryRemoteSelect._remoteSelect.clear();
                }
                if (entryProductSearch) entryProductSearch.value = '';
                if (entryProductId) entryProductId.value = '';
                if (entryProductMeta) entryProductMeta.innerHTML = '';
                if (entryStock) entryStock.textContent = '—';
                if (entryQty) entryQty.value = '1';
                if (entryRate) entryRate.value = '';
                entrySelectedStock = '';
                clearEntryError();
                updateEntryLineTotal();
                entryProductSearch?.focus();
            }

            function syncRowUrls(clearRows = false) {
                const url = productLookupUrl();
                if (entryRemoteSelect) {
                    entryRemoteSelect.dataset.url = url;
                    if (entryRemoteSelect._remoteSelect) {
                        entryRemoteSelect._remoteSelect.url = url;
                        if (clearRows) resetEntryBar();
                    }
                }
                if (clearRows) {
                    body.querySelectorAll('tr[data-item-row]').forEach(tr => tr.remove());
                    calculate();
                }
            }
            function applySource(clearRows = false) {
                document.getElementById('purchaseSupplier')?.classList.toggle('d-none', receiptOnly());
                document.getElementById('purchaseCompany')?.classList.toggle('d-none', !receiptOnly());
                formEl.querySelectorAll('[data-financial]').forEach(el => el.classList.toggle('d-none', receiptOnly()));
                if (sourceField) document.getElementById('savePurchaseLabel').textContent = receiptOnly() ? 'Receive Stock' : 'Save Purchase';
                entryProductSearch.disabled = receiptOnly() && !selectedCompanyId;
                document.getElementById('batteryItemHint').textContent = entryProductSearch.disabled
                    ? 'Select a company to find its battery models.' : 'Search by company, model, capacity or voltage.';
                syncRowUrls(clearRows);
                sync();
            }

            sourceField?.addEventListener('change', () => applySource(true));
            const companySelectRoot = document.querySelector('[data-name="company_id"]');
            companySelectRoot?.addEventListener('remote-select:selected', e => {
                const nextId = Number(e.detail?.id || 0);
                const changed = nextId !== selectedCompanyId;
                selectedCompanyId = nextId;
                applySource(changed);
            });
            companySelectRoot?.addEventListener('remote-select:cleared', event => {
                // Typing must not delete entered items. Actual selection/explicit clearing does.
                if (event.detail?.reason === 'typing') return;
                selectedCompanyId = 0;
                applySource(true);
            });

            function addRow(item = {}) {
                if (!item.product_id) return;
                const index = nextIndex++,
                    meta = initialMeta[String(item.product_id || '')] || null,
                    tr = document.createElement('tr');
                const label = item.label || meta?.label || `Product #${item.product_id}`;
                const stockText = item.stockText || (meta ? `${meta.stock} units` : '—');
                const qty = Math.max(1, parseInt(item.quantity || 1, 10));
                const rate = Math.max(0, Math.round(Number(item.unit_price ?? (meta?.price ?? 0))));
                const financialCells = receiptOnly() ? '' : `<td data-label="Purchase rate" class="fw-semibold">${money(rate)}</td><td data-label="Amount" class="text-end fw-semibold line-total">${money(qty * rate)}</td>`;
                tr.setAttribute('data-item-row', '1');
                tr.innerHTML =
                    `<td data-label="Battery"><div class="fw-semibold text-dark">${esc(label)}</div><input type="hidden" name="items[${index}][product_id]" value="${esc(item.product_id)}"><input type="hidden" class="qty-input" name="items[${index}][quantity]" value="${qty}">${receiptOnly() ? '' : `<input type="hidden" class="rate-input" name="items[${index}][unit_price]" value="${rate}">`}</td><td data-label="Current stock" class="stock-cell text-secondary">${esc(stockText)}</td><td data-label="Quantity" class="fw-semibold">${qty}</td>${financialCells}<td><button type="button" class="btn btn-sm btn-outline-danger remove-row" title="Remove item"><i class="bi bi-x-lg"></i></button></td>`;
                body.appendChild(tr);
                calculate();
            }

            function addFromEntryBar() {
                clearEntryError();
                const productId = entryProductId?.value?.trim() || '';
                const label = entryProductSearch?.value?.trim() || '';
                const qty = parseInt(entryQty?.value || 0, 10);
                const rateRaw = entryRate?.value;
                const rate = receiptOnly() ? 0 : Number(rateRaw);
                if (!productId) {
                    showEntryError('Please select a battery from the search dropdown first.');
                    entryProductSearch?.focus();
                    return;
                }
                if (!qty || qty < 1) {
                    showEntryError('Quantity must be at least 1.');
                    entryQty?.focus();
                    return;
                }
                if (!receiptOnly() && (rateRaw === '' || Number.isNaN(rate) || rate < 0)) {
                    showEntryError('Please enter a valid purchase rate.');
                    entryRate?.focus();
                    return;
                }
                addRow({
                    product_id: productId,
                    label,
                    stockText: entrySelectedStock || '—',
                    quantity: qty,
                    unit_price: rate
                });
                resetEntryBar();
            }
            entryRemoteSelect?.addEventListener('remote-select:selected', e => {
                clearEntryError();
                const stock = e.detail.meta?.stock ?? 0;
                entrySelectedStock = `${stock} units`;
                if (entryStock) entryStock.textContent = entrySelectedStock;
                if (entryRate) entryRate.value = whole(e.detail.meta?.price ?? '');
                updateEntryLineTotal();
                entryQty?.focus();
                entryQty?.select();
            });
            entryQty?.addEventListener('input', updateEntryLineTotal);
            entryRate?.addEventListener('input', updateEntryLineTotal);
            [entryQty, entryRate].forEach(el => el?.addEventListener('keydown', e => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addFromEntryBar();
                }
            }));
            formEl?.addEventListener('submit', e => {
                if (body.querySelectorAll('tr[data-item-row]').length === 0) {
                    e.preventDefault();
                    showEntryError('Please add at least one battery before saving the purchase.');
                    entryProductSearch?.focus();
                }
            });

            function calculate() {
                let subtotal = 0;
                body.querySelectorAll('tr[data-item-row]').forEach(tr => {
                    const total = Number(tr.querySelector('.qty-input')?.value || 0) * Number(tr.querySelector(
                        '.rate-input')?.value || 0);
                    subtotal += total;
                    const lt = tr.querySelector('.line-total');
                    if (lt) lt.textContent = money(total);
                });
                document.getElementById('subtotalText').textContent = money(subtotal);
                const paid = document.getElementById('paidAmount');
                if (paid) document.getElementById('dueText').textContent = money(Math.max(0, subtotal - Number(paid
                    .value || 0)));
            }
            body.addEventListener('click', e => {
                const btn = e.target.closest('.remove-row');
                if (!btn) return;
                btn.closest('tr[data-item-row]')?.remove();
                calculate();
            });
            addButton?.addEventListener('click', addFromEntryBar);
            initialItems.filter(item => item && item.product_id).forEach(addRow);
            calculate();
            const method = document.getElementById('paymentMethod'),
                paid = document.getElementById('paidAmount');

            function sync() {
                if (!method || !paid) return;
                method.disabled = receiptOnly();
                const credit = receiptOnly() || method.value === 'credit';
                paid.disabled = credit;
                if (credit) paid.value = 0;
                calculate();
            }
            method?.addEventListener('change', sync);
            paid?.addEventListener('input', calculate);
            applySource();
        })();
    </script>
@endpush
