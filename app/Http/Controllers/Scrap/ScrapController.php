<?php

namespace App\Http\Controllers\Scrap;

use App\Http\Controllers\Controller;
use App\Http\Requests\Scrap\StoreScrapTransactionRequest;
use App\Models\Customer;
use App\Models\ScrapTransaction;
use App\Models\Scrapper;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\BusinessSettings;
use App\Services\FinancialOperation;
use App\Services\ScrapService;
use Illuminate\Http\Request;

class ScrapController extends Controller
{
    public function index(Request $request, ScrapService $scrapService)
    {
        $transactions = ScrapTransaction::query()->with(['customer', 'supplier', 'scrapper', 'sale', 'creator', 'voider', 'reversalOf'])
            ->when($request->filled('type'), fn ($q) => $q->where('transaction_type', $request->input('type')))
            ->when(in_array($request->input('status'), ['posted', 'voided'], true), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($q) => $q->where('transaction_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('transaction_date', '<=', $request->input('to')))
            ->latest('transaction_date')->latest('id')->paginate(25)->withQueryString();

        return view('scrap.index', ['transactions' => $transactions] + $scrapService->stockSummary());
    }

    public function adjustmentCost(Request $request, ScrapService $scrapService)
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $summary = $scrapService->stockSummary($data['date']);

        return response()->json([
            'average' => $summary['stock'] > 0 ? $summary['stockValue'] / $summary['stock'] : 0,
        ]);
    }

    public function create(Request $request)
    {
        $type = (string) $request->input('type', 'purchase');
        $permission = match ($type) {
            'purchase' => 'scrap.purchase',
            'sale' => 'scrap.sell',
            'adjustment_in', 'adjustment_out' => 'scrap.adjust',
            default => null,
        };

        abort_if($permission === null, 404);
        abort_unless($request->user()->hasPermission($permission), 403);

        $customerId = (int) old('customer_id');
        $supplierId = (int) old('supplier_id');
        $scrapperId = (int) (old('scrapper_id') ?: $request->integer('scrapper_id'));

        return view('scrap.create', [
            'selectedCustomer' => $customerId ? Customer::query()->find($customerId) : null,
            'selectedSupplier' => $supplierId ? Supplier::query()->find($supplierId) : null,
            'selectedScrapper' => $scrapperId ? Scrapper::query()->find($scrapperId) : null,
            'type' => $type,
        ]);
    }

    public function store(StoreScrapTransactionRequest $request, ScrapService $scrapService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $scrapService, $auditLogger) {
            $tx = $scrapService->create($request->validated(), $request->user()->id);
            $auditLogger->log(
                'scrap.created',
                $tx,
                "Scrap transaction {$tx->transaction_number} created.",
                null,
                $tx->only(['transaction_type', 'weight_kg', 'rate_per_kg', 'total_amount', 'customer_id', 'supplier_id', 'scrapper_id'])
            );

            return redirect()->route('scrap.index')->with('success', 'Scrap transaction saved successfully. Scrap stock and party ledger were updated.');
        });
    }

    public function void(Request $request, ScrapTransaction $scrapTransaction, ScrapService $scrapService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $scrapTransaction, $scrapService, $auditLogger) {
            $validated = $request->validate([
                'void_reason' => ['required', 'string', 'min:5', 'max:1000'],
            ]);

            $old = [
                'status' => $scrapTransaction->status,
                'transaction_type' => $scrapTransaction->transaction_type,
                'weight_kg' => (float) $scrapTransaction->weight_kg,
                'total_amount' => (float) $scrapTransaction->total_amount,
            ];

            $reversal = $scrapService->voidDirect($scrapTransaction, $validated['void_reason'], (int) $request->user()->id);
            $scrapTransaction->refresh();

            $auditLogger->log(
                'scrap.voided',
                $scrapTransaction,
                "Scrap transaction {$scrapTransaction->transaction_number} voided with reversal {$reversal->transaction_number}.",
                $old,
                [
                    'status' => $scrapTransaction->status,
                    'void_reason' => $scrapTransaction->void_reason,
                    'reversal_id' => $reversal->id,
                    'reversal_number' => $reversal->transaction_number,
                ]
            );

            return redirect()->route('scrap.index')->with('success', 'Scrap transaction voided successfully. KG stock and party ledger were reversed.');
        });
    }

    public function print(ScrapTransaction $scrapTransaction, BusinessSettings $settings)
    {
        $scrapTransaction->load([
            'customer',
            'supplier',
            'scrapper',
            'sale',
            'creator',
            'voider',
            'reversalOf',
        ]);

        return view('scrap.print', [
            'scrapTransaction' => $scrapTransaction,
            'businessSettings' => $settings->all(),
        ]);
    }
}
