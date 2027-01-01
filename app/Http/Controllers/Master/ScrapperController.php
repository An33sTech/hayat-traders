<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreScrapperRequest;
use App\Http\Requests\Master\UpdateScrapperRequest;
use App\Models\Payment;
use App\Models\Scrapper;
use App\Services\AuditLogger;
use App\Services\ScrapperLedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScrapperController extends Controller
{
    public function index(Request $request)
    {
        $balanceSort = $request->input('balance_sort');

        $scrappers = Scrapper::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('business_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->input('status') === 'active'))
            ->when(in_array($balanceSort, ['highest_payable', 'payable_desc', 'payable'], true), fn ($query) => $query->orderByDesc('current_balance_cached'))
            ->when(in_array($balanceSort, ['highest_receivable', 'receivable_desc', 'receivable'], true), fn ($query) => $query->orderBy('current_balance_cached', 'asc'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('masters.scrappers.index', compact('scrappers'));
    }

    public function create()
    {
        return view('masters.scrappers.create');
    }

    public function store(StoreScrapperRequest $request, ScrapperLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $scrapper = DB::transaction(function () use ($request, $ledgerService) {
            $data = $request->validated();
            $data['is_active'] = $request->boolean('is_active', true);

            $scrapper = Scrapper::create($data);
            $ledgerService->syncOpeningBalance($scrapper, $request->user()->id);

            return $scrapper;
        });

        $auditLogger->log(
            'scrappers.created',
            $scrapper,
            "Scrapper {$scrapper->name} created.",
            null,
            $scrapper->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active'])
        );

        return redirect()->route('scrappers.index')->with('success', 'Scrapper created successfully.');
    }

    public function show(Request $request, Scrapper $scrapper)
    {
        $ledgerEntries = $scrapper->ledgerEntries()->with('user')->latest('entry_date')->latest('id')->paginate(25);
        $canViewScrap = $request->user()->hasPermission('scrap.view');
        $recentScrap = $canViewScrap ? $scrapper->scrapTransactions()->latest('transaction_date')->latest('id')->limit(8)->get() : collect();

        return view('masters.scrappers.show', compact('scrapper', 'ledgerEntries', 'recentScrap', 'canViewScrap'));
    }

    public function edit(Scrapper $scrapper)
    {
        return view('masters.scrappers.edit', compact('scrapper'));
    }

    public function update(UpdateScrapperRequest $request, Scrapper $scrapper, ScrapperLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $validated = $request->validated();
        $openingChanged = number_format((float) $scrapper->opening_balance, 2, '.', '') !== number_format((float) $validated['opening_balance'], 2, '.', '')
            || $scrapper->opening_balance_type !== $validated['opening_balance_type'];

        if ($openingChanged && $scrapper->ledgerEntries()->where('entry_type', '!=', 'opening')->exists()) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Opening balance cannot be changed after account transactions exist. Use an account adjustment transaction instead.',
            ]);
        }

        $old = $scrapper->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active']);

        DB::transaction(function () use ($request, $scrapper, $ledgerService, $validated) {
            $data = $validated;
            $data['is_active'] = $request->boolean('is_active');
            $scrapper->update($data);
            $ledgerService->syncOpeningBalance($scrapper, $request->user()->id);
        });

        $auditLogger->log(
            'scrappers.updated',
            $scrapper,
            "Scrapper {$scrapper->name} updated.",
            $old,
            $scrapper->fresh()->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active'])
        );

        return redirect()->route('scrappers.index')->with('success', 'Scrapper updated successfully.');
    }

    public function toggleStatus(Request $request, Scrapper $scrapper, AuditLogger $auditLogger)
    {
        abort_unless($request->user()->hasPermission('scrappers.manage'), 403);

        $old = ['is_active' => $scrapper->is_active];
        $scrapper->update(['is_active' => ! $scrapper->is_active]);
        $auditLogger->log('scrappers.status_changed', $scrapper, "Scrapper {$scrapper->name} status changed.", $old, ['is_active' => $scrapper->is_active]);

        return back()->with('success', $scrapper->is_active ? 'Scrapper enabled.' : 'Scrapper disabled.');
    }

    public function statement(Request $request, Scrapper $scrapper)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? CarbonImmutable::parse($request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? CarbonImmutable::parse($request->input('to'))->endOfDay() : null;

        $openingBalance = 0.0;
        if ($from) {
            $lastBefore = $scrapper->ledgerEntries()
                ->where('entry_date', '<', $from)
                ->orderByDesc('entry_date')
                ->orderByDesc('id')
                ->first(['balance_after']);
            $openingBalance = -(float) ($lastBefore?->balance_after ?? 0);
        }

        $entries = $scrapper->ledgerEntries()
            ->when($from, fn ($q) => $q->where('entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('entry_date', '<=', $to))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        // Use the same debit-positive display as customer and supplier statements.
        $payments = Payment::where('scrapper_id', $scrapper->id)
            ->whereIn('id', $entries->where('reference_type', Payment::class)->pluck('reference_id'))
            ->get()->keyBy('id');
        foreach ($entries as $entry) {
            $entry->balance_after = -(float) $entry->balance_after;
            if ($entry->reference_type === Payment::class && ($payment = $payments->get($entry->reference_id))) {
                $entry->note = $payment->payment_number;
                $entry->payment_method = $payment->method;
                $entry->payment_reference = $payment->reference_no;
            }
        }

        $totalDebits = (float) $entries->sum('debit');
        $totalCredits = (float) $entries->sum('credit');
        $closingBalance = $entries->isNotEmpty() ? (float) $entries->last()->balance_after : $openingBalance;

        return view('masters.statements.print', [
            'party' => $scrapper,
            'partyType' => 'scrapper',
            'from' => $from,
            'to' => $to,
            'openingBalance' => $openingBalance,
            'entries' => $entries,
            'totalDebits' => $totalDebits,
            'totalCredits' => $totalCredits,
            'closingBalance' => $closingBalance,
        ]);
    }
}
