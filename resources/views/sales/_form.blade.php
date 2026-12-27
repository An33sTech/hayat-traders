@php
    $isEdit = isset($sale);
    $formItems = old(
        'items',
        $isEdit
            ? $sale->items
                ->map(
                    fn($item) => [
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'battery_codes' => $item->formatted_battery_details,
                    ],
                )
                ->values()
                ->all()
            : [['product_id' => '', 'quantity' => 1, 'unit_price' => '', 'battery_codes' => []]],
    );
    $productMeta = $products->mapWithKeys(
        fn($product) => [
            (string) $product->id => [
                'label' => implode(
                    ' · ',
                    array_filter([$product->company?->name, $product->model, $product->capacity_display, $product->voltage_display]),
                ),
                'price' => (float) $product->selling_price,
                'stock' => (int) $product->current_stock,
            ],
        ],
    );
    $customer = $selectedCustomer ?? ($sale->customer ?? null);
    $supplier = $selectedSupplier ?? ($sale->supplier ?? null);
    $buyerType = old('buyer_type', $supplier ? 'supplier' : (old('guest_mode') || old('guest_name') || ($isEdit && !$sale->customer_id) ? 'guest' : 'customer'));
    $isGuestMode = $buyerType === 'guest';
    $hasScrap =
        (bool) (old('scrap_weight_kg') ||
            old('scrap_amount') ||
            ($isEdit && ((float) ($sale->scrap_amount ?? 0) > 0 || (float) ($sale->scrap_weight_kg ?? 0) > 0)));
    $hasNotes = (bool) (old('notes') || ($isEdit && !empty($sale->notes)));
@endphp

@push('styles')
    <style>
        .invoice-buyer-options {
            display: flex;
            padding: 3px;
            background: #f1f5f9;
            border-radius: 10px;
        }

        .invoice-buyer-options label {
            flex: 1 0 auto;
            padding: 8px 14px;
            border-radius: 7px;
            font-size: .8125rem;
            font-weight: 600;
            color: #475569;
            text-align: center;
            cursor: pointer;
        }

        .invoice-buyer-options label:hover {
            background: #e2e8f0;
        }

        .invoice-buyer-options input:checked + label {
            color: white;
            background: #0f172a;
        }

        .invoice-buyer-options input:focus-visible + label {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }

        @media (max-width: 575.98px) {
            .invoice-buyer-options {
                width: 100%;
            }

            .invoice-buyer-options label {
                padding: 10px 4px;
            }
        }
    </style>
@endpush

