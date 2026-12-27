<?php

namespace App\Http\Controllers\Sale;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sale\StoreSaleReturnRequest;
use App\Http\Requests\Sale\VoidSaleReturnRequest;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\AuditLogger;
use App\Services\BusinessSettings;
use App\Services\FinancialOperation;
use App\Services\SaleReturnService;

class SaleReturnController extends Controller
{
    public function create(Sale $sale)
    {
        if ($sale->status !== 'active') {
            return redirect()->route('sales.show', $sale)
                ->with('error', 'Returns cannot be created for a cancelled invoice.');
        }

        $sale->load(['customer', 'items.product', 'items.claims']);

        return view('sales.returns.create', compact('sale'));
    }

    public function store(StoreSaleReturnRequest $request, Sale $sale, SaleReturnService $returnService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $sale, $returnService, $auditLogger) {
            $return = $returnService->create($sale, $request->validated(), $request->user()->id);

            $auditLogger->log(
                'sales.returned',
                $return,
                "Sales return {$return->return_number} created against {$return->sale->invoice_number}.",
                null,
                [
                    'sale_id' => $return->sale_id,
                    'customer_id' => $return->customer_id,
                    'total_amount' => $return->total_amount,
                    'return_date' => $return->return_date?->format('Y-m-d'),
                ]
            );

            return redirect()->route('sales.show', $sale)->with('success', $sale->customer_id || $sale->supplier_id
                ? 'Sales return recorded successfully. Returned stock and buyer ledger have been updated.'
                : 'Sales return recorded successfully. Returned stock and the walk-in refund have been recorded.');
        });
    }

    public function void(
        VoidSaleReturnRequest $request,
        Sale $sale,
        SaleReturn $saleReturn,
        SaleReturnService $returnService,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $sale, $saleReturn, $returnService, $auditLogger) {
            if ((int) $saleReturn->sale_id !== (int) $sale->id) {
                abort(404);
            }

            $old = [
                'status' => $saleReturn->status,
                'total_amount' => (float) $saleReturn->total_amount,
                'returned_units' => (int) $saleReturn->items()->sum('quantity'),
            ];

            $saleReturn = $returnService->void(
                $saleReturn,
                $request->validated('void_reason'),
                (int) $request->user()->id,
            );

            $auditLogger->log(
                'sales.return_voided',
                $saleReturn,
                "Sales return {$saleReturn->return_number} voided against {$sale->invoice_number}.",
                $old,
                [
                    'status' => $saleReturn->status,
                    'void_reason' => $saleReturn->void_reason,
                    'voided_by' => $saleReturn->voided_by,
                    'voided_at' => $saleReturn->voided_at?->toDateTimeString(),
                ],
            );

            return redirect()->route('sales.show', $sale)
                ->with('success', $sale->customer_id || $sale->supplier_id
                    ? 'Sales return voided safely. Stock and buyer ledger were reversed through compensating entries.'
                    : 'Sales return voided safely. Stock and the walk-in refund reversal were recorded.');
        });
    }

    public function print(Sale $sale, SaleReturn $saleReturn, BusinessSettings $settings)
    {
        if ((int) $saleReturn->sale_id !== (int) $sale->id) {
            abort(404);
        }

        $saleReturn->load([
            'customer',
            'sale',
            'items.product.company',
            'items.saleItem',
            'creator',
            'voider',
        ]);

        return view('sales.returns.print', [
            'sale' => $sale,
            'saleReturn' => $saleReturn,
            'businessSettings' => $settings->all(),
        ]);
    }
}
