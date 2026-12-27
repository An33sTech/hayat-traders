<?php

namespace App\Http\Controllers\Expense;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Models\Expense;
use App\Services\AuditLogger;
use App\Services\FinancialOperation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::query()
            ->with(['creator', 'voider'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->input('search'));
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('expense_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when(in_array($request->input('method'), ['cash', 'bank'], true), fn($q) => $q->where('method', $request->input('method')))
            ->when(in_array($request->input('status'), ['posted', 'voided'], true), fn($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn($q) => $q->where('expense_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn($q) => $q->where('expense_date', '<=', $request->input('to')));

        $totalPosted = (float) (clone $query)->where('status', 'posted')->sum('amount');

        $expenses = $query->latest('expense_date')->latest('id')->paginate(25)->withQueryString();

        return view('expenses.index', compact('expenses', 'totalPosted'));
    }

    public function create()
    {
        return view('expenses.create');
    }

    public function store(StoreExpenseRequest $request, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $auditLogger) {
            $data = $request->validated();

            $expense = DB::transaction(function () use ($data, $request) {
                $expense = Expense::create([
                    'expense_number' => 'TEMP-' . uniqid(),
                    'title' => trim($data['title']),
                    'amount' => round((float) $data['amount'], 0),
                    'method' => $data['method'] ?? 'cash',
                    'expense_date' => $data['expense_date'],
                    'notes' => ! empty($data['notes']) ? trim($data['notes']) : null,
                    'status' => 'posted',
                    'created_by' => $request->user()->id,
                ]);

                $expense->update([
                    'expense_number' => 'HT-EXP-' . str_pad((string) $expense->id, 6, '0', STR_PAD_LEFT),
                ]);

                return $expense;
            });

            $auditLogger->log(
                'expenses.created',
                $expense,
                "Daily expense {$expense->expense_number} ({$expense->title}) recorded for Rs. " . number_format((float) $expense->amount, 0) . '.',
                null,
                [
                    'title' => $expense->title,
                    'amount' => (float) $expense->amount,
                    'method' => $expense->method,
                    'expense_date' => $expense->expense_date?->format('Y-m-d'),
                ]
            );

            return redirect()->route($request->user()->hasPermission('expenses.view') ? 'expenses.index' : 'expenses.create')->with('success', 'Daily expense recorded successfully.');
        });
    }

    public function void(Request $request, Expense $expense, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $expense, $auditLogger) {
            $validated = $request->validate([
                'void_reason' => ['required', 'string', 'min:3', 'max:1000'],
            ]);

            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->getKey());

            if ($expense->status !== 'posted') {
                throw ValidationException::withMessages([
                    'expense' => 'This expense has already been voided.',
                ]);
            }

            $expense->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $request->user()->id,
                'void_reason' => trim($validated['void_reason']),
            ]);

            $auditLogger->log(
                'expenses.voided',
                $expense,
                "Daily expense {$expense->expense_number} ({$expense->title}) voided.",
                ['status' => 'posted'],
                [
                    'status' => 'voided',
                    'void_reason' => $expense->void_reason,
                    'amount' => (float) $expense->amount,
                ]
            );

            return $request->user()->hasPermission('expenses.view')
                ? redirect()->route('expenses.index')->with('success', 'Daily expense voided.')
                : redirect('/')->with('success', 'Daily expense voided.');
        });
    }
}
