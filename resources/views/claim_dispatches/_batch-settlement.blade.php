<div class="modal fade" id="batchSettleModal" tabindex="-1" aria-labelledby="batchSettleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form method="POST" action="{{ route('claim-dispatches.batch-settle', $dispatch) }}" class="modal-content">
            @csrf
            @include('components.financial-operation-key')
            <div class="modal-header">
                <h2 class="modal-title h5" id="batchSettleModalLabel">Batch Settle Claims</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary">Record {{ $dispatch->company->name }}’s decisions. Company credits are posted to its account when you save.</p>

                @foreach ($pendingClaims as $claim)
                    @php
                        $id = $claim->id;
                        $field = "settlements.$id";
                        $decision = old("$field.settlement_type", '');
                        $disposition = old("$field.rejected_disposition", 'awaiting_return');
                        $showWeight = $decision === 'rejected' && $disposition === 'scrap';
                    @endphp
                    <section class="border rounded p-3 mb-3" aria-labelledby="batch-claim-{{ $id }}" data-batch-claim>
                        <h3 class="h6 fw-semibold mb-1" id="batch-claim-{{ $id }}">{{ $claim->claim_number }}</h3>
                        <p class="small text-secondary text-break mb-3">
                            {{ $claim->product->model }} {{ $claim->product->capacity_display }}
                            @if ($claim->serial_number)
                                &middot; Serial {{ $claim->serial_number }}
                            @endif
                        </p>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" for="batch-decision-{{ $id }}">Company Decision</label>
                                <select class="form-select" id="batch-decision-{{ $id }}" name="settlements[{{ $id }}][settlement_type]" data-batch-decision>
                                    <option value="" @selected(!$decision)>Leave pending</option>
                                    <option value="company_credit" @selected($decision === 'company_credit')>Company credit</option>
                                    <option value="fresh_battery" @selected($decision === 'fresh_battery')>Fresh battery</option>
                                    <option value="rejected" @selected($decision === 'rejected')>Reject claim</option>
                                </select>
                                <input type="hidden" name="settlements[{{ $id }}][settlement_date]" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-7" data-batch-details @if (!$decision) hidden @endif>
                                <fieldset data-batch-type="company_credit" @if ($decision !== 'company_credit') hidden disabled @endif>
                                    <label class="form-label">Credit-note reference<input class="form-control" maxlength="100" name="settlements[{{ $id }}][company_credit_reference]" value="{{ old("$field.company_credit_reference") }}"></label>
                                    <label class="form-label" for="batch-credit-{{ $id }}">Credit Amount</label>
                                    <div class="input-group">
                                        <span class="input-group-text" aria-hidden="true">Rs.</span>
                                        <input type="number" class="form-control" id="batch-credit-{{ $id }}" name="settlements[{{ $id }}][company_accepted_amount]"
                                            value="{{ old("$field.company_accepted_amount") }}" min="0.01" step="0.01" required>
                                    </div>
                                </fieldset>
                                <fieldset data-batch-type="fresh_battery" @if ($decision !== 'fresh_battery') hidden disabled @endif>
                                    <label class="form-label">Received model
                                        <select name="settlements[{{ $id }}][settlement_fresh_product_id]" class="form-select" required>
                                            @foreach ($freshModels as $model)
                                                <option value="{{ $model->id }}" @selected(old("$field.settlement_fresh_product_id", $claim->product_id) == $model->id)>{{ $model->model }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="form-label">Received serial
                                        <input name="settlements[{{ $id }}][fresh_serial]" class="form-control" maxlength="100" value="{{ old("$field.fresh_serial") }}">
                                    </label>
                                </fieldset>
                                <fieldset data-batch-type="rejected" @if ($decision !== 'rejected') hidden disabled @endif>
                                    <div class="mb-3">
                                        <label class="form-label" for="batch-reason-{{ $id }}">Rejection Reason</label>
                                        <input type="text" class="form-control" id="batch-reason-{{ $id }}" name="settlements[{{ $id }}][rejection_reason]"
                                            value="{{ old("$field.rejection_reason") }}" maxlength="1000" required>
                                    </div>
                                    <label class="form-label" for="batch-disposition-{{ $id }}">Defective Battery Disposition</label>
                                    <select class="form-select" id="batch-disposition-{{ $id }}" name="settlements[{{ $id }}][rejected_disposition]" data-batch-disposition>
                                        <option value="awaiting_return" @selected($disposition === 'awaiting_return')>With company - awaiting return</option>
                                        <option value="company_retained" @selected($disposition === 'company_retained')>Company retained battery</option>
                                        <option value="returned_to_customer" @selected($disposition === 'returned_to_customer')>Return to customer</option>
                                        <option value="scrap" @selected($disposition === 'scrap')>Move to scrap</option>
                                        <option value="disposed" @selected($disposition === 'disposed')>Discard</option>
                                    </select>
                                    <div class="mt-3" data-batch-weight @if (!$showWeight) hidden @endif>
                                        <label class="form-label" for="batch-weight-{{ $id }}">Scrap Weight (kg)</label>
                                        <input type="number" class="form-control" id="batch-weight-{{ $id }}" name="settlements[{{ $id }}][scrap_weight_kg]"
                                            value="{{ old("$field.scrap_weight_kg") }}" min="0.001" step="0.001" required @disabled(!$showWeight)>
                                    </div>
                                </fieldset>
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Decisions</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.getElementById('batchSettleModal').addEventListener('change', event => {
            if (!event.target.matches('[data-batch-decision], [data-batch-disposition]')) return;

            const row = event.target.closest('[data-batch-claim]');
            const decision = row.querySelector('[data-batch-decision]').value;
            const details = row.querySelector('[data-batch-details]');
            details.hidden = !decision;
            details.querySelectorAll('[data-batch-type]').forEach(fieldset => {
                const active = fieldset.dataset.batchType === decision;
                fieldset.hidden = !active;
                fieldset.disabled = !active;
            });

            const showWeight = decision === 'rejected' && row.querySelector('[data-batch-disposition]').value === 'scrap';
            const weight = row.querySelector('[data-batch-weight]');
            weight.hidden = !showWeight;
            weight.querySelector('input').disabled = !showWeight;
        });
    </script>
@endpush

