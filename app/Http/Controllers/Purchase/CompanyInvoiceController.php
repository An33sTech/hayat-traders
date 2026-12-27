<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Services\AuditLogger;
use App\Services\BusinessSettings;
use App\Services\CompanyInvoiceService;
use App\Services\FinancialOperation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $company = $request->filled('company_id') ? Company::query()->find($request->integer('company_id')) : null;
        $invoices = CompanyInvoice::query()->with(['company', 'purchase'])
            ->withPaymentTotals()
            ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->integer('company_id')))
            ->latest('invoice_date')->latest('id')->paginate(25)->withQueryString();

        return view('purchases.company-invoices.index', compact('invoices', 'company'));
    }

    public function create(Request $request)
    {
        $receiptId = (int) old('purchase_id', $request->integer('purchase_id'));
        $receipt = $receiptId ? Purchase::query()->with('company')->findOrFail($receiptId) : null;
        $companyId = (int) old('company_id', $request->integer('company_id') ?: $receipt?->company_id);
        $company = $companyId ? Company::query()->find($companyId) : null;
        if ($receipt) {
            $receipt->loadSum('items as received_units', 'quantity')->loadSum('items as returned_units', 'returned_quantity');
        }

        return view('purchases.company-invoices.create', compact('receipt', 'company'));
    }

    public function store(Request $request, CompanyInvoiceService $service, AuditLogger $audit)
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'purchase_id' => ['required', 'integer', 'exists:purchases,id'],
            'company_reference' => ['required', 'string', 'max:100'],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'total_amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'gross_amount' => ['nullable', 'required_with:adjustment_percent', 'integer', 'min:1', 'max:9999999999999'],
            'adjustment_percent' => ['nullable', 'required_with:gross_amount', 'numeric', 'decimal:0,4', 'between:-100,100'],
            'amount_breakdown' => ['nullable', 'string', 'max:2000'],
        ]);

        return FinancialOperation::run($request, function () use ($request, $service, $audit, $data) {
            $invoice = $service->post($data, $request->user()->id);
            $audit->log('company_invoices.posted', $invoice, "Company invoice {$invoice->invoice_number} posted.", null, $data);

            return redirect()->route('company-invoices.show', $invoice)->with('success', 'Company invoice posted.');
        });
    }

    public function show(CompanyInvoice $companyInvoice)
    {
        $invoice = $companyInvoice->load(['company', 'purchase', 'payments', 'stockReturns.items']);

        return view('purchases.company-invoices.show', compact('invoice'));
    }

    public function print(CompanyInvoice $companyInvoice, BusinessSettings $settings)
    {
        $invoice = $companyInvoice->load(['company', 'purchase']);

        return view('purchases.company-invoices.print', ['invoice' => $invoice, 'businessSettings' => $settings->all()]);
    }

    public function credit(Request $request, CompanyInvoice $companyInvoice, PurchaseReturn $purchaseReturn, CompanyInvoiceService $service, AuditLogger $audit)
    {
        $data = $request->validate([
            'credit_date' => ['required', 'date', 'before_or_equal:today'],
            'credit_reference' => ['required', 'string', 'max:100'],
            'credit_amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
        ]);

        return FinancialOperation::run($request, function () use ($request, $companyInvoice, $purchaseReturn, $service, $audit, $data) {
            $return = $service->postReturnCredit($companyInvoice, $purchaseReturn, $data, $request->user()->id);
            $audit->log('company_invoices.return_credited', $return, "Return {$return->return_number} credited against {$companyInvoice->invoice_number}.", null, $data);

            return redirect()->route('company-invoices.show', $companyInvoice)->with('success', 'Company return credit recorded.');
        });
    }

    public function void(Request $request, CompanyInvoice $companyInvoice, CompanyInvoiceService $service, AuditLogger $audit)
    {
        $reason = $request->validate(['void_reason' => ['required', 'string', 'min:5', 'max:500']])['void_reason'];

        return FinancialOperation::run($request, function () use ($request, $companyInvoice, $service, $audit, $reason) {
            $invoice = $service->void($companyInvoice, $reason, $request->user()->id);
            $audit->log('company_invoices.voided', $invoice, "Company invoice {$invoice->invoice_number} reversed.", ['status' => 'posted'], ['status' => 'voided', 'reason' => $reason]);

            return redirect()->route('company-invoices.show', $invoice)->with('success', 'Invoice reversed. The stock receipt is available for billing again.');
        });
    }
}