{{-- MAIN TRANSACTION CARD (STEPS 1, 2, 3) --}}
<div class="card-clean transaction-items-card mb-4 shadow-sm">
    {{-- STEP 1: CUSTOMER & INVOICE DATE --}}
    <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="fw-bold">
            <span class="text-dark">Buyer & Invoice Date</span>
        </div>
        @if (!$isEdit)
            <div class="invoice-buyer-options" id="buyerType" role="radiogroup" aria-label="Buyer type">
                <input type="radio" class="btn-check" name="buyer_type" id="buyerCustomer" value="customer" @checked($buyerType === 'customer')>
                <label for="buyerCustomer">Customer</label>
                <input type="radio" class="btn-check" name="buyer_type" id="buyerGuest" value="guest" @checked($isGuestMode)>
                <label for="buyerGuest">Walk-in</label>
                @if(auth()->user()->hasPermission('suppliers.view'))
                    <input type="radio" class="btn-check" name="buyer_type" id="buyerSupplier" value="supplier" @checked($buyerType === 'supplier')>
                    <label for="buyerSupplier">Supplier</label>
                @endif
            </div>
        @else
            <span class="badge badge-soft-neutral px-3 py-1">
                <i class="bi bi-lock me-1"></i>Locked to {{ $sale->customer_display_name }}
            </span>
        @endif
    </div>

    <div class="px-3 py-2">
        <div class="row g-3">
            <div class="col-md-6 col-lg-6">
                @if ($isEdit)
                    <label for="invoiceCustomer" class="form-label small text-secondary mb-1">Buyer</label>
                    <input id="invoiceCustomer" type="text" class="form-control bg-light"
                        value="{{ $sale->customer_display_name }}"
                        disabled>
                    <div class="form-text">Buyer and invoice type cannot be changed after creation.</div>
                @else
                    @if(auth()->user()->hasPermission('suppliers.view'))
                        <div id="supplierFields" hidden>
                            <label for="supplierSelect_search" class="form-label small mb-1">Select Supplier</label>
                            <x-remote-select id="supplierSelect" name="supplier_id" :url="route('lookups.suppliers')"
                                placeholder="Search supplier name, business or mobile..." :value="$supplier?->id"
                                :text="$supplier ? ($supplier->business_name ?: $supplier->name) : ''" />
                            <div id="supplierBalance" class="small fw-semibold"></div>
                        </div>
                    @endif
                    <div id="customerFields" style="{{ $isGuestMode ? 'display:none;' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="customerSelect_search" class="form-label small text-secondary mb-0">Select Customer <span aria-hidden="true"
                                    class="text-danger">*</span></label>
                            <span id="customerBalanceIndicator">
                                @if ($customer)
                                    <span
                                        class="badge {{ $customer->current_balance > 0 ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : ($customer->current_balance < 0 ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-light text-secondary border') }} px-2 py-1">
                                        Balance:
                                        {{ $customer->current_balance > 0 ? 'Rs. ' . number_format($customer->current_balance, 0) . ' Due' : ($customer->current_balance < 0 ? 'Rs. ' . number_format(abs($customer->current_balance), 0) . ' Advance' : 'Settled') }}
                                    </span>
                                @endif
                            </span>
                        </div>
                        <x-remote-select id="customerSelect" name="customer_id" :url="route('lookups.customers')"
                            placeholder="Type customer name, business name, or mobile..." :value="old('customer_id', $customer?->id)"
                            :text="$customer
                                ? ($customer->business_name ?: $customer->name) .
                                    ($customer->mobile ? ' · ' . $customer->mobile : '')
                                : ''" :subtitle="$customer
                                ? ($customer->current_balance > 0
                                    ? 'Outstanding: Rs. ' . number_format($customer->current_balance, 0)
                                    : ($customer->current_balance < 0
                                        ? 'Customer credit: Rs. ' . number_format(abs($customer->current_balance), 0)
                                        : 'No balance due'))
                                : ''" :required="!$isGuestMode"
                            :quick-create="auth()->user()->hasPermission('customers.manage') ? route('lookups.customers.quick-create') : null"
                            quick-label="Add Customer" />
                    </div>

                    {{-- Walk-in / Cash Guest Mode --}}
                    <div id="guestFields" style="{{ !$isGuestMode ? 'display:none;' : '' }}">
                        <div class="row g-2">
                            <div class="col-sm-7">
                                <label for="guestNameInput" class="form-label small text-secondary mb-1">Customer Name <span aria-hidden="true"
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-secondary"><i
                                            class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" name="guest_name" id="guestNameInput"
                                        placeholder="Enter customer name" value="{{ old('guest_name') }}">
                                </div>
                            </div>
                            <div class="col-sm-5">
                                <label for="guestMobileInput" class="form-label small text-secondary mb-1">Mobile <span
                                        class="text-secondary fw-normal">(optional)</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-secondary"><i
                                            class="bi bi-telephone"></i></span>
                                    <input type="text" class="form-control" name="guest_mobile" id="guestMobileInput"
                                        placeholder="0300-1234567" value="{{ old('guest_mobile') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-sm-6 col-md-3 col-lg-3">
                <label for="invoiceDate" class="form-label small text-secondary mb-1">Invoice Date <span aria-hidden="true"
                        class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-secondary"><i class="bi bi-calendar3"></i></span>
                    <input id="invoiceDate" type="date" class="form-control" name="invoice_date"
                        value="{{ old('invoice_date', $isEdit ? $sale->invoice_date?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                        required>
                </div>
            </div>

            <div class="col-sm-6 col-md-3 col-lg-3">
                <label for="invoiceVehicleNumber" class="form-label small text-secondary mb-1">Vehicle No. <span
                        class="text-secondary fw-normal">(optional)</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-secondary"><i class="bi bi-truck"></i></span>
                    <input id="invoiceVehicleNumber" type="text" class="form-control" name="vehicle_number" placeholder="e.g. KHI-1234"
                        maxlength="255" value="{{ old('vehicle_number', $isEdit ? $sale->vehicle_number : '') }}">
                </div>
            </div>
        </div>
    </div>

    {{-- STEP 2: BATTERY ITEMS --}}
    <div
        class="px-3 py-2 border-top border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light-subtle">
        <div class="fw-bold">
            <span class="text-dark">Batteries</span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="entryCodesToggle">
                <label class="form-check-label small fw-semibold text-secondary cursor-pointer user-select-none"
                    for="entryCodesToggle">
                    Serial / Code
                </label>
            </div>
            <button type="button" class="btn btn-sm btn-primary fw-semibold px-3" id="addItem">
                <i class="bi bi-plus-lg me-1"></i>Add Battery
            </button>
        </div>
    </div>

    <div class="text-danger small fw-semibold px-3 pt-2 d-none" id="entryError"></div>

    <div class="table-responsive">
        <table class="table table-clean align-middle transaction-items-table mb-0">
            <thead>
                <tr>
                    <th style="min-width:200px">Battery</th>
                    <th style="width:115px" class="text-center">Quantity</th>
                    <th style="width:135px" class="text-end">Price (Rs.)</th>
                    <th style="width:130px" class="text-end">Total</th>
                    <th style="width:40px" class="text-center"></th>
                </tr>
            </thead>
            <tbody>
                <tr id="batteryEntryBar">
                    <td data-label="Battery">
                        <div class="remote-select" id="entryRemoteSelect" data-remote-select
                            data-url="{{ route('lookups.products', ['context' => 'sale']) }}">
                            <div class="input-group">
                                <span class="input-group-text bg-light text-secondary"><i
                                        class="bi bi-search"></i></span>
                                <input type="text" class="form-control remote-select-search"
                                    id="entryProductSearch" autocomplete="off" aria-label="Battery"
                                    placeholder="Search by company, model or code...">
                            </div>
                            <input type="hidden" class="remote-select-value" id="entryProductId" value="">
                            <div class="remote-select-results shadow-sm" hidden></div>
                            <div class="form-text remote-select-selected small text-secondary mt-1"
                                id="entryProductMeta"></div>
                        </div>
                        <div id="entryCodesContainer" style="display:none;"></div>
                    </td>
                    <td data-label="Quantity">
                        <input type="number" min="1" step="1"
                            class="form-control text-end fw-semibold" id="entryQty" aria-label="Quantity" value="1">
                    </td>
                    <td data-label="Price (Rs.)">
                        <input type="number" min="0" step="1"
                            class="form-control text-end fw-semibold" id="entryRate" aria-label="Sale price" placeholder="0">
                    </td>
                    <td data-label="Amount" class="text-end fw-bold text-dark" id="entryLineTotal">Rs. 0</td>
                    <td></td>
                </tr>
            </tbody>
            <tbody id="saleItems"></tbody>
            <tfoot class="bg-light-subtle border-top">
                <tr>
                    <td class="text-secondary small fw-semibold">
                        <span id="tableItemsCount">0 items</span>
                    </td>
                    <td class="text-center fw-bold text-dark" id="tableTotalQty">0</td>
                    <td class="text-end text-secondary small fw-semibold">Subtotal:</td>
                    <td class="text-end fw-bold text-dark fs-6" id="tableSubtotalText">Rs. 0</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- STEP 3: OPTIONAL ADJUSTMENTS --}}
    <div class="p-3 border-top border-bottom bg-light-subtle">
        <div class="fw-bold d-flex align-items-center gap-2">
            <span class="text-dark">Additional Details</span>
            <span class="badge bg-light text-secondary border small ms-1">Optional</span>
        </div>
    </div>

    <div class="p-3">
        {{-- Scrap Battery Accordion / Toggle --}}
        <div class="rounded-3 p-3 mb-3 bg-light-subtle">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="scrapToggle"
                    @checked($hasScrap)>
                <label class="form-check-label fw-semibold text-dark cursor-pointer user-select-none"
                    for="scrapToggle">
                    <i class="bi bi-recycle text-warning-emphasis me-1"></i> Buyer has an old battery to exchange
                </label>
            </div>

            <div id="scrapSection" class="mt-3 pt-3 border-top" style="{{ $hasScrap ? '' : 'display:none;' }}">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label for="scrapWeight" class="form-label small text-secondary mb-1">Old Battery Weight (kg)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" min="0" step="0.001" class="form-control"
                                name="scrap_weight_kg" id="scrapWeight" placeholder="0.000"
                                value="{{ old('scrap_weight_kg', $isEdit ? (float) $sale->scrap_weight_kg : '') }}">
                            <span class="input-group-text bg-light text-secondary">kg</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="scrapRate" class="form-label small text-secondary mb-1">Price per kg</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-secondary">Rs.</span>
                            <input type="number" min="0" step="1" class="form-control"
                                name="scrap_rate_per_kg" id="scrapRate" placeholder="0"
                                value="{{ old('scrap_rate_per_kg', $isEdit ? number_format((float) $sale->scrap_rate_per_kg, 0, '.', '') : '') }}">
                            <span class="input-group-text bg-light text-secondary">/kg</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="scrapAmount" class="form-label small text-secondary mb-1">Fixed Old Battery Value (requires weight)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-secondary">Rs.</span>
                            <input type="number" min="0" step="1" class="form-control"
                                name="scrap_amount" id="scrapAmount" placeholder="0"
                                value="{{ old('scrap_amount', $isEdit ? number_format((float) $sale->scrap_amount, 0, '.', '') : '') }}">
                        </div>
                        <div class="form-text">A positive fixed value overrides the rate. Clear it to use weight × rate.</div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded-2 mt-2"
                    style="background:#fff9eb; border:1px solid #f2e2be;">
                    <span class="small fw-semibold text-warning-emphasis">
                        <i class="bi bi-arrow-down-circle-fill me-1 text-warning"></i>Old Battery Credit:
                    </span>
                    <strong class="fs-6" style="color:#94600a;" id="scrapAmountText">Rs. 0</strong>
                </div>
            </div>
        </div>

        {{-- Notes Accordion / Toggle --}}
        <div class="rounded-3 p-3 bg-light-subtle">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="notesToggle"
                    @checked($hasNotes)>
                <label id="invoiceNotesLabel" class="form-check-label fw-semibold text-dark cursor-pointer user-select-none"
                    for="notesToggle">
                    <i class="bi bi-chat-square-text text-secondary me-1"></i> Notes / Warranty Details
                </label>
            </div>

            <div id="notesSection" class="mt-3 pt-3 border-top" style="{{ $hasNotes ? '' : 'display:none;' }}">
                <textarea class="form-control" name="notes" rows="2" aria-labelledby="invoiceNotesLabel"
                    placeholder="Add warranty details, delivery notes or other remarks...">{{ old('notes', $isEdit ? $sale->notes : '') }}</textarea>
            </div>
        </div>
    </div>
