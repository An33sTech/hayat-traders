<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StoreSupplierReceivableSettlementRequest;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\FinancialOperation;
use App\Services\SupplierReceivableSettlementService;
use Illuminate\Http\Request;

class SupplierReceivableSettlementController extends Controller
{
    public function create(Request $request)
    {
        $selectedId = (int) (old('supplier_id') ?: $request->integer('supplier_id'));
        $selectedSupplier = $selectedId ? Supplier::query()->where('current_balance_cached', '<', 0)->find($selectedId) : null;

        return view('payments.suppliers.settle', compact('selectedSupplier'));
    }

    public function store(
        StoreSupplierReceivableSettlementRequest $request,
        SupplierReceivableSettlementService $settlementService,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $settlementService, $auditLogger) {
            $payment = $settlementService->create($request->validated(), $request->user()->id);

            $auditLogger->log(
                'payments.supplier_receivable_settled',
                $payment,
                "Supplier receivable settlement {$payment->payment_number} received from {$payment->supplier->name}.",
                null,
                [
                    'supplier_id' => $payment->supplier_id,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                    'payment_date' => $payment->payment_date?->format('Y-m-d'),
                    'reference_no' => $payment->reference_no,
                ]
            );

            return redirect()
                ->route('supplier-payments.index', ['supplier_id' => $payment->supplier_id])
                ->with('success', 'Supplier receivable settled successfully.');
        });
    }
}
