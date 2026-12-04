<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataChargeRate, StrataUnitAccount};
use App\Services\UtilityDecimal;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Exact integer maths for strata charges. Rates and quantities are scaled to 4 decimal places
 * and rounded half up to cents once per line, so no float drift reaches an invoice.
 */
class StrataChargeCalculator
{
    /**
     * @param Collection<int, StrataChargeRate> $rates effective rates for the period
     * @return array{items: array<int, array<string, mixed>>, error: ?string}
     */
    public function lines(StrataUnitAccount $account, Collection $rates): array
    {
        $items = [];
        $maintenanceCents = 0;
        // Percent-of-maintenance lines depend on the maintenance total, so they run last.
        $ordered = $rates->sortBy(fn ($r) => [$r->basis === 'percent_of_maintenance' ? 1 : 0, array_search($r->code, array_keys(StrataChargeRate::CODES), true)]);

        foreach ($ordered as $rate) {
            try {
                [$quantity, $amount] = match ($rate->basis) {
                    'share_unit' => $this->perQuantity($account->share_units, $rate->rate, 'share units'),
                    'sqft' => $this->perQuantity($account->unit?->sqft, $rate->rate, 'sq ft'),
                    'fixed' => ['1', $this->perQuantity('1', $rate->rate, 'quantity')[1]],
                    'percent_of_maintenance' => [null, $this->percent($maintenanceCents, $rate->rate)],
                    default => throw ValidationException::withMessages(['basis' => 'Unknown charge basis.']),
                };
            } catch (ValidationException $e) {
                return ['items' => [], 'error' => collect($e->errors())->flatten()->first()];
            }
            if ($rate->code === 'maintenance') $maintenanceCents += $amount;
            if ($amount <= 0) continue;
            $items[] = [
                'charge_rate_id' => $rate->id, 'fund' => $rate->fund, 'description' => $rate->name,
                'quantity' => $quantity, 'rate' => (string) $rate->rate, 'basis' => $rate->basis, 'amount_cents' => $amount,
            ];
        }

        return ['items' => $items, 'error' => null];
    }

    private function perQuantity(mixed $quantity, mixed $rate, string $label): array
    {
        if ($quantity === null || $quantity === '' || (float) $quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => "Missing {$label}."]);
        }
        $qty = UtilityDecimal::scaled($this->trim($quantity), 4);
        $rm = UtilityDecimal::scaled($this->trim($rate), 4);
        // 4dp x 4dp = 8dp of RM; x10 gives the 9dp unit UtilityDecimal::cents expects.
        $cents = UtilityDecimal::cents(UtilityDecimal::product(UtilityDecimal::product($qty, $rm), 10));

        return [UtilityDecimal::format($qty, 4), $cents];
    }

    private function percent(int $baseCents, mixed $percent): int
    {
        $scaled = UtilityDecimal::scaled($this->trim($percent), 4); // percent x 10^4
        $product = UtilityDecimal::product($baseCents, $scaled);   // cents x 10^6

        return intdiv($product + 500000, 1000000);
    }

    private function trim(mixed $value): string
    {
        $text = (string) $value;
        return str_contains($text, '.') ? (rtrim(rtrim($text, '0'), '.') ?: '0') : $text;
    }
}
