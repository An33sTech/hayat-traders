<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StoreSupplierPaymentRequest;
use App\Http\Requests\Payment\VoidPaymentRequest;
use App\Models\GeneralPurchase;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\FinancialOperation;
use App\Services\PaymentVoidService;
use App\Services\SupplierPaymentService;
use Illuminate\Http\Request;

class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $selectedSupplier = $request->filled('supplier_id') ? Supplier::query()->find($request->integer('supplier_id')) : null;
        $payments = Payment::query()
            ->whereIn('payment_type', ['supplier_payment', 'supplier_receivable_settlement', 'supplier_general_payment'])
            ->with(['supplier', 'purchase', 'generalPurchase', 'creator', 'voider'])
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->integer('supplier_id')))
            ->when(in_array($request->input('type'), ['supplier_payment', 'supplier_receivable_settlement', 'supplier_general_payment'], true), fn ($q) => $q->where('payment_type', $request->input('type')))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->input('method')))
            ->when(in_array($request->input('status'), ['posted', 'voided'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($q) => $q->where('payment_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('payment_date', '<=', $request->input('to')))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('payments.suppliers.index', compact('payments', 'selectedSupplier'));
    }

    public function create(Request $request)
    {
        $selectedSupplierId = (int) (old('supplier_id') ?: $request->integer('supplier_id'));
        $selectedGeneralPurchaseId = (int) (old('general_purchase_id') ?: $request->integer('general_purchase_id'));

        $selectedSupplier = $selectedSupplierId ? Supplier::query()->find($selectedSupplierId) : null;
        $selectedGeneralPurchase = $selectedGeneralPurchaseId ? GeneralPurchase::query()
            ->where('id', $selectedGeneralPurchaseId)
            ->where('status', 'active')
            ->where('balance_due', '>', 0)
            ->first() : null;

        $selectedPurchaseId = (int) (old('purchase_id') ?: $request->integer('purchase_id'));
        $selectedPurchase = $selectedPurchaseId ? Purchase::query()->where('source', 'supplier')->where('status', 'active')->find($selectedPurchaseId) : null;
        $selectedSupplier ??= $selectedPurchase?->supplier;

        return view('payments.suppliers.create', compact('selectedSupplier', 'selectedGeneralPurchase', 'selectedPurchase'));
    }

    public function store(StoreSupplierPaymentRequest $request, SupplierPaymentService $paymentService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $paymentService, $auditLogger) {
            $payment = $paymentService->create($request->validated(), $request->user()->id);

            $auditLogger->log(
                'payments.supplier_created',
                $payment,
                "Supplier payment {$payment->payment_number} recorded for {$payment->supplier->name}.",
                null,
                [
                    'supplier_id' => $payment->supplier_id,
                    'general_purchase_id' => $payment->general_purchase_id,
                    'purchase_id' => $payment->purchase_id,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'payment_date' => $payment->payment_date?->format('Y-m-d'),
                ]
            );

            return redirect()->route('supplier-payments.index')->with('success', 'Supplier payment recorded successfully.');
        });
    }

    public function void(VoidPaymentRequest $request, Payment $payment, PaymentVoidService $voidService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $payment, $voidService, $auditLogger) {
            $voided = $voidService->voidSupplierPayment(
                $payment,
                $request->validated('void_reason'),
                (int) $request->user()->id,
            );

            $auditLogger->log(
                'payments.supplier_payment_voided',
                $voided,
                "Supplier payment {$voided->payment_number} voided and reversed in the supplier ledger.",
                ['status' => 'posted'],
                [
                    'status' => 'voided',
                    'void_reason' => $voided->void_reason,
                    'voided_by' => $voided->voided_by,
                    'voided_at' => $voided->voided_at?->toDateTimeString(),
                    'supplier_id' => $voided->supplier_id,
                    'general_purchase_id' => $voided->general_purchase_id,
                    'purchase_id' => $voided->purchase_id,
                    'amount' => (float) $voided->amount,
                ],
            );

            return redirect()->route('supplier-payments.index', ['supplier_id' => $voided->supplier_id])
                ->with('success', 'Supplier payment voided. An equal reversal was posted to the supplier ledger.');
        });
    }
}
