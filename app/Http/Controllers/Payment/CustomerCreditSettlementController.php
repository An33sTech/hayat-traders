<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StoreCustomerCreditSettlementRequest;
use App\Models\Customer;
use App\Services\AuditLogger;
use App\Services\CustomerCreditSettlementService;
use App\Services\FinancialOperation;
use Illuminate\Http\Request;

class CustomerCreditSettlementController extends Controller
{
    public function create(Request $request)
    {
        $selectedId = (int) (old('customer_id') ?: $request->integer('customer_id'));
        $selectedCustomer = $selectedId ? Customer::query()->where('current_balance_cached', '<', 0)->find($selectedId) : null;

        return view('payments.customers.settle', compact('selectedCustomer'));
    }

    public function store(
        StoreCustomerCreditSettlementRequest $request,
        CustomerCreditSettlementService $settlementService,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $settlementService, $auditLogger) {
            $payment = $settlementService->create($request->validated(), $request->user()->id);

            $auditLogger->log(
                'payments.customer_credit_settled',
                $payment,
                "Customer credit settlement {$payment->payment_number} paid to {$payment->customer->name}.",
                null,
                [
                    'customer_id' => $payment->customer_id,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'payment_date' => $payment->payment_date?->format('Y-m-d'),
                    'reference_no' => $payment->reference_no,
                ]
            );

            return redirect()
                ->route('customer-receipts.index', ['customer_id' => $payment->customer_id])
                ->with('success', 'Customer credit settled successfully.');
        });
    }
}
