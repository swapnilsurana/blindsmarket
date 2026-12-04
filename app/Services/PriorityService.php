<?php

namespace App\Services;

use App\Models\PrioritySetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PriorityService
{
    public function validate(Collection $cartItems, ?string $postcode = null): array
    {
        $settings = PrioritySetting::current();

        if (! $settings->enabled) {
            return $this->response(false, 'Priority Service is currently unavailable.', $settings);
        }

        if ($cartItems->isEmpty()) {
            return $this->response(false, 'Your cart is empty.', $settings);
        }

        $totalQty = (int) $cartItems->sum('quantity');
        $limits = [];

        foreach ($cartItems as $item) {
            $product = $item->product;
            $category = $product?->category;

            if (! $product || ! $category) {
                return $this->response(false, 'One or more products in your cart do not support Priority Service.', $settings);
            }

            $enabled = (bool) ($category->priority_enabled ?? true);
            $maxQty = (int) ($category->priority_max_qty ?: 10);

            if ($product->priority_override ?? false) {
                $enabled = (bool) $product->priority_enabled;
                $maxQty = (int) ($product->priority_max_qty ?: $maxQty);
            }

            if (! $enabled) {
                return $this->response(false, 'One or more products in your cart do not support Priority Service.', $settings);
            }

            $limits[] = max($maxQty, 1);
        }

        $lowestLimit = min($limits);

        if ($totalQty > $lowestLimit) {
            return $this->response(
                false,
                "Priority Service unavailable. Maximum allowed for this order is {$lowestLimit} blinds.",
                $settings,
                $lowestLimit
            );
        }

        if ($postcode && $this->postcodeIsExcluded($postcode, (string) $settings->postcode_exclusions)) {
            return $this->response(false, 'Priority Service is unavailable for your delivery area.', $settings, $lowestLimit);
        }

        return $this->response(true, null, $settings, $lowestLimit);
    }

    public function dispatchDate(?PrioritySetting $settings = null): Carbon
    {
        $settings ??= PrioritySetting::current();
        $cutoff = Carbon::createFromFormat('H:i:s', $settings->cutoff_time ?: '11:00:00');
        $daysToAdd = now()->format('H:i:s') <= $cutoff->format('H:i:s') ? 1 : 2;

        $date = now();
        while ($daysToAdd > 0) {
            $date = $date->addDay();
            if (! $date->isWeekend()) {
                $daysToAdd--;
            }
        }

        return $date;
    }

    private function postcodeIsExcluded(string $postcode, string $rules): bool
    {
        $normalised = strtoupper(preg_replace('/\s+/', '', $postcode));

        foreach (preg_split('/[\r\n,]+/', strtoupper($rules)) as $rule) {
            $rule = trim(preg_replace('/\s+/', '', $rule));
            if ($rule !== '' && str_starts_with($normalised, $rule)) {
                return true;
            }
        }

        return false;
    }

    private function response(bool $eligible, ?string $reason, PrioritySetting $settings, ?int $maxAllowed = null): array
    {
        $dispatchDate = $this->dispatchDate($settings);
        $cutoffMet = now()->format('H:i:s') <= ($settings->cutoff_time ?: '11:00:00');

        return [
            'eligible' => $eligible,
            'reason' => $reason,
            'priorityFee' => number_format((float) $settings->fee, 2, '.', ''),
            'maxAllowed' => $maxAllowed,
            'dispatchDate' => $dispatchDate->toDateString(),
            'dispatchLabel' => $dispatchDate->format('D, j M Y'),
            'cutoffTime' => substr((string) $settings->cutoff_time, 0, 5),
            'cutoffMet' => $cutoffMet,
            'message' => $settings->dispatch_message,
            'countdownEnabled' => (bool) $settings->countdown_enabled,
            'supplierPriorityEnabled' => (bool) $settings->supplier_priority_enabled,
        ];
    }
}