</div>

{{-- PAYMENT & CHECKOUT CARD --}}
<div class="card-clean mb-4 shadow-sm">
    <div class="px-3 py-2 border-bottom fw-bold">
        <span class="text-dark">Payment</span>
    </div>

    <div class="p-3">
        <div class="row g-4 align-items-start">
            {{-- Left Side: Payment Details --}}
            <div class="col-lg-7 col-md-7">
                @if (!$isEdit)
                    {{-- Payment Mode --}}
                    <div class="mb-3">
                        <span id="invoicePaymentLabel" class="form-label small text-secondary mb-1 d-block">Payment Method <span
                                class="text-danger" aria-hidden="true">*</span></span>
                        <div class="btn-group w-100 p-1 bg-light border rounded-2" role="group"
                            id="paymentMethodGroup" aria-labelledby="invoicePaymentLabel">
                            <input type="radio" class="btn-check" name="payment_choice" id="payCash"
                                value="cash" autocomplete="off" @checked(old('initial_payment_method') === 'cash' || ($isGuestMode && old('initial_payment_method') !== 'bank'))>
                            <label class="btn btn-sm rounded fw-semibold text-secondary" for="payCash"
                                id="lblCash">
                                <i class="bi bi-cash me-1"></i>Cash
                            </label>

                            <input type="radio" class="btn-check" name="payment_choice" id="payCredit"
                                value="credit" autocomplete="off" @checked(old('initial_payment_method', 'credit') === 'credit' && !$isGuestMode)>
                            <label class="btn btn-sm rounded fw-semibold text-secondary" for="payCredit"
                                id="lblCredit">
                                <i class="bi bi-journal-bookmark me-1"></i>Credit / Pay Later
                            </label>

                            <input type="radio" class="btn-check" name="payment_choice" id="payBank"
                                value="bank" autocomplete="off" @checked(old('initial_payment_method') === 'bank')>
                            <label class="btn btn-sm rounded fw-semibold text-secondary" for="payBank"
                                id="lblBank">
                                <i class="bi bi-bank me-1"></i>Bank / Cheque
                            </label>
                        </div>
                        <select class="d-none" name="initial_payment_method" id="paymentMethod">
                            <option value="cash" @selected(old('initial_payment_method') === 'cash' || ($isGuestMode && old('initial_payment_method') !== 'bank'))>Cash</option>
                            <option value="credit" @selected(old('initial_payment_method', 'credit') === 'credit' && !$isGuestMode)>Credit</option>
                            <option value="bank" @selected(old('initial_payment_method') === 'bank')>Bank</option>
                        </select>
                    </div>

                    {{-- Amount & Bank Reference Row --}}
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6" id="paidContainer">
                            <label for="paidAmount" class="form-label small text-secondary mb-1">Amount Paid</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-secondary">Rs.</span>
                                <input type="number" step="1" min="0" name="paid_amount"
                                    id="paidAmount" class="form-control fw-bold"
                                    value="{{ old('paid_amount', 0) }}">
                            </div>
                        </div>

                        <div class="col-sm-6" id="bankRefContainer">
                            <label for="invoicePaymentReference" class="form-label small text-secondary mb-1">Payment Reference <span
                                    class="fw-normal">(optional)</span></label>
                            <input id="invoicePaymentReference" type="text" name="payment_reference_no" class="form-control"
                                placeholder="Cheque No. or transaction ID" value="{{ old('payment_reference_no') }}">
                        </div>
                    </div>

                    {{-- Status Box --}}
                    <div class="rounded-2 p-2 px-3 bg-light-subtle">
                        <div class="d-flex justify-content-between py-1 small">
                            <span id="dueLabel" class="text-secondary">Amount Still Due:</span>
                            <strong id="dueText" class="text-success fw-bold">Rs. 0 (Settled)</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 small border-top mt-1 pt-1"
                            id="projectedBalanceRow">
                            <span class="text-secondary">Account Balance After This Sale:</span>
                            <strong id="projectedBalanceText" class="text-secondary fw-semibold">Settled</strong>
                        </div>
                    </div>
                @else
                    <div class="alert alert-light border small my-2">
                        @if(!$sale->customer_id && !$sale->supplier_id)
                            Guest invoices remain fully settled using the original cash/bank method.
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="confirmGuestSettlement" name="confirm_guest_settlement" value="1" @checked(old('confirm_guest_settlement'))>
                                <label class="form-check-label" for="confirmGuestSettlement">I confirm any corrected receipt amount or date reflects the actual guest payment.</label>
                            </div>
                            @error('confirm_guest_settlement')<div class="text-danger">{{ $message }}</div>@enderror
                        @else
                            <i class="bi bi-info-circle me-1 text-primary"></i>Payments are recorded via <strong>{{ $sale->supplier_id ? 'Supplier Receivables' : 'Customer Payments' }}</strong>.
                        @endif
                    </div>
                @endif
            </div>

            {{-- Right Side: Bill Summary & Action --}}
            <div class="col-lg-5 col-md-5">
                <div class="bg-light-subtle border rounded-3 p-3">
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <span class="text-secondary small">Subtotal</span>
                        <strong id="subtotalText" class="text-dark">Rs. 0</strong>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-1">
                        <label for="discountAmount" class="text-secondary small">Discount</label>
                        <div class="input-group input-group-sm" style="max-width: 140px;">
                            <span class="input-group-text bg-light text-secondary py-0">Rs.</span>
                            <input type="number" min="0" step="1"
                                class="form-control form-control-sm text-end fw-semibold" name="discount_amount"
                                id="discountAmount" placeholder="0"
                                value="{{ old('discount_amount', $isEdit ? number_format((float) $sale->discount_amount, 0, '.', '') : 0) }}">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center py-1 text-warning-emphasis"
                        id="summaryScrapRow" style="{{ $hasScrap ? '' : 'display:none;' }}">
                        <span class="small"><i class="bi bi-recycle me-1"></i>Old Battery Credit</span>
                        <strong id="summaryScrapCreditText" class="small">- Rs. 0</strong>
                    </div>

                    <hr class="my-2">

                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <div>
                            <div class="text-uppercase text-secondary fw-bold"
                                style="font-size: 0.72rem; letter-spacing: 0.04em;">Total to Pay</div>
                            <span class="badge bg-secondary-subtle text-secondary border small mt-1"
                                id="itemsCountBadge">0 batteries</span>
                        </div>
                        <div class="fs-3 fw-bold text-dark" id="invoiceTotalText">Rs. 0</div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm" id="submitBtn">
                        <i class="bi bi-check2-circle me-2"></i>{{ $isEdit ? 'Update Invoice' : 'Save Invoice' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const initialMeta = @json($productMeta);
            const initialItems = @json($formItems);
            const body = document.getElementById('saleItems');
            const addButton = document.getElementById('addItem');
            const discountInput = document.getElementById('discountAmount');
            const methodSelect = document.getElementById('paymentMethod');
            const paidInput = document.getElementById('paidAmount');
            const buyerType = document.getElementById('buyerType');
            const buyerMode = () => buyerType?.querySelector('input:checked')?.value ?? @json($buyerType);
            let supplierBalance = @json((float) ($supplier?->current_balance ?? 0));
            const customerFields = document.getElementById('customerFields');
            const guestFields = document.getElementById('guestFields');
            const hiddenCustomer = document.querySelector('input[name="customer_id"]');
            const guestNameInput = document.getElementById('guestNameInput');
            const guestMobileInput = document.getElementById('guestMobileInput');
            const payCreditRadio = document.getElementById('payCredit');
            const payCashRadio = document.getElementById('payCash');
            const payBankRadio = document.getElementById('payBank');
            const lblCredit = document.getElementById('lblCredit');
            const lblCash = document.getElementById('lblCash');
            const lblBank = document.getElementById('lblBank');
            const scrapToggle = document.getElementById('scrapToggle');
            const scrapSection = document.getElementById('scrapSection');
            const notesToggle = document.getElementById('notesToggle');
            const notesSection = document.getElementById('notesSection');
            const scrapWeight = document.getElementById('scrapWeight');
            const scrapRate = document.getElementById('scrapRate');
            const scrapAmount = document.getElementById('scrapAmount');

            let nextIndex = 0;
            let customerBalance = @json((float) ($customer?->current_balance ?? 0));

            const money = value => 'Rs. ' + Math.abs(Number(value || 0)).toLocaleString('en-PK', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
            const whole = value => (value === '' || value === null || value === undefined) ? '' : Math.round(Number(
                value || 0));
            const esc = value => String(value ?? '').replace(/[&<>'"]/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#039;',
                '"': '&quot;'
            } [c]));

            // Step 3 Collapsibles
            scrapToggle?.addEventListener('change', () => {
                if (scrapSection) {
                    scrapSection.style.display = scrapToggle.checked ? 'block' : 'none';
                    if (!scrapToggle.checked) {
                        if (scrapWeight) scrapWeight.value = '';
                        if (scrapRate) scrapRate.value = '';
                        if (scrapAmount) scrapAmount.value = '';
                    }
                    calculate();
                }
            });

            notesToggle?.addEventListener('change', () => {
                if (notesSection) {
                    notesSection.style.display = notesToggle.checked ? 'block' : 'none';
                }
            });

            const entryBar = document.getElementById('batteryEntryBar');
            const entryRemoteSelect = document.getElementById('entryRemoteSelect');
            const entryProductSearch = document.getElementById('entryProductSearch');
            const entryProductId = document.getElementById('entryProductId');
            const entryProductMeta = document.getElementById('entryProductMeta');
            const entryQty = document.getElementById('entryQty');
            const entryRate = document.getElementById('entryRate');
            const entryLineTotal = document.getElementById('entryLineTotal');
            const entryCodesContainer = document.getElementById('entryCodesContainer');
            const entryCodesToggle = document.getElementById('entryCodesToggle');
            const entryError = document.getElementById('entryError');
            const formEl = body?.closest('form');

            function updateEntryLineTotal() {
                if (!entryLineTotal) return;
                const qty = Math.max(0, Number(entryQty?.value || 0));
                const rate = Math.max(0, Number(entryRate?.value || 0));
                entryLineTotal.textContent = money(qty * rate);
            }

            function showEntryError(message) {
                if (!entryError) return;
                entryError.textContent = message;
                entryError.classList.remove('d-none');
            }

            function clearEntryError() {
                if (!entryError) return;
                entryError.textContent = '';
                entryError.classList.add('d-none');
            }

            function renderEntryCodes(existingCodes = null) {
                if (!entryCodesContainer) return;

                if (!entryCodesToggle?.checked) {
                    entryCodesContainer.style.display = 'none';
                    entryCodesContainer.innerHTML = '';
                    return;
                }

                entryCodesContainer.style.display = 'block';
                const qty = parseInt(entryQty?.value || 0, 10);
                let units = existingCodes;
                if (!units) {
                    const codeInputs = entryCodesContainer.querySelectorAll('.battery-code-input');
                    units = [];
                    codeInputs.forEach(ci => {
                        units.push({
                            code: ci.value || '',
                            vehicle: ''
                        });
                    });
                }

                if (qty >= 1 && qty <= 5) {
                    let inputsHtml = '';
                    for (let i = 0; i < qty; i++) {
                        const u = units[i] || {};
                        const valCode = typeof u === 'string' ? u : (u.code || '');

                        inputsHtml += `
                        <div class="col-12 col-sm-6 col-md-4 mb-1">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text py-0 px-2 bg-white text-secondary fw-semibold" style="font-size:0.72rem; min-width:68px;">Unit #${i + 1}</span>
                                <input type="text" class="form-control form-control-sm font-monospace battery-code-input bg-white"
                                       placeholder="Serial / Code"
                                       value="${esc(valCode)}"
                                       maxlength="100" style="font-size:0.8rem;" aria-label="Battery serial or code for unit ${i + 1}">
                            </div>
                        </div>
                    `;
                    }

                    entryCodesContainer.innerHTML = `
                    <div class="p-2 mt-2 rounded-2 bg-white border">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="text-secondary fw-semibold" style="font-size:0.74rem;">
                                <i class="bi bi-upc-scan me-1"></i>Serial / Code (${qty} unit${qty > 1 ? 's' : ''})
                            </span>
                            <span class="text-secondary" style="font-size:0.7rem;">Optional</span>
                        </div>
                        <div class="row g-1">
                            ${inputsHtml}
                        </div>
                    </div>
                `;
                } else {
                    entryCodesContainer.innerHTML = '';
                }
            }

            function resetEntryBar() {
                entryRemoteSelect?._remoteSelect?.clear();
                if (entryProductSearch) entryProductSearch.value = '';
                if (entryProductId) entryProductId.value = '';
                if (entryProductMeta) entryProductMeta.innerHTML = '';
                if (entryQty) entryQty.value = '1';
                if (entryRate) entryRate.value = '';
                clearEntryError();
                renderEntryCodes([]);
                updateEntryLineTotal();
                entryProductSearch?.focus();
            }

            function syncEmptyRow() {}

            function addRow(item = {}) {
                if (!item.product_id) return;

                const index = nextIndex++;
                const meta = initialMeta[String(item.product_id || '')] || null;
                const label = item.label || meta?.label || `Product #${item.product_id}`;
                const qty = Math.max(1, parseInt(item.quantity || 1, 10));
                const rate = Math.max(0, Math.round(Number(item.unit_price ?? (meta?.price ?? 0))));
                const lineTotal = qty * rate;
                const codes = Array.isArray(item.battery_codes) ? item.battery_codes : [];

                const hiddenCodesHtml = codes.map((c, i) => {
                    const codeVal = typeof c === 'string' ? c : (c.code || '');
                    const vehVal = typeof c === 'string' ? '' : (c.vehicle || '');
                    return `
                    <input type="hidden" name="items[${index}][battery_codes][${i}][code]" value="${esc(codeVal)}">
                    <input type="hidden" name="items[${index}][battery_codes][${i}][vehicle]" value="${esc(vehVal)}">
                `;
                }).join('');

                const visibleCodesHtml = codes
                    .filter(c => {
                        const codeVal = typeof c === 'string' ? c : (c.code || '');
                        const vehVal = typeof c === 'string' ? '' : (c.vehicle || '');
                        return codeVal !== '' || vehVal !== '';
                    })
                    .map((c, i) => {
                        const codeVal = typeof c === 'string' ? c : (c.code || '');
                        const vehVal = typeof c === 'string' ? '' : (c.vehicle || '');
                        const parts = [];
                        if (codeVal) parts.push(`<span class="font-monospace">${esc(codeVal)}</span>`);
                        if (vehVal) parts.push(`<span class="text-secondary">(${esc(vehVal)})</span>`);
                        return `<span class="badge bg-light text-dark border fw-normal me-1 mt-1">#${i + 1}: ${parts.join(' ')}</span>`;
                    }).join('');

                const tr = document.createElement('tr');
                tr.setAttribute('data-item-row', '1');
                tr.innerHTML = `
            <td data-label="Battery">
                <div class="fw-semibold text-dark">${esc(label)}</div>
                ${visibleCodesHtml ? `<div class="mt-1 d-flex flex-wrap">${visibleCodesHtml}</div>` : ''}
                <input type="hidden" name="items[${index}][product_id]" value="${esc(item.product_id)}">
                <input type="hidden" class="qty-input" name="items[${index}][quantity]" value="${qty}">
                <input type="hidden" class="rate-input" name="items[${index}][unit_price]" value="${rate}">
                ${hiddenCodesHtml}
            </td>
            <td data-label="Quantity" class="text-center fw-semibold text-dark">${qty}</td>
            <td data-label="Price (Rs.)" class="text-end fw-semibold text-dark">${money(rate)}</td>
            <td data-label="Amount" class="text-end fw-bold line-total text-dark">${money(lineTotal)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle remove-row d-inline-flex align-items-center justify-content-center" style="width:30px;height:30px;" title="Delete item">
                    <i class="bi bi-trash3"></i>
                </button>
            </td>`;
                body.appendChild(tr);
                syncEmptyRow();
                calculate();
            }

            function addFromEntryBar() {
                clearEntryError();
                const productId = entryProductId?.value?.trim() || '';
                const label = entryProductSearch?.value?.trim() || '';
                const qty = parseInt(entryQty?.value || 0, 10);
                const rateRaw = entryRate?.value;
                const rate = Number(rateRaw);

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
                if (rateRaw === '' || Number.isNaN(rate) || rate < 0) {
                    showEntryError('Please enter a valid price.');
                    entryRate?.focus();
                    return;
                }

                const batteryCodes = [];
                if (entryCodesToggle?.checked && entryCodesContainer) {
                    const codeInputs = entryCodesContainer.querySelectorAll('.battery-code-input');
                    const vehInputs = entryCodesContainer.querySelectorAll('.battery-vehicle-input');
                    codeInputs.forEach((ci, idx) => {
                        batteryCodes.push({
                            code: ci.value.trim(),
                            vehicle: (vehInputs[idx]?.value || '').trim()
                        });
                    });
                }

                addRow({
                    product_id: productId,
                    label,
                    quantity: qty,
                    unit_price: rate,
                    battery_codes: batteryCodes
                });

                resetEntryBar();
            }

            entryRemoteSelect?.addEventListener('remote-select:selected', event => {
                clearEntryError();
                const selected = event.detail;
                if (entryRate) {
                    entryRate.value = whole(selected.meta?.price ?? '');
                }
                updateEntryLineTotal();
                entryQty?.focus();
                entryQty?.select();
            });

            entryCodesToggle?.addEventListener('change', () => renderEntryCodes());
            entryQty?.addEventListener('input', () => {
                renderEntryCodes();
                updateEntryLineTotal();
            });
            entryRate?.addEventListener('input', updateEntryLineTotal);
            [entryQty, entryRate].forEach(el => {
                el?.addEventListener('keydown', e => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        addFromEntryBar();
                    }
                });
            });

            formEl?.addEventListener('submit', e => {
                if (body.querySelectorAll('tr[data-item-row]').length === 0) {
                    e.preventDefault();
                    showEntryError('Please add at least one battery before saving the invoice.');
                    entryBar?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    entryProductSearch?.focus();
                }
            });

            renderEntryCodes([]);

            function calculateScrap() {
                if (!scrapToggle || !scrapToggle.checked) {
                    return {
                        amount: 0,
                        weight: 0,
                        rate: 0
                    };
                }
                const weight = Number(scrapWeight?.value || 0);
                const rate = Number(scrapRate?.value || 0);
                const fixedAmount = Number(scrapAmount?.value || 0);

                if (fixedAmount > 0) {
                    return {
                        amount: fixedAmount,
                        weight,
                        rate: weight > 0 ? Math.round(fixedAmount / weight) : 0
                    };
                }

                if (weight > 0 && rate > 0) {
                    return {
                        amount: Math.round(weight * rate),
                        weight,
                        rate
                    };
                }

                return {
                    amount: 0,
                    weight: 0,
                    rate: 0
                };
            }

            function calculate() {
                let subtotal = 0;
                let totalQty = 0;
                const rows = body.querySelectorAll('tr[data-item-row]');
                rows.forEach(tr => {
                    const qty = Number(tr.querySelector('.qty-input')?.value || 0);
                    const rate = Number(tr.querySelector('.rate-input')?.value || 0);
                    const lineTotal = qty * rate;
                    subtotal += lineTotal;
                    totalQty += qty;
                    const lineTotalEl = tr.querySelector('.line-total');
                    if (lineTotalEl) lineTotalEl.textContent = money(lineTotal);
                });

                const discount = Math.max(0, Number(discountInput?.value || 0));
                const total = Math.max(0, subtotal - discount);
                const scrap = calculateScrap();
                const scrapCredit = scrap.amount;
                const netPayable = Math.max(0, total - scrapCredit);

                // Update live table summary
                const subtotalTextEl = document.getElementById('subtotalText');
                if (subtotalTextEl) subtotalTextEl.textContent = money(subtotal);

                const tableSubtotalEl = document.getElementById('tableSubtotalText');
                if (tableSubtotalEl) tableSubtotalEl.textContent = money(subtotal);

                const tableTotalQtyEl = document.getElementById('tableTotalQty');
                if (tableTotalQtyEl) tableTotalQtyEl.textContent = totalQty;

                const tableItemsCountEl = document.getElementById('tableItemsCount');
                if (tableItemsCountEl) tableItemsCountEl.textContent =
                    `${rows.length} battery item${rows.length === 1 ? '' : 's'}`;

                const itemsCountBadgeEl = document.getElementById('itemsCountBadge');
                if (itemsCountBadgeEl) itemsCountBadgeEl.textContent =
                    `${totalQty} ${totalQty === 1 ? 'battery' : 'batteries'}`;

                const invoiceTotalEl = document.getElementById('invoiceTotalText');
                if (invoiceTotalEl) invoiceTotalEl.textContent = money(netPayable);

                // Scrap credit display
                const scrapTextEl = document.getElementById('scrapAmountText');
                if (scrapTextEl) scrapTextEl.textContent = money(scrapCredit);

                const summaryScrapCreditEl = document.getElementById('summaryScrapCreditText');
                if (summaryScrapCreditEl) summaryScrapCreditEl.textContent = `- ${money(scrapCredit)}`;

                const summaryScrapRow = document.getElementById('summaryScrapRow');
                if (summaryScrapRow) {
                    summaryScrapRow.style.display = (scrapToggle && scrapToggle.checked && scrapCredit > 0) ? 'flex' :
                        'none';
                }

                const isGuest = buyerMode() === 'guest';

                // If Cash mode is selected (or guest mode), default paid amount to netPayable
                if (isGuest && paidInput) {
                    paidInput.value = netPayable;
                } else if (methodSelect && methodSelect.value === 'cash' && (!paidInput.dataset.manualEdited || Number(
                        paidInput.value) > netPayable)) {
                    paidInput.value = netPayable;
                }

                const paidVal = Number(paidInput?.value || 0);
                const dueTextEl = document.getElementById('dueText');
                if (dueTextEl) {
                    const due = isGuest ? 0 : Math.max(0, netPayable - paidVal);
                    if (due === 0) {
                        dueTextEl.textContent = 'Rs. 0 (Paid)';
                        dueTextEl.className = 'text-success fw-bold';
                    } else {
                        dueTextEl.textContent = money(due);
                        dueTextEl.className = 'text-danger fw-bold';
                    }
                }

                const projectedBalanceEl = document.getElementById('projectedBalanceText');
                if (projectedBalanceEl) {
                    if (isGuest) {
                        projectedBalanceEl.textContent = 'No Balance Due';
                        projectedBalanceEl.className = 'text-success fw-bold';
                    } else {
                        if (buyerMode() === 'supplier') {
                            projectedBalanceEl.textContent = supplierBalanceLabel(supplierBalance - total + scrapCredit + paidVal);
                            return;
                        }
                        const projected = customerBalance + total - scrapCredit - paidVal;
                        if (projected > 0) {
                            projectedBalanceEl.textContent = money(projected) + ' Due';
                            projectedBalanceEl.className = 'text-danger fw-bold';
                        } else if (projected < 0) {
                            projectedBalanceEl.textContent = money(projected) + ' Advance';
                            projectedBalanceEl.className = 'text-success fw-bold';
                        } else {
                            projectedBalanceEl.textContent = 'No Balance Due';
                            projectedBalanceEl.className = 'text-success fw-bold';
                        }
                    }
                }
            }

            body.addEventListener('click', e => {
                const btn = e.target.closest('.remove-row');
                if (!btn) return;
                btn.closest('tr[data-item-row]')?.remove();
                syncEmptyRow();
                calculate();
            });

            addButton?.addEventListener('click', addFromEntryBar);

            [discountInput, scrapWeight, scrapRate, scrapAmount].forEach(el => el?.addEventListener('input',
                calculate));
            paidInput?.addEventListener('input', () => {
                if (paidInput) paidInput.dataset.manualEdited = 'true';
                calculate();
            });

            initialItems.filter(item => item && item.product_id).forEach(addRow);
            syncEmptyRow();

            document.querySelector('[data-name="customer_id"]')?.addEventListener('remote-select:selected', event => {
                customerBalance = Number(event.detail.meta?.balance || 0);
                const indicator = document.getElementById('customerBalanceIndicator');
                if (indicator) {
                    if (customerBalance > 0) {
                        indicator.innerHTML =
                            `<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle px-2 py-1">Balance: ${money(customerBalance)} Due</span>`;
                    } else if (customerBalance < 0) {
                        indicator.innerHTML =
                            `<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-2 py-1">Advance: ${money(Math.abs(customerBalance))}</span>`;
                    } else {
                        indicator.innerHTML =
                            `<span class="badge bg-light text-secondary border px-2 py-1">No Balance Due</span>`;
                    }
                }
                calculate();
            });

            document.querySelector('[data-name="customer_id"]')?.addEventListener('remote-select:cleared', () => {
                customerBalance = 0;
                const indicator = document.getElementById('customerBalanceIndicator');
                if (indicator) indicator.textContent = '';
                calculate();
            });

            // Payment method buttons logic (Smart defaults)
            function updatePaymentPills(val) {
                if (!lblCredit || !lblCash || !lblBank) return;
                [lblCredit, lblCash, lblBank].forEach(l => {
                    l.className = 'btn btn-sm rounded fw-semibold text-secondary';
                });
                if (val === 'cash' && lblCash) {
                    lblCash.className = 'btn btn-sm rounded fw-semibold btn-primary text-white shadow-sm';
                    if (payCashRadio) payCashRadio.checked = true;
                } else if (val === 'credit' && lblCredit) {
                    lblCredit.className = 'btn btn-sm rounded fw-semibold btn-primary text-white shadow-sm';
                    if (payCreditRadio) payCreditRadio.checked = true;
                } else if (val === 'bank' && lblBank) {
                    lblBank.className = 'btn btn-sm rounded fw-semibold btn-primary text-white shadow-sm';
                    if (payBankRadio) payBankRadio.checked = true;
                }
            }

            function syncPayment(userTriggered = false) {
                if (!methodSelect || !paidInput) return;
                const isGuest = buyerMode() === 'guest';

                if (isGuest) {
                    if (methodSelect.value !== 'cash' && methodSelect.value !== 'bank') {
                        methodSelect.value = 'cash';
                    }
                    updatePaymentPills(methodSelect.value);
                    if (payCreditRadio) payCreditRadio.disabled = true;
                    if (lblCredit) lblCredit.style.opacity = '0.35';
                    paidInput.disabled = true;
                } else {
                    if (payCreditRadio) payCreditRadio.disabled = false;
                    if (lblCredit) lblCredit.style.opacity = '1';

                    const currentMethod = methodSelect.value;
                    updatePaymentPills(currentMethod);

                    if (userTriggered) {
                        delete paidInput.dataset.manualEdited;
                        const netPayable = Math.max(0, Array.from(body.querySelectorAll('tr[data-item-row]')).reduce((
                            sum, tr) => {
                            return sum + (Number(tr.querySelector('.qty-input')?.value || 0) * Number(tr
                                .querySelector('.rate-input')?.value || 0));
                        }, 0) - Math.max(0, Number(discountInput?.value || 0)) - calculateScrap().amount);

                        if (currentMethod === 'credit') {
                            paidInput.value = 0;
                            paidInput.disabled = true;
                        } else if (currentMethod === 'cash' || currentMethod === 'bank') {
                            paidInput.disabled = false;
                            paidInput.value = netPayable;
                        }
                    } else {
                        paidInput.disabled = (currentMethod === 'credit');
                    }
                }
                calculate();
            }

            [payCreditRadio, payCashRadio, payBankRadio].forEach(r => {
                r?.addEventListener('change', () => {
                    if (methodSelect) {
                        methodSelect.value = r.value;
                        syncPayment(true);
                    }
                });
            });

            methodSelect?.addEventListener('change', () => syncPayment(true));

            function supplierBalanceLabel(amount) {
                if (!amount) return 'Settled';
                return money(Math.abs(amount)) + (amount > 0 ? ' Payable' : ' Receivable');
            }

            const supplierFields = document.getElementById('supplierFields');
            const supplierInput = document.getElementById('supplierSelect');
            function updateSupplierBalance(amount) {
                supplierBalance = Number(amount || 0);
                document.getElementById('supplierBalance').textContent = supplierInput.value
                    ? 'Current balance: ' + supplierBalanceLabel(supplierBalance) : '';
                calculate();
            }
            supplierFields?.addEventListener('remote-select:selected', event => updateSupplierBalance(event.detail.meta?.balance));
            supplierFields?.addEventListener('remote-select:cleared', () => updateSupplierBalance(0));

            function syncBuyer() {
                const mode = buyerMode();
                if (customerFields) customerFields.style.display = mode === 'customer' ? 'block' : 'none';
                if (guestFields) guestFields.style.display = mode === 'guest' ? 'block' : 'none';
                if (supplierFields) supplierFields.hidden = mode !== 'supplier';
                if (hiddenCustomer) hiddenCustomer.disabled = mode !== 'customer';
                if (supplierInput) supplierInput.disabled = mode !== 'supplier';
                if (guestNameInput) {
                    guestNameInput.disabled = mode !== 'guest';
                    guestNameInput.required = mode === 'guest';
                }
                if (guestMobileInput) guestMobileInput.disabled = mode !== 'guest';
                const label = document.getElementById('dueLabel');
                if (label) label.textContent = mode === 'supplier' ? 'Applied to Supplier Account:' : 'Amount Still Due:';
                const projected = document.getElementById('projectedBalanceRow');
                if (projected) projected.style.display = mode === 'guest' ? 'none' : 'flex';
            }
            buyerType?.addEventListener('change', () => {
                syncBuyer();
                syncPayment(true);
            });
            syncBuyer();
            if (supplierInput) updateSupplierBalance(supplierBalance);
            syncPayment(false);
            calculate();
        })();
    </script>
@endpush
