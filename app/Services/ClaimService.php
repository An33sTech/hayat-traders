<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\ClaimDispatch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClaimService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly CompanyLedgerService $companyLedgerService,
        private readonly CustomerLedgerService $customerLedgerService,
        private readonly ScrapService $scrapService,
    ) {}

    /**
     * Create a new claim intake.
     */
    public function createClaim(array $data, int $userId): Claim
    {
        return DB::transaction(function () use ($data, $userId) {
            $linked = ! empty($data['sale_item_id']);
            if ($linked) {
                $data = $this->invoiceHandoverData($data);
            } elseif (! empty($data['guest_mode'])) {
                $data['customer_id'] = null;
            }
            $product = $linked ? Product::withTrashed()->findOrFail($data['product_id']) : Product::findOrFail($data['product_id']);
            $company = Company::findOrFail($data['company_id'] ?? $product->company_id);

            if (! $linked && (int) $product->company_id !== (int) $company->id) {
                throw ValidationException::withMessages([
                    'product_id' => 'The selected battery model does not belong to the selected company.',
                ]);
            }

            $customer = null;
            if (! empty($data['customer_id'])) {
                $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
            }

            $claimDate = $data['claim_date'] ?? now()->toDateString();
            $issueReplacementNow = ! empty($data['issue_replacement_now']);
            $replacementProductId = $data['replacement_product_id'] ?? null;
            $replacementProduct = null;

            if ($issueReplacementNow) {
                if (! $replacementProductId) {
                    throw ValidationException::withMessages([
                        'replacement_product_id' => 'Please select a replacement battery model.',
                    ]);
                }
                $replacementProduct = Product::query()->lockForUpdate()->findOrFail($replacementProductId);
                if (! $replacementProduct->is_active) {
                    throw ValidationException::withMessages(['replacement_product_id' => 'Select an active replacement model.']);
                }
                if ($replacementProduct->current_stock < 1) {
                    throw ValidationException::withMessages([
                        'replacement_product_id' => "Insufficient stock for {$replacementProduct->model} (Current stock: {$replacementProduct->current_stock}).",
                    ]);
                }
            }

            $chargesType = $data['charges_type'] ?? 'none';
            $chargesAmount = round((float) ($data['charges_amount'] ?? 0), 2);
            $paymentMethod = $data['payment_method'] ?? null;

            if ($chargesType !== 'none' && $chargesAmount <= 0) {
                throw ValidationException::withMessages(['charges_amount' => 'Enter a positive amount for a charge or refund.']);
            }
            if ($chargesType !== 'none' && $chargesAmount > 0) {
                if (empty($paymentMethod)) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Payment method is required when charges are entered.',
                    ]);
                }

                if ($paymentMethod === 'customer_ledger' && ! $customer) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Customer ledger payment can only be selected for registered account customers.',
                    ]);
                }
            } else {
                $chargesType = 'none';
                $chargesAmount = 0.00;
                $paymentMethod = null;
            }

            $initialStatus = $issueReplacementNow ? 'replacement_issued' : 'received';

            $claim = Claim::create([
                'sale_item_id' => $data['sale_item_id'] ?? null,
                'invoice_unit_code' => $linked ? ($data['invoice_unit_code'] ?? null) : null,
                'identification_note' => $data['identification_note'] ?? null,
                'replacement_serial' => $issueReplacementNow ? ($data['replacement_serial'] ?? null) : null,
                'claim_number' => 'TEMP-'.uniqid(),
                'claim_date' => $claimDate,
                'original_purchase_date' => $linked ? null : ($data['original_purchase_date'] ?? null),
                'customer_id' => $customer?->id,
                'customer_name' => $customer ? ($customer->business_name ?: $customer->name) : ($data['customer_name'] ?? null),
                'customer_phone' => $customer ? $customer->mobile : ($data['customer_phone'] ?? null),
                'company_id' => $company->id,
                'product_id' => $product->id,
                'serial_number' => $data['serial_number'] ?? null,
                'warranty_card_no' => $data['warranty_card_no'] ?? null,
                'defect_description' => $data['defect_description'] ?? null,
                'status' => $initialStatus,
                'replacement_issued' => $issueReplacementNow,
                'replacement_product_id' => $replacementProduct?->id,
                'replacement_issued_at' => $issueReplacementNow ? ($linked ? $claimDate : now()) : null,
                'charges_type' => $chargesType,
                'charges_amount' => $chargesAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $chargesAmount > 0 ? ($paymentMethod === 'customer_ledger' ? 'ledger_posted' : 'paid') : 'none',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $claimNumber = 'HT-CLM-'.str_pad((string) $claim->id, 6, '0', STR_PAD_LEFT);
            $claim->update(['claim_number' => $claimNumber]);

            // Deduct replacement battery stock if issued
            if ($issueReplacementNow && $replacementProduct) {
                $stockMovement = $this->stockService->move(
                    product: $replacementProduct,
                    direction: 'out',
                    quantity: 1,
                    movementType: 'claim_replacement_out',
                    movementDate: $claimDate,
                    reference: $claim,
                    unitCost: (float) $replacementProduct->purchase_price,
                    note: "Claim replacement for {$claimNumber}",
                    userId: $userId
                );

                $claim->update(['replacement_stock_movement_id' => $stockMovement->id]);
            }

            // Post customer charges or refunds if applicable
            if ($chargesAmount > 0) {
                if ($chargesType === 'charge_customer') {
                    if ($paymentMethod === 'customer_ledger') {
                        if ($customer) {
                            $ledgerEntry = $this->customerLedgerService->recordClaimCharge(
                                customer: $customer,
                                claim: $claim,
                                amount: $chargesAmount,
                                entryDate: $claimDate,
                                userId: $userId
                            );
                            $claim->update(['customer_ledger_entry_id' => $ledgerEntry->id]);
                        }
                    } elseif (in_array($paymentMethod, ['cash', 'bank'], true)) {
                        $payment = Payment::create([
                            'payment_number' => 'TEMP-'.uniqid(),
                            'payment_type' => 'customer_receipt',
                            'customer_id' => $customer?->id,
                            'claim_id' => $claim->id,
                            'amount' => $chargesAmount,
                            'method' => $paymentMethod,
                            'payment_date' => $claimDate,
                            'notes' => "Claim charges received for {$claimNumber}",
                            'status' => 'posted',
                            'created_by' => $userId,
                        ]);
                        $payment->update(['payment_number' => 'HT-RCP-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

                        if ($customer) {
                            $claimLedgerEntry = $this->customerLedgerService->recordClaimCharge(
                                customer: $customer,
                                claim: $claim,
                                amount: $chargesAmount,
                                entryDate: $claimDate,
                                userId: $userId
                            );
                            $claim->update(['customer_ledger_entry_id' => $claimLedgerEntry->id]);

                            $this->customerLedgerService->recordCustomerReceipt(
                                customer: $customer,
                                payment: $payment,
                                amount: $chargesAmount,
                                entryDate: $claimDate,
                                userId: $userId
                            );
                        }
                    }
                } elseif ($chargesType === 'refund_customer') {
                    if ($paymentMethod === 'customer_ledger') {
                        if ($customer) {
                            $ledgerEntry = $this->customerLedgerService->recordClaimCredit(
                                customer: $customer,
                                claim: $claim,
                                amount: $chargesAmount,
                                entryDate: $claimDate,
                                userId: $userId
                            );
                            $claim->update(['customer_ledger_entry_id' => $ledgerEntry->id]);
                        }
                    } elseif (in_array($paymentMethod, ['cash', 'bank'], true)) {
                        $payment = Payment::create([
                            'payment_number' => 'TEMP-'.uniqid(),
                            'payment_type' => 'customer_credit_settlement',
                            'customer_id' => $customer?->id,
                            'claim_id' => $claim->id,
                            'amount' => $chargesAmount,
                            'method' => $paymentMethod,
                            'payment_date' => $claimDate,
                            'notes' => "Claim refund payout for {$claimNumber}",
                            'status' => 'posted',
                            'created_by' => $userId,
                        ]);
                        $payment->update(['payment_number' => 'HT-PAY-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

                        if ($customer) {
                            $claimLedgerEntry = $this->customerLedgerService->recordClaimCredit(
                                customer: $customer,
                                claim: $claim,
                                amount: $chargesAmount,
                                entryDate: $claimDate,
                                userId: $userId
                            );
                            $claim->update(['customer_ledger_entry_id' => $claimLedgerEntry->id]);

                            $this->customerLedgerService->recordCustomerCreditSettlement(
                                customer: $customer,
                                payment: $payment,
                                amount: $chargesAmount,
                                entryDate: $claimDate,
                                userId: $userId
                            );
                        }
                    }
                }
            }

            return $claim->fresh([
                'company', 'product', 'customer', 'replacementProduct', 'dispatch',
            ]);
        });
    }

    /** Resolve customer and unit identity from the locked invoice at handover. */
    private function invoiceHandoverData(array $data): array
    {
        $invoiceItem = SaleItem::findOrFail($data['sale_item_id']);
        $sale = $invoiceItem->sale;
        if ($sale->customer_id) {
            Customer::query()->lockForUpdate()->findOrFail($sale->customer_id);
        }
        $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
        $invoiceItem = SaleItem::query()->lockForUpdate()->findOrFail($invoiceItem->id);
        $invoiceItem->setRelation('claims', $invoiceItem->claims()->lockForUpdate()->get());
        if ($sale->status !== 'active' || $invoiceItem->available_claim_quantity < 1) {
            throw ValidationException::withMessages(['sale_item_id' => 'No eligible units remain on this invoice line.']);
        }
        if ($sale->invoice_date->gt($data['claim_date'])) {
            throw ValidationException::withMessages(['claim_date' => 'Claim date must be on or after the sale date.']);
        }
        $activeClaims = $invoiceItem->claims->where('status', '!=', 'cancelled');
        $code = $data['invoice_unit_code'] ?? null;
        $codes = $invoiceItem->invoice_codes;
        if ($code !== null) {
            if (! in_array($code, $codes, true) || $activeClaims->containsStrict('invoice_unit_code', $code)) {
                throw ValidationException::withMessages(['invoice_unit_code' => 'Select an available serial from this invoice.']);
            }
            $data['serial_number'] = $code;
        } elseif ($activeClaims->whereNull('invoice_unit_code')->count() >= $invoiceItem->quantity - count($codes)) {
            throw ValidationException::withMessages(['invoice_unit_code' => 'Select the recorded serial of the defective battery.']);
        } elseif (in_array($data['serial_number'] ?? null, $codes, true)) {
            throw ValidationException::withMessages(['serial_number' => 'Select this recorded serial from the invoice.']);
        }
        if (! empty($data['serial_number']) && $activeClaims->contains(fn ($claim) => strcasecmp((string) $claim->serial_number, $data['serial_number']) === 0)) {
            throw ValidationException::withMessages(['serial_number' => 'This battery already has a claim on this invoice.']);
        }
        $data['company_id'] = $invoiceItem->company_id_snapshot;
        $data['product_id'] = $invoiceItem->product_id;
        $data['customer_id'] = $sale->customer_id;
        $data['customer_name'] = $sale->supplier_id ? $sale->customer_display_name : $sale->guest_name;
        $data['customer_phone'] = $sale->supplier?->mobile ?? $sale->guest_mobile;
        $data['issue_replacement_now'] = true;

        return $data;
    }

    /**
     * Issue a replacement battery for an existing claim that was previously received without replacement.
     */
    public function issueReplacement(Claim $claim, int $replacementProductId, string $movementDate, int $userId, ?string $serial = null): Claim
    {
        return DB::transaction(function () use ($claim, $replacementProductId, $movementDate, $userId, $serial) {
            $claim = Claim::query()->lockForUpdate()->findOrFail($claim->id);

            if ($claim->replacement_issued) {
                throw ValidationException::withMessages([
                    'replacement_product_id' => 'Replacement has already been issued for this claim.',
                ]);
            }

            if (in_array($claim->status, ['settled', 'rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'replacement_product_id' => "Cannot issue replacement for a claim with status '{$claim->status}'.",
                ]);
            }

            $replacementProduct = Product::query()->lockForUpdate()->findOrFail($replacementProductId);
            if ($replacementProduct->current_stock < 1) {
                throw ValidationException::withMessages([
                    'replacement_product_id' => "Insufficient stock for {$replacementProduct->model} (Current stock: {$replacementProduct->current_stock}).",
                ]);
            }

            $stockMovement = $this->stockService->move(
                product: $replacementProduct,
                direction: 'out',
                quantity: 1,
                movementType: 'claim_replacement_out',
                movementDate: $movementDate,
                reference: $claim,
                unitCost: (float) $replacementProduct->purchase_price,
                note: "Claim replacement for {$claim->claim_number}",
                userId: $userId
            );

            $updateData = [
                'replacement_issued' => true,
                'replacement_serial' => $serial,
                'replacement_product_id' => $replacementProduct->id,
                'replacement_issued_at' => now(),
                'replacement_stock_movement_id' => $stockMovement->id,
                'updated_by' => $userId,
            ];

            // If it was just 'received', advance status to 'replacement_issued'
            if ($claim->status === 'received') {
                $updateData['status'] = 'replacement_issued';
            }

            $claim->update($updateData);

            return $claim->fresh();
        });
    }

    /**
     * Create a batch Claim Dispatch to hand over pending claims to the company.
     */
    public function createDispatch(array $data, int $userId): ClaimDispatch
    {
        return DB::transaction(function () use ($data, $userId) {
            $company = Company::findOrFail($data['company_id']);
            $claimIds = $data['claim_ids'] ?? [];

            if (empty($claimIds) || ! is_array($claimIds)) {
                throw ValidationException::withMessages([
                    'claim_ids' => 'Please select at least one claim to dispatch.',
                ]);
            }

            $claims = Claim::query()
                ->whereIn('id', $claimIds)
                ->where('company_id', $company->id)
                ->whereIn('status', ['received', 'replacement_issued'])
                ->lockForUpdate()
                ->get();

            if ($claims->count() !== count($claimIds)) {
                throw ValidationException::withMessages([
                    'claim_ids' => 'One or more selected claims are not eligible for dispatch or do not belong to the selected company.',
                ]);
            }

            $dispatchDate = $data['dispatch_date'] ?? now()->toDateString();

            $dispatch = ClaimDispatch::create([
                'dispatch_number' => 'TEMP-'.uniqid(),
                'company_id' => $company->id,
                'dispatch_date' => $dispatchDate,
                'representative_name' => $data['representative_name'] ?? null,
                'representative_phone' => $data['representative_phone'] ?? null,
                'status' => 'submitted',
                'total_batteries' => $claims->count(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $dispatchNumber = 'HT-DSP-'.str_pad((string) $dispatch->id, 6, '0', STR_PAD_LEFT);
            $dispatch->update(['dispatch_number' => $dispatchNumber]);

            foreach ($claims as $claim) {
                $claim->update([
                    'status' => 'submitted',
                    'claim_dispatch_id' => $dispatch->id,
                    'submitted_at' => now(),
                    'updated_by' => $userId,
                ]);
            }

            return $dispatch->fresh(['company', 'claims.product']);
        });
    }

    /**
     * Settle an individual claim (Accept via Company Credit, Fresh Battery, or Reject).
     */
    public function settleClaim(Claim $claim, array $data, int $userId): Claim
    {
        return DB::transaction(function () use ($claim, $data, $userId) {
            $claim = Claim::query()->lockForUpdate()->findOrFail($claim->id);

            if (in_array($claim->status, ['settled', 'rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'settlement_type' => "This claim is already {$claim->status} and cannot be processed again.",
                ]);
            }

            $settlementType = $data['settlement_type'] ?? null;
            $settlementDate = $data['settlement_date'] ?? now()->toDateString();

            if (! in_array($settlementType, ['company_credit', 'fresh_battery', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'settlement_type' => 'Please select a valid settlement decision (Company Credit, Fresh Battery, or Rejected).',
                ]);
            }

            if ($settlementType === 'company_credit') {
                $acceptedAmount = round((float) ($data['company_accepted_amount'] ?? 0), 2);
                if ($acceptedAmount <= 0) {
                    throw ValidationException::withMessages([
                        'company_accepted_amount' => 'Please enter the accepted claim credit amount.',
                    ]);
                }

                $companyEntry = $this->companyLedgerService->recordClaimCredit(
                    company: $claim->company,
                    claim: $claim,
                    amount: $acceptedAmount,
                    date: $settlementDate,
                    userId: $userId
                );

                $claim->update([
                    'status' => 'settled',
                    'settlement_type' => 'company_credit',
                    'settlement_date' => $settlementDate,
                    'company_accepted_amount' => $acceptedAmount,
                    'company_credit_reference' => $data['company_credit_reference'] ?? null,
                    'company_ledger_entry_id' => $companyEntry->id,
                    'notes' => ! empty($data['notes']) ? ($claim->notes."\n".$data['notes']) : $claim->notes,
                    'updated_by' => $userId,
                ]);
            } elseif ($settlementType === 'fresh_battery') {
                $freshProductId = $data['settlement_fresh_product_id'] ?? null;
                if (! $freshProductId) {
                    throw ValidationException::withMessages([
                        'settlement_fresh_product_id' => 'Please select the fresh battery model received from the company.',
                    ]);
                }

                $freshProduct = Product::query()->lockForUpdate()->findOrFail($freshProductId);

                if ((int) $freshProduct->company_id !== (int) $claim->company_id) {
                    throw ValidationException::withMessages([
                        'settlement_fresh_product_id' => 'The fresh replacement battery must belong to the same company as the claim.',
                    ]);
                }

                $stockMovement = $this->stockService->move(
                    product: $freshProduct,
                    direction: 'in',
                    quantity: 1,
                    movementType: 'claim_fresh_settlement_in',
                    movementDate: $settlementDate,
                    reference: $claim,
                    unitCost: (float) $freshProduct->purchase_price,
                    note: "Fresh battery settlement received for claim {$claim->claim_number}",
                    userId: $userId
                );

                $claim->update([
                    'status' => 'settled',
                    'settlement_type' => 'fresh_battery',
                    'settlement_date' => $settlementDate,
                    'settlement_fresh_product_id' => $freshProduct->id,
                    'fresh_serial' => $data['fresh_serial'] ?? null,
                    'settlement_stock_movement_id' => $stockMovement->id,
                    'notes' => ! empty($data['notes']) ? ($claim->notes."\n".$data['notes']) : $claim->notes,
                    'updated_by' => $userId,
                ]);
            } elseif ($settlementType === 'rejected') {
                $rejectionReason = trim((string) ($data['rejection_reason'] ?? ''));
                if (empty($rejectionReason)) {
                    throw ValidationException::withMessages([
                        'rejection_reason' => 'Please state the company rejection reason.',
                    ]);
                }

                if (array_key_exists('rejected_disposition', $data)) {
                    $disposition = $data['rejected_disposition'];
                    if (! in_array($disposition, ['scrap', 'returned_to_customer', 'disposed', 'company_retained', 'awaiting_return'], true)) {
                        throw ValidationException::withMessages([
                            'rejected_disposition' => 'Please select a valid disposition (scrap, returned_to_customer, or disposed).',
                        ]);
                    }
                } else {
                    $disposition = 'returned_to_customer';
                }

                $scrapWeight = null;
                if ($disposition === 'scrap') {
                    if (! isset($data['scrap_weight_kg']) || ! is_numeric($data['scrap_weight_kg']) || (float) $data['scrap_weight_kg'] <= 0) {
                        throw ValidationException::withMessages([
                            'scrap_weight_kg' => 'A positive scrap weight in kg is required when moving defective battery to scrap.',
                        ]);
                    }

                    $scrapWeight = round((float) $data['scrap_weight_kg'], 3);

                    $this->scrapService->create([
                        'transaction_type' => 'adjustment_in',
                        'weight_kg' => $scrapWeight,
                        'rate_per_kg' => 0,
                        'payment_method' => 'none',
                        'transaction_date' => $settlementDate,
                        'notes' => "Rejected claim defective battery scrap for {$claim->claim_number}",
                    ], $userId);
                }

                $claim->update([
                    'status' => 'rejected',
                    'settlement_type' => 'rejected',
                    'settlement_date' => $settlementDate,
                    'rejection_reason' => $rejectionReason,
                    'rejected_disposition' => $disposition,
                    'scrap_weight_kg' => $scrapWeight,
                    'notes' => ! empty($data['notes']) ? ($claim->notes."\n".$data['notes']) : $claim->notes,
                    'updated_by' => $userId,
                ]);
            }

            // If part of a dispatch, update dispatch status
            if ($claim->claim_dispatch_id) {
                $this->refreshDispatchStatus($claim->claim_dispatch_id);
            }

            return $claim->fresh();
        });
    }

    public function receiveRejected(Claim $claim, array $data, int $userId): void
    {
        DB::transaction(function () use ($claim, $data, $userId) {
            $claim = Claim::query()->lockForUpdate()->findOrFail($claim->id);
            if ($claim->status !== 'rejected' || $claim->rejected_disposition !== 'awaiting_return') {
                throw ValidationException::withMessages(['disposition' => 'This claim is not awaiting physical return.']);
            }
            $weight = null;
            if ($data['disposition'] === 'scrap') {
                $weight = $data['scrap_weight_kg'];
                $this->scrapService->create([
                    'transaction_type' => 'adjustment_in', 'weight_kg' => $weight,
                    'transaction_date' => $data['return_date'],
                    'notes' => "Rejected battery received for {$claim->claim_number}",
                ], $userId);
            }
            $claim->update(['rejected_disposition' => $data['disposition'], 'defective_return_date' => $data['return_date'],
                'scrap_weight_kg' => $weight, 'updated_by' => $userId]);
        });
    }

    /** Post selected company decisions together, leaving other claims pending. */
    public function batchSettle(ClaimDispatch $dispatch, array $settlements, int $userId): void
    {
        DB::transaction(function () use ($dispatch, $settlements, $userId) {
            foreach ($settlements as $claimId => $settlementData) {
                if (empty($settlementData['settlement_type'])) {
                    continue; // Skip claims not given a decision yet
                }

                $claim = Claim::where('id', $claimId)
                    ->where('claim_dispatch_id', $dispatch->id)
                    ->lockForUpdate()
                    ->first();
                if ($claim && ! in_array($claim->status, ['settled', 'rejected', 'cancelled'], true)) {
                    $this->settleClaim($claim, $settlementData, $userId);
                }
            }

            $this->refreshDispatchStatus($dispatch->id);
        });
    }

    /**
     * Cancel an active or pending claim.
     */
    public function cancelClaim(Claim $claim, string $reason, int $userId, bool $handoverReversed = false): Claim
    {
        return DB::transaction(function () use ($claim, $reason, $userId, $handoverReversed) {
            $customer = $claim->customer_id
                ? Customer::query()->lockForUpdate()->find($claim->customer_id)
                : null;

            $claim = Claim::query()->lockForUpdate()->findOrFail($claim->id);

            if ($claim->status === 'cancelled') {
                throw ValidationException::withMessages(['cancel' => 'This claim is already cancelled.']);
            }

            if ($claim->status === 'settled') {
                throw ValidationException::withMessages(['cancel' => 'Settled claims cannot be cancelled.']);
            }

            if ($claim->status === 'rejected') {
                throw ValidationException::withMessages(['cancel' => 'Rejected claims cannot be cancelled.']);
            }

            if ($claim->replacement_issued && ! $handoverReversed) {
                throw ValidationException::withMessages(['handover_reversed' => 'Confirm physical receipt of the sellable replacement and reversal of any counter payment before cancelling.']);
            }

            // Reverse replacement stock deduction if issued
            if ($claim->replacement_issued && $claim->replacement_product_id) {
                $replacementProduct = Product::query()->lockForUpdate()->findOrFail($claim->replacement_product_id);
                $this->stockService->move(
                    product: $replacementProduct,
                    direction: 'in',
                    quantity: 1,
                    movementType: 'claim_replacement_void',
                    movementDate: now()->toDateString(),
                    reference: $claim,
                    unitCost: (float) $replacementProduct->purchase_price,
                    note: "Claim cancellation reversal for {$claim->claim_number}",
                    userId: $userId
                );
            }

            // Reverse customer ledger entry directly linked to this claim (customer_ledger or cash/bank claim charge/credit)
            if ($customer) {
                $claimEntries = CustomerLedgerEntry::query()
                    ->where('customer_id', $customer->id)
                    ->where('reference_type', Claim::class)
                    ->where('reference_id', $claim->id)
                    ->whereIn('entry_type', ['claim_charge', 'claim_credit'])
                    ->get();

                foreach ($claimEntries as $entry) {
                    if ($entry->entry_type === 'claim_charge') {
                        $reversalExists = CustomerLedgerEntry::query()
                            ->where('customer_id', $customer->id)
                            ->where('entry_type', 'claim_charge_void')
                            ->where('reference_type', Claim::class)
                            ->where('reference_id', $claim->id)
                            ->exists();

                        if (! $reversalExists) {
                            $this->customerLedgerService->recordClaimChargeVoid(
                                $customer,
                                $claim,
                                (float) $entry->debit,
                                now()->toDateTimeString(),
                                $userId,
                                "Cancellation reversal of claim charges for {$claim->claim_number}"
                            );
                        }
                    } elseif ($entry->entry_type === 'claim_credit') {
                        $reversalExists = CustomerLedgerEntry::query()
                            ->where('customer_id', $customer->id)
                            ->where('entry_type', 'claim_credit_void')
                            ->where('reference_type', Claim::class)
                            ->where('reference_id', $claim->id)
                            ->exists();

                        if (! $reversalExists) {
                            $this->customerLedgerService->recordClaimCreditVoid(
                                $customer,
                                $claim,
                                (float) $entry->credit,
                                now()->toDateTimeString(),
                                $userId,
                                "Cancellation reversal of claim credit for {$claim->claim_number}"
                            );
                        }
                    }
                }
            }

            // Mark payments void if any and reverse corresponding customer ledger entries
            foreach ($claim->payments()->lockForUpdate()->get() as $payment) {
                if ($payment->status === 'posted') {
                    $payment->update([
                        'status' => 'voided',
                        'voided_at' => now(),
                        'voided_by' => $userId,
                        'void_reason' => "Claim {$claim->claim_number} cancelled",
                    ]);

                    if ($payment->customer_id) {
                        $paymentCustomer = ($customer && (int) $customer->id === (int) $payment->customer_id)
                            ? $customer
                            : Customer::query()->lockForUpdate()->find($payment->customer_id);

                        if ($paymentCustomer) {
                            if ($payment->payment_type === 'customer_receipt') {
                                $reversalExists = CustomerLedgerEntry::query()
                                    ->where('customer_id', $paymentCustomer->id)
                                    ->where('entry_type', 'customer_receipt_void')
                                    ->where('reference_type', Payment::class)
                                    ->where('reference_id', $payment->id)
                                    ->exists();

                                if (! $reversalExists) {
                                    $this->customerLedgerService->recordCustomerReceiptVoid(
                                        $paymentCustomer,
                                        $payment,
                                        (float) $payment->amount,
                                        now()->toDateTimeString(),
                                        $userId,
                                        "Void reversal of customer receipt {$payment->payment_number} for cancelled claim {$claim->claim_number}"
                                    );
                                }
                            } elseif ($payment->payment_type === 'customer_credit_settlement') {
                                $reversalExists = CustomerLedgerEntry::query()
                                    ->where('customer_id', $paymentCustomer->id)
                                    ->where('entry_type', 'customer_credit_settlement_void')
                                    ->where('reference_type', Payment::class)
                                    ->where('reference_id', $payment->id)
                                    ->exists();

                                if (! $reversalExists) {
                                    $this->customerLedgerService->recordCustomerCreditSettlementVoid(
                                        $paymentCustomer,
                                        $payment,
                                        (float) $payment->amount,
                                        now()->toDateTimeString(),
                                        $userId,
                                        "Void reversal of customer credit settlement {$payment->payment_number} for cancelled claim {$claim->claim_number}"
                                    );
                                }
                            }
                        }
                    }
                }
            }

            $claim->update([
                'status' => 'cancelled',
                'payment_status' => (float) $claim->charges_amount > 0 ? 'voided' : $claim->payment_status,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancel_reason' => $reason,
                'updated_by' => $userId,
            ]);

            if ($claim->claim_dispatch_id) {
                $this->refreshDispatchStatus($claim->claim_dispatch_id);
            }

            return $claim->fresh();
        });
    }

    /**
     * Recalculate and update the status of a ClaimDispatch based on its claims.
     */
    public function refreshDispatchStatus(int $dispatchId): void
    {
        $dispatch = ClaimDispatch::with('claims')->find($dispatchId);
        if (! $dispatch) {
            return;
        }

        $claims = $dispatch->claims;
        $total = $claims->count();
        $settledOrRejected = $claims->whereIn('status', ['settled', 'rejected', 'cancelled'])->count();

        if ($total > 0 && $settledOrRejected === $total) {
            $dispatch->update(['status' => 'completed']);
        } elseif ($settledOrRejected > 0) {
            $dispatch->update(['status' => 'partially_settled']);
        } else {
            $dispatch->update(['status' => 'submitted']);
        }
    }

    /**
     * Get live Claim Stock breakdown grouped by Company and Product.
     */
    public function getClaimStockSummary(?int $companyId = null): array
    {
        $query = Claim::query()
            ->with(['company', 'product'])
            ->where(fn ($q) => $q->whereIn('status', ['received', 'replacement_issued'])->orWhere(fn ($q) => $q->withCompany()))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId));

        $claims = $query->get();

        $byProduct = $claims->groupBy(fn ($c) => $c->company_id.'_'.$c->product_id)->map(function ($group) {
            $first = $group->first();
            $inStore = $group->whereIn('status', ['received', 'replacement_issued'])->count();
            $withCompany = $group->count() - $inStore;

            return [
                'company_id' => $first->company_id,
                'company_name' => $first->company->name,
                'product_id' => $first->product_id,
                'model' => $first->product->model,
                'capacity' => $first->product->capacity_display,
                'in_store' => $inStore,
                'with_company' => $withCompany,
                'total' => $inStore + $withCompany,
            ];
        })->values();

        $byCompany = $claims->groupBy('company_id')->map(function ($group) {
            $first = $group->first();
            $inStore = $group->whereIn('status', ['received', 'replacement_issued'])->count();
            $withCompany = $group->count() - $inStore;

            return [
                'company_id' => $first->company_id,
                'company_name' => $first->company->name,
                'in_store' => $inStore,
                'with_company' => $withCompany,
                'total' => $inStore + $withCompany,
            ];
        })->values();

        return [
            'by_product' => $byProduct,
            'by_company' => $byCompany,
            'total_in_store' => $claims->whereIn('status', ['received', 'replacement_issued'])->count(),
            'total_with_company' => $claims->count() - $claims->whereIn('status', ['received', 'replacement_issued'])->count(),
            'grand_total' => $claims->count(),
        ];
    }
}
