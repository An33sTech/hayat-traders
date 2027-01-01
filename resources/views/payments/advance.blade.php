<div class="alert alert-warning mt-3 mb-0" id="advanceNotice" hidden>
    <div id="advanceSummary" aria-live="polite"></div>
    <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" id="confirmAdvance" name="confirmed_advance" disabled>
        <label class="form-check-label fw-semibold" for="confirmAdvance">
            Confirm {{ ($receive ?? ($partyType === 'customer')) ? 'advance received from' : 'advance paid to' }} {{ $partyType }}
        </label>
    </div>
</div>
@push('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const party = document.querySelector('[data-name="{{ $partyType }}_id"]');
            const allocation = document.getElementById('{{ $documentId ?? '' }}');
            const amount = document.getElementById('field-amount');
            const notice = document.getElementById('advanceNotice');
            const confirm = document.getElementById('confirmAdvance');
            const summary = document.getElementById('advanceSummary');
            const money = value => 'Rs. ' + value.toLocaleString('en-PK');
            const direction = @js(($receive ?? ($partyType === 'customer')) ? 'Cr (payable)' : 'Dr (receivable)');
            const sign = @js(($partyType === 'scrapper' && $receive) ? -1 : 1);
            let balance = @js($account ? (int) round($account->current_balance_cached) : null);

            function refreshAdvance() {
                const payment = amount.valueAsNumber;
                const due = Math.max(0, sign * balance);
                const show = balance !== null && !allocation?.value && payment > due;
                notice.hidden = !show;
                confirm.disabled = !show;
                confirm.required = show;
                confirm.checked = false;
                if (!show) return;

                confirm.value = payment - due;
                summary.textContent = (due ? money(due) + ' settles the balance. ' : '')
                    + money(payment - due) + ' will be recorded as an advance. '
                    + 'New account balance: ' + money(payment - sign * balance) + ' ' + direction + '.';
            }

            party.addEventListener('remote-select:selected', event => {
                balance = Number(event.detail.meta?.balance ?? 0);
                if (allocation) allocation.value = '';
                refreshAdvance();
            });
            party.addEventListener('remote-select:cleared', () => {
                balance = null;
                refreshAdvance();
            });
            amount.addEventListener('input', refreshAdvance);
            allocation?.addEventListener('change', refreshAdvance);
            refreshAdvance();
        })();
    </script>
@endpush
