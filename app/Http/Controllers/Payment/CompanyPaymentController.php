<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StoreCompanyPaymentRequest;
use App\Http\Requests\Payment\VoidPaymentRequest;
use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\Payment;
use App\Models\Purchase;
use App\Services\AuditLogger;
use App\Services\CompanyPaymentService;
use App\Services\FinancialOperation;
use App\Services\PaymentVoidService;
use Illuminate\Http\Request;

class CompanyPaymentController extends Controller
{
    public function index(Request $request)
    {
        $selectedCompany = $request->filled('company_id') ? Company::query()->find($request->integer('company_id')) : null;
        $payments = Payment::query()
            ->where('payment_type', 'company_payment')
            ->with(['company', 'purchase.company', 'companyInvoice', 'creator', 'voider'])
            ->when($request->filled('company_id'), function ($q) use ($request) {
                $companyId = $request->integer('company_id');
                $q->where(function ($sub) use ($companyId) {
                    $sub->where('company_id', $companyId)
                        ->orWhereHas('purchase', fn ($pq) => $pq->where('company_id', $companyId));
                });
            })
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->input('method')))
            ->when(in_array($request->input('status'), ['posted', 'voided'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($q) => $q->where('payment_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('payment_date', '<=', $request->input('to')))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('payments.companies.index', compact('payments', 'selectedCompany'));
    }

    public function create(Request $request)
    {
        $selectedCompanyId = (int) (old('company_id') ?: $request->integer('company_id'));
        $selectedPurchaseId = (int) (old('purchase_id') ?: $request->integer('purchase_id'));

        $selectedCompany = $selectedCompanyId ? Company::query()->find($selectedCompanyId) : null;
        $selectedPurchase = $selectedPurchaseId ? Purchase::query()
            ->where('id', $selectedPurchaseId)
            ->where('status', 'active')
            ->where('balance_due', '>', 0)
            ->first() : null;

        $selectedInvoiceId = (int) (old('company_invoice_id') ?: $request->integer('company_invoice_id'));
        $selectedInvoice = $selectedInvoiceId ? CompanyInvoice::query()->where('status', 'posted')->find($selectedInvoiceId) : null;
        $selectedCompany ??= $selectedInvoice?->company;

        if (! $selectedCompany && $selectedPurchase?->company_id) {
            $selectedCompany = Company::query()->find($selectedPurchase->company_id);
        }

        return view('payments.companies.create', compact('selectedCompany', 'selectedPurchase', 'selectedInvoice'));
    }

    public function store(StoreCompanyPaymentRequest $request, CompanyPaymentService $paymentService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $paymentService, $auditLogger) {
            $payment = $paymentService->create($request->validated(), $request->user()->id);

            $auditLogger->log(
                'payments.company_created',
                $payment,
                "Company payment {$payment->payment_number} recorded for {$payment->company->name}.",
                null,
                [
                    'company_id' => $payment->company_id,
                    'purchase_id' => $payment->purchase_id,
                    'company_invoice_id' => $payment->company_invoice_id,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'payment_date' => $payment->payment_date?->format('Y-m-d'),
                ]
            );

            return redirect()->route('company-payments.index')->with('success', 'Company payment recorded successfully.');
        });
    }

    public function void(VoidPaymentRequest $request, Payment $payment, PaymentVoidService $voidService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $payment, $voidService, $auditLogger) {
            $voided = $voidService->voidCompanyPayment(
                $payment,
                $request->validated('void_reason'),
                (int) $request->user()->id,
            );

            $companyId = $voided->company_id ?? $voided->purchase?->company_id;

            $auditLogger->log(
                'payments.company_payment_voided',
                $voided,
                "Company payment {$voided->payment_number} voided and reversed in the company ledger.",
                ['status' => 'posted'],
                [
                    'status' => 'voided',
                    'void_reason' => $voided->void_reason,
                    'voided_by' => $voided->voided_by,
                    'voided_at' => $voided->voided_at?->toDateTimeString(),
                    'company_id' => $companyId,
                    'purchase_id' => $voided->purchase_id,
                    'company_invoice_id' => $voided->company_invoice_id,
                    'amount' => (float) $voided->amount,
                ],
            );

            return redirect()->route('company-payments.index', ['company_id' => $companyId])
                ->with('success', 'Company payment voided. An equal reversal was posted to the company ledger.');
        });
    }
}
