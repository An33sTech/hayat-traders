<?php

namespace App\Services\PriceList;

use App\Models\PriceList;
use App\Models\PriceListItem;

class PriceListCalculator
{
    public function calculate(PriceList $priceList, PriceListItem $item): array
    {
        $base = round((float) $item->base_price, 0);
        $gst = $this->percent($base, (float) $priceList->gst_rate);
        $whtBase = $priceList->wht_basis === 'base_plus_gst' ? $base + $gst : $base;
        $wht = $this->percent($whtBase, (float) $priceList->wht_rate);
        $consumer = $this->applyWht($base + $gst, $wht, $priceList->wht_operation);

        $discounted = [];
        foreach ($priceList->discounts as $discount) {
            $percentage = (float) $discount->percentage;
            $discounted[(string) $discount->percentage] = $this->discountedPrice(
                $priceList,
                $base,
                $percentage
            );
        }

        return [
            'base_price' => $base,
            'gst_amount' => $gst,
            'wht_amount' => $wht,
            'consumer_price' => $consumer,
            'discounted' => $discounted,
        ];
    }

    public function discountedPrice(PriceList $priceList, float $base, float $discountPercentage): float
    {
        if ($priceList->discount_method === 'base_then_taxes') {
            return round($base * (1 - ($discountPercentage / 100)), 0);
        }

        $gst = $this->percent($base, (float) $priceList->gst_rate);
        $whtBase = $priceList->wht_basis === 'base_plus_gst' ? $base + $gst : $base;
        $wht = $this->percent($whtBase, (float) $priceList->wht_rate);
        $consumer = $this->applyWht($base + $gst, $wht, $priceList->wht_operation);

        if ($priceList->discount_method === 'consumer_divide') {
            return round($consumer / (1 + ($discountPercentage / 100)), 0);
        }

        if ($priceList->discount_method === 'base_discount_from_consumer') {
            $discountAmount = $this->percent($base, $discountPercentage);

            return round($consumer - $discountAmount, 0);
        }

        return round($consumer * (1 - ($discountPercentage / 100)), 0);
    }

    private function percent(float $amount, float $percentage): float
    {
        return round($amount * ($percentage / 100), 0);
    }

    private function applyWht(float $amount, float $wht, string $operation): float
    {
        return round($operation === 'subtract' ? $amount - $wht : $amount + $wht, 0);
    }
}
