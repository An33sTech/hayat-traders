<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\StorePurchaseReturnRequest;
use App\Http\Requests\Purchase\VoidPurchaseReturnRequest;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Services\AuditLogger;
use App\Services\BusinessSettings;
use App\Services\FinancialOperation;
use App\Services\PurchaseReturnService;

class PurchaseReturnController extends Controller
{
    public function create(Purchase $purchase)
    {
        if ($purchase->status !== 'active') {
            return redirect()->route('purchases.show', $purchase)
                ->with('error', 'Returns cannot be created for a cancelled purchase.');
        }

        $purchase->load(['company', 'supplier', 'postedInvoice', 'items.product.company']);

        return view('purchases.returns.create', compact('purchase'));
    }

    public function store(
        StorePurchaseReturnRequest $request,
        Purchase $purchase,
        PurchaseReturnService $returnService,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $purchase, $returnService, $auditLogger) {
            $return = $returnService->create($purchase, $request->validated(), $request->user()->id);

            $auditLogger->log(
                'purchases.returned',
                $return,
                "Purchase return {$return->return_number} created against {$purchase->purchase_number}.",
                null,
                [
                    'purchase_id' => $purchase->id,
                    'total_amount' => $return->total_amount,
                    'return_date' => $return->return_date?->format('Y-m-d'),
                ]
            );

            return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase return recorded.');
        });
    }

    public function void(
        VoidPurchaseReturnRequest $request,
        Purchase $purchase,
        PurchaseReturn $purchaseReturn,
        PurchaseReturnService $returnService,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $purchase, $purchaseReturn, $returnService, $auditLogger) {
            if ((int) $purchaseReturn->purchase_id !== (int) $purchase->id) {
                abort(404);
            }

            $old = [
                'status' => $purchaseReturn->status,
                'total_amount' => (float) $purchaseReturn->total_amount,
                'returned_units' => (int) $purchaseReturn->items()->sum('quantity'),
            ];

            $purchaseReturn = $returnService->void(
                $purchaseReturn,
                $request->validated('void_reason'),
                (int) $request->user()->id,
            );

            $auditLogger->log(
                'purchases.return_voided',
                $purchaseReturn,
                "Purchase return {$purchaseReturn->return_number} voided against {$purchase->purchase_number}.",
                $old,
                [
                    'status' => $purchaseReturn->status,
                    'void_reason' => $purchaseReturn->void_reason,
                    'voided_by' => $purchaseReturn->voided_by,
                    'voided_at' => $purchaseReturn->voided_at?->toDateTimeString(),
                ],
            );

            return redirect()->route('purchases.show', $purchase)
                ->with('success', 'Purchase return reversed.');
        });
    }

    public function print(Purchase $purchase, PurchaseReturn $purchaseReturn, BusinessSettings $settings)
    {
        if ((int) $purchaseReturn->purchase_id !== (int) $purchase->id) {
            abort(404);
        }

        $purchaseReturn->load([
            'company',
            'supplier',
            'purchase',
            'items.product.company',
            'items.purchaseItem',
            'creator',
            'voider',
        ]);

        return view('purchases.returns.print', [
            'purchase' => $purchase,
            'purchaseReturn' => $purchaseReturn,
            'businessSettings' => $settings->all(),
        ]);
    }
}
