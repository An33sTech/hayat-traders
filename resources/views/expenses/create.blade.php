@extends('layouts.app')
@section('title', 'Add Daily Expense')
@section('page_heading', 'Add Daily Expense')
@section('content')
    <div class="mb-4">
        <a href="{{ auth()->user()->hasPermission('expenses.view') ? route('expenses.index') : url('/') }}"
            class="small text-secondary text-decoration-none">
            <i class="bi bi-arrow-left me-1"></i>Back to Daily Expenses
        </a>
        <h1 class="page-title mt-2">Add Daily Expense</h1>
    </div>

    <div class="card-clean p-3 p-md-4">
        <form method="POST" action="{{ route('expenses.store') }}">
            @csrf @include('components.financial-operation-key')
            <div class="row g-3">
                <div class="col-12">
                    <label for="field-title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input id="field-title" type="text" name="title" class="form-control" maxlength="255" value="{{ old('title') }}"
                        placeholder="e.g. Tea & Refreshments, Electricity Bill, Fuel, Shop Rent" required autofocus>
                </div>

                <div class="col-md-6">
                    <label for="field-amount" class="form-label">Amount <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">Rs.</span>
                        <input id="field-amount" type="number" name="amount" class="form-control fw-bold" min="1" step="1"
                            value="{{ old('amount') }}" placeholder="0" required>
                    </div>
                </div>

                <div class="col-md-3">
                    <label for="field-expense-date" class="form-label">Date <span class="text-danger">*</span></label>
                    <input id="field-expense-date" type="date" name="expense_date" class="form-control"
                        value="{{ old('expense_date', now()->toDateString()) }}" max="{{ today()->toDateString() }}"
                        required>
                </div>

                <div class="col-md-3">
                    <label for="field-method" class="form-label">Paid From</label>
                    <select id="field-method" name="method" class="form-select">
                        <option value="cash" @selected(old('method', 'cash') === 'cash')>Cash</option>
                        <option value="bank" @selected(old('method') === 'bank')>Bank</option>
                    </select>
                </div>

                <div class="col-12">
                    <label for="field-notes" class="form-label">Notes <span class="text-secondary fw-normal">(Optional)</span></label>
                    <textarea id="field-notes" name="notes" class="form-control" rows="3" maxlength="2000"
                        placeholder="Any extra details or remarks...">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check2-circle me-1"></i>Save Expense
                </button>
                <a href="{{ auth()->user()->hasPermission('expenses.view') ? route('expenses.index') : url('/') }}"
                    class="btn btn-light border">Cancel</a>
            </div>
        </form>
    </div>
@endsection