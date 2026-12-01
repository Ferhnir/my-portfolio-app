<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\Currencies;

class SettingService
{
    /**
     * @return list<string>
     */
    public function currencyButtons(): array
    {
        $setting = Setting::query()->firstWhere('key', 'currency_buttons');
        $stored = is_array($setting?->value) ? $setting->value : ['GBP', 'USD', 'EUR'];

        return $this->sort(array_values(array_filter(
            $stored,
            fn (mixed $code) => is_string($code) && in_array($code, Currencies::codes(), true),
        )));
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    public function saveCurrencyButtons(array $codes): array
    {
        $codes = $this->sort(array_values(array_unique($codes)));

        Setting::query()->updateOrCreate(
            ['key' => 'currency_buttons'],
            ['value' => $codes],
        );

        return $codes;
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function sort(array $codes): array
    {
        $first = ['GBP', 'USD', 'EUR'];

        usort($codes, function (string $left, string $right) use ($first) {
            $leftRank = array_search($left, $first, true);
            $rightRank = array_search($right, $first, true);

            if ($leftRank === false && $rightRank === false) {
                return $left <=> $right;
            }

            if ($leftRank === false) {
                return 1;
            }

            if ($rightRank === false) {
                return -1;
            }

            return $leftRank <=> $rightRank;
        });

        return $codes;
    }
}
