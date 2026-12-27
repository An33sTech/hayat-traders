@extends('layouts.app')
@section('title', 'Daily Expenses')
@section('page_heading', 'Daily Expenses')
@section('content')
    @php
        $appliedFilters = \App\Support\AppliedFilters::fromQuery([
            'search' => 'Search',
            'method' => ['Payment method', ['cash' => 'Cash', 'bank' => 'Bank']],
            'status' => ['Status', ['posted' => 'Posted', 'voided' => 'Voided']],
            'from' => 'From',
            'to' => 'To',
        ]);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="page-title">Daily Expenses</h1>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge bg-light text-dark border px-3 py-2 fs-6">
                Total Posted: <strong class="text-danger">Rs. {{ number_format($totalPosted, 0) }}</strong>
            </span>
            @if(auth()->user()->hasPermission('expenses.create'))
                <a href="{{ route('expenses.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Add Expense
                </a>
            @endif
        </div>
    </div>

    @if ($errors->has('expense'))
        <div class="alert alert-danger">{{ $errors->first('expense') }}</div>
    @endif

    <div class="card-clean">
        <div class="p-3 border-bottom bg-white">
            <form class="filter-toolbar" method="GET">
                <div class="filter-search">
                    <label class="form-label filter-label" for="filter_search">Search</label>
                    <input type="text" id="filter_search" name="search" class="form-control"
                        placeholder="Search title or expense #..." value="{{ request('search') }}">
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_method">Payment method</label>
                    <select class="form-select" id="filter_method" name="method">
                        <option value="">All Methods</option>
                        <option value="cash" @selected(request('method') === 'cash')>Cash</option>
                        <option value="bank" @selected(request('method') === 'bank')>Bank</option>
                    </select>
                </div>
                <div class="filter-select">
                    <label class="form-label filter-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <option value="posted" @selected(request('status') === 'posted')>Posted</option>
                        <option value="voided" @selected(request('status') === 'voided')>Voided</option>
                    </select>
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_from">From date</label>
                    <input type="date" id="filter_from" name="from" class="form-control" value="{{ request('from') }}"
                        title="From Date">
                </div>
                <div class="filter-date">
                    <label class="form-label filter-label" for="filter_to">To date</label>
                    <input type="date" id="filter_to" name="to" class="form-control" value="{{ request('to') }}"
                        title="To Date">
                </div>
                <div class="filter-actions ms-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply filters</button>
                </div>
            </form>
            <x-applied-filters :filters="$appliedFilters" />
        </div>

        <div class="table-responsive">
            <table class="table table-clean align-middle">
                <thead>
                    <tr>
                        <th>Expense #</th>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Method</th>
                        <th>Notes</th>
                        <th>Status</th>
                        <th>Added By</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        @php
                            $isVoided = $expense->status === 'voided';
                        @endphp
                        <tr class="{{ $isVoided ? 'opacity-75' : '' }}">
                            <td class="fw-semibold">{{ $expense->expense_number }}</td>
                            <td class="text-nowrap">{{ $expense->expense_date?->format('d M Y') }}</td>
                            <td class="fw-semibold text-dark">{{ $expense->title }}</td>
                            <td>{{ ucfirst($expense->method) }}</td>
                            <td class="small text-muted">{{ $expense->notes ?: '—' }}</td>
                            <td>
                                @if ($isVoided)
                                    <span class="badge badge-soft-neutral">Voided</span>
                                    @if ($expense->void_reason)
                                        <div class="small text-danger mt-1">{{ $expense->void_reason }}</div>
                                    @endif
                                @else
                                    <span class="badge badge-soft-success">Posted</span>
                                @endif
                            </td>
                            <td class="small text-secondary">{{ $expense->creator?->name ?? 'System' }}</td>
                            <td
                                class="text-end fw-semibold {{ $isVoided ? 'text-secondary text-decoration-line-through' : 'text-danger' }}">
                                Rs. {{ number_format((float) $expense->amount, 0) }}
                            </td>
                            <td class="text-end text-nowrap">
                                @if (!$isVoided && auth()->user()->hasPermission('expenses.void'))
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                        data-bs-target="#voidExpenseModal" data-void-url="{{ route('expenses.void', $expense) }}"
                                        data-expense-number="{{ $expense->expense_number }}" data-title="{{ $expense->title }}"
                                        data-amount="{{ number_format((float) $expense->amount, 0) }}">
                                        <i class="bi bi-x-circle me-1"></i>Void
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-empty-state title="No daily expenses recorded yet." icon="bi-receipt"
                                    :action-url="auth()->user()->hasPermission('expenses.create') ? route('expenses.create') : null" action-label="Add Expense" :filtered="(bool) $appliedFilters" :paginator="$expenses" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expenses->hasPages())
            <div class="p-3 border-top">{{ $expenses->links() }}</div>
        @endif
    </div>

    <div class="modal fade" id="voidExpenseModal" tabindex="-1" aria-labelledby="voidExpenseTitle" aria-describedby="voidExpenseImpact" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="voidExpenseForm">
                    @csrf @include('components.financial-operation-key')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="voidExpenseTitle">Void Daily Expense</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning small" id="voidExpenseImpact">Voiding removes this expense from the Daily Closing Report
                            totals while keeping the audit record.</div>
                        <div class="mb-3">
                            <div class="small text-secondary">Expense</div>
                            <div class="fw-semibold" id="voidExpenseSummary"></div>
                        </div>
                        <label class="form-label" for="expense_void_reason">Reason for voiding <span
                                class="text-danger">*</span></label>
                        <textarea class="form-control" name="void_reason" id="expense_void_reason" rows="3" minlength="3"
                            maxlength="1000" required placeholder="Explain why this expense is being voided..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle me-1"></i>Void
                            Expense</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.getElementById('voidExpenseModal')?.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const form = document.getElementById('voidExpenseForm');
            form.action = button.getAttribute('data-void-url');
            document.getElementById('voidExpenseSummary').textContent =
                `${button.getAttribute('data-expense-number')} · ${button.getAttribute('data-title')} · Rs. ${button.getAttribute('data-amount')}`;
            document.getElementById('expense_void_reason').value = '';
        });
    </script>
@endsection
