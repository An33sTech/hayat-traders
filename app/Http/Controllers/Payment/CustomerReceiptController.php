<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StoreCustomerReceiptRequest;
use App\Http\Requests\Payment\VoidPaymentRequest;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\AuditLogger;
use App\Services\CustomerReceiptService;
use App\Services\FinancialOperation;
use App\Services\PaymentVoidService;
use Illuminate\Http\Request;

class CustomerReceiptController extends Controller
{
    public function index(Request $request)
    {
        $selectedCustomer = $request->filled('customer_id') ? Customer::query()->find($request->integer('customer_id')) : null;
        $payments = Payment::query()
            ->whereIn('payment_type', ['customer_receipt', 'customer_credit_settlement'])
            ->with(['customer', 'sale', 'claim:id,claim_number,customer_name', 'creator', 'voider'])
            ->when($request->filled('customer_id'), fn ($q) => $q->where('customer_id', $request->integer('customer_id')))
            ->when(in_array($request->input('type'), ['customer_receipt', 'customer_credit_settlement'], true), fn ($q) => $q->where('payment_type', $request->input('type')))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->input('method')))
            ->when(in_array($request->input('status'), ['posted', 'voided'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($q) => $q->where('payment_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('payment_date', '<=', $request->input('to')))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('payments.customers.index', compact('payments', 'selectedCustomer'));
    }

    public function create(Request $request)
    {
        $selectedCustomerId = (int) (old('customer_id') ?: $request->integer('customer_id'));
        $selectedSaleId = (int) (old('sale_id') ?: $request->integer('sale_id'));

        $selectedCustomer = $selectedCustomerId ? Customer::query()->find($selectedCustomerId) : null;
        $selectedSale = $selectedSaleId ? Sale::query()
            ->where('id', $selectedSaleId)
            ->where('status', 'active')
            ->where('balance_due', '>', 0)
            ->first() : null;

        return view('payments.customers.create', compact('selectedCustomer', 'selectedSale'));
    }

    public function store(StoreCustomerReceiptRequest $request, CustomerReceiptService $receiptService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $receiptService, $auditLogger) {
            $payment = $receiptService->create($request->validated(), $request->user()->id);

            $auditLogger->log(
                'payments.customer_received',
                $payment,
                "Customer receipt {$payment->payment_number} recorded for {$payment->customer->name}.",
                null,
                [
                    'customer_id' => $payment->customer_id,
                    'sale_id' => $payment->sale_id,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'payment_date' => $payment->payment_date?->format('Y-m-d'),
                ]
            );

            return redirect()->route('customer-receipts.index')->with('success', 'Customer receipt recorded successfully.');
        });
    }

    public function void(VoidPaymentRequest $request, Payment $payment, PaymentVoidService $voidService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $payment, $voidService, $auditLogger) {
            $voided = $voidService->voidCustomerReceipt(
                $payment,
                $request->validated('void_reason'),
                (int) $request->user()->id,
            );

            $auditLogger->log(
                'payments.customer_receipt_voided',
                $voided,
                "Customer receipt {$voided->payment_number} voided and reversed in the customer ledger.",
                ['status' => 'posted'],
                [
                    'status' => 'voided',
                    'void_reason' => $voided->void_reason,
                    'voided_by' => $voided->voided_by,
                    'voided_at' => $voided->voided_at?->toDateTimeString(),
                    'customer_id' => $voided->customer_id,
                    'sale_id' => $voided->sale_id,
                    'amount' => (float) $voided->amount,
                ],
            );

            return redirect()->route('customer-receipts.index', ['customer_id' => $voided->customer_id])
                ->with('success', 'Customer receipt voided. An equal reversal was posted to the customer ledger.');
        });
    }
}
