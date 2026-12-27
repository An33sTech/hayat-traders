<?php

namespace App\Http\Requests\Claim;

use App\Models\Claim;
use App\Models\ClaimDispatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BatchSettleClaimsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('claims.settle') ?? false;
    }

    public function rules(): array
    {
        return [
            'settlements' => ['required', 'array', 'min:1'],
            'settlements.*' => ['required', 'array'],
            'settlements.*.settlement_type' => ['nullable', 'string', 'in:company_credit,fresh_battery,rejected'],
            'settlements.*.settlement_date' => ['nullable', 'date'],
            'settlements.*.company_credit_reference' => ['nullable', 'string', 'max:100'],
            'settlements.*.fresh_serial' => ['nullable', 'string', 'max:100'],
            'settlements.*.company_accepted_amount' => ['nullable', 'numeric', 'min:0.01'],
            'settlements.*.settlement_fresh_product_id' => ['nullable', 'integer', 'exists:products,id'],
            'settlements.*.rejection_reason' => ['nullable', 'string', 'max:1000'],
            'settlements.*.rejected_disposition' => ['nullable', 'string', 'in:scrap,returned_to_customer,disposed,company_retained,awaiting_return'],
            'settlements.*.scrap_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'settlements.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $dispatch = $this->route('dispatch');
            if (! $dispatch instanceof ClaimDispatch) {
                $dispatch = ClaimDispatch::find($dispatch);
            }

            if (! $dispatch) {
                $v->errors()->add('dispatch', 'Invalid claim dispatch.');

                return;
            }

            $settlements = $this->input('settlements', []);
            if (! is_array($settlements)) {
                return;
            }

            $validClaimIds = Claim::query()
                ->where('claim_dispatch_id', $dispatch->id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($settlements as $claimId => $item) {
                if (! is_numeric($claimId) || ! in_array((int) $claimId, $validClaimIds, true)) {
                    $v->errors()->add("settlements.{$claimId}", "Claim #{$claimId} is not a valid claim belonging to this dispatch.");

                    continue;
                }

                if (! is_array($item)) {
                    $v->errors()->add("settlements.{$claimId}", "Settlement payload for claim #{$claimId} must be an object.");

                    continue;
                }

                $type = $item['settlement_type'] ?? null;
                if (empty($type)) {
                    continue;
                }

                if (empty($item['settlement_date'])) {
                    $v->errors()->add("settlements.{$claimId}.settlement_date", "Settlement date is required for claim #{$claimId}.");
                }

                if ($type === 'company_credit') {
                    $amount = $item['company_accepted_amount'] ?? null;
                    if (! is_numeric($amount) || (float) $amount <= 0) {
                        $v->errors()->add("settlements.{$claimId}.company_accepted_amount", "A valid credit amount greater than 0 is required for claim #{$claimId}.");
                    }
                } elseif ($type === 'fresh_battery') {
                    if (empty($item['settlement_fresh_product_id'])) {
                        $v->errors()->add("settlements.{$claimId}.settlement_fresh_product_id", "A fresh battery model is required for claim #{$claimId}.");
                    }
                } elseif ($type === 'rejected') {
                    if (empty(trim((string) ($item['rejection_reason'] ?? '')))) {
                        $v->errors()->add("settlements.{$claimId}.rejection_reason", "A rejection reason is required for claim #{$claimId}.");
                    }

                    $disposition = $item['rejected_disposition'] ?? null;
                    if (! in_array($disposition, ['scrap', 'returned_to_customer', 'disposed', 'company_retained', 'awaiting_return'], true)) {
                        $v->errors()->add("settlements.{$claimId}.rejected_disposition", "A valid disposition (scrap, returned to customer, or disposed) is required for claim #{$claimId}.");
                    }

                    if ($disposition === 'scrap' && isset($item['scrap_weight_kg']) && (! is_numeric($item['scrap_weight_kg']) || (float) $item['scrap_weight_kg'] < 0)) {
                        $v->errors()->add("settlements.{$claimId}.scrap_weight_kg", "Scrap weight cannot be negative for claim #{$claimId}.");
                    }
                }
            }
        });
    }
}
