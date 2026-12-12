<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ModifierPricingService
{
    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'items' => __($message),
        ]);
    }

    public function calculate(
        QrRestaurant $restaurant,
        QrProduct $product,
        array $selected = []
    ): array {
        if ((int) $product->restaurant_id !== (int) $restaurant->id) {
            $this->invalid('Invalid product options.');
        }

        if (count($selected) > 50) {
            $this->invalid('Too many selected options.');
        }

        $ids = [];

        foreach ($selected as $value) {
            if (
                (!is_int($value) &&
                 !(is_string($value) && ctype_digit($value))) ||
                (int) $value < 1
            ) {
                $this->invalid('Invalid product options.');
            }

            $ids[] = (int) $value;
        }

        if (count($ids) !== count(array_unique($ids))) {
            $this->invalid('Duplicate product options.');
        }

        $groups = DB::table('qr_modifier_groups')
            ->where('restaurant_id', $restaurant->id)
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $options = DB::table('qr_modifier_options')
            ->where('restaurant_id', $restaurant->id)
            ->whereIn('group_id', $groups->pluck('id'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $availableIds = $options->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($ids, $availableIds)) {
            $this->invalid(
                'A selected option is unavailable.'
            );
        }

        $modifierCents = 0;
        $snapshot = [];

        foreach ($groups as $group) {
            $chosen = $options
                ->where('group_id', $group->id)
                ->filter(
                    fn ($option) =>
                        in_array((int) $option->id, $ids, true)
                );

            if (
                $chosen->count() < $group->min_choices ||
                $chosen->count() > $group->max_choices
            ) {
                $this->invalid(
                    'Please select the required number of options.'
                );
            }

            foreach ($chosen as $option) {
                $price = (int) $option->price_cents;

                if ($price < 0 || $price > 999999999999) {
                    $this->invalid('Invalid option price.');
                }

                $modifierCents += $price;

                $snapshot[] = [
                    'group_id' => (int) $group->id,
                    'group_name' => $group->name,
                    'group_name_ar' => $group->name_ar,
                    'option_id' => (int) $option->id,
                    'option_name' => $option->name,
                    'option_name_ar' => $option->name_ar,
                    'price_cents' => $price,
                ];
            }
        }

        $parts = explode(
            '.', (string) $product->price, 2
        );

        $baseCents = ((int) $parts[0] * 100)
            + (int) str_pad($parts[1] ?? '', 2, '0');

        $unitCents = $baseCents + $modifierCents;

        if ($unitCents < 0 || $unitCents > 999999999999) {
            $this->invalid('Invalid product price.');
        }

        return [
            'base_price_cents' => $baseCents,
            'modifier_total_cents' => $modifierCents,
            'unit_price_cents' => $unitCents,
            'modifier_snapshot' => $snapshot,
        ];
    }
}
