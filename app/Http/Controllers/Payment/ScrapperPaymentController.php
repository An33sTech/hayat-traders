<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\VoidPaymentRequest;
use App\Models\Payment;
use App\Models\Scrapper;
use App\Services\FinancialOperation;
use App\Services\ScrapperPaymentService;
use Illuminate\Http\Request;

class ScrapperPaymentController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'scrapper_id' => ['nullable', 'integer', 'exists:scrappers,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
            'type' => ['nullable', 'in:scrapper_receipt,scrapper_payment'],
        ]);
        $scrapper = Scrapper::withTrashed()->find($request->integer('scrapper_id'));
        $payments = Payment::with(['scrapper', 'creator', 'voider'])
            ->whereIn('payment_type', ['scrapper_receipt', 'scrapper_payment'])
            ->when($scrapper, fn ($q) => $q->where('scrapper_id', $scrapper->id))
            ->when($request->filled('type'), fn ($q) => $q->where('payment_type', $request->input('type')))
            ->when($request->filled('from'), fn ($q) => $q->where('payment_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('payment_date', '<=', $request->date('to')->endOfDay()))
            ->latest('payment_date')->latest('id')->paginate(25)->withQueryString();

        return view('payments.scrappers.index', compact('scrapper', 'payments'));
    }

    public function create(Request $request, string $direction)
    {
        $receive = $direction === 'receive';
        abort_unless($request->user()->hasPermission($receive ? 'payments.receive' : 'payments.make'), 403);
        $scrapper = Scrapper::find((int) old('scrapper_id', $request->integer('scrapper_id')));

        return view('payments.scrappers.create', compact('scrapper', 'direction', 'receive'));
    }

    public function store(Request $request, string $direction, ScrapperPaymentService $service)
    {
        $receive = $direction === 'receive';
        abort_unless($request->user()->hasPermission($receive ? 'payments.receive' : 'payments.make'), 403);
        $data = $request->validate([
            'scrapper_id' => ['required', 'integer', 'exists:scrappers,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'confirmed_advance' => ['nullable', 'integer', 'min:1', 'max:9999999999999'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['required', 'in:cash,bank'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return FinancialOperation::run($request, function () use ($request, $data, $receive, $service) {
            $payment = $service->create($data, $receive, $request->user()->id);

            return to_route('scrapper-payments.index', ['scrapper_id' => $payment->scrapper_id])
                ->with('success', "Recorded {$payment->payment_number} successfully.");
        });
    }

    public function void(VoidPaymentRequest $request, Payment $payment, ScrapperPaymentService $service)
    {
        abort_unless(in_array($payment->payment_type, ['scrapper_receipt', 'scrapper_payment'], true), 404);

        return FinancialOperation::run($request, function () use ($request, $payment, $service) {
            $service->void($payment, $request->validated('void_reason'), $request->user()->id);

            return to_route('scrapper-payments.index', ['scrapper_id' => $payment->scrapper_id])
                ->with('success', "Voided {$payment->payment_number} and reversed its ledger entry.");
        });
    }
}
