<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ModifierController extends Controller
{
    private function product(
        QrRestaurant $restaurant,
        int $product
    ) {
        return $restaurant->products()->findOrFail($product);
    }

    private function group(
        QrRestaurant $restaurant,
        int $product,
        int $group
    ) {
        $this->product($restaurant, $product);

        $row = DB::table('qr_modifier_groups')
            ->where('restaurant_id', $restaurant->id)
            ->where('product_id', $product)
            ->where('id', $group)
            ->first();

        abort_unless($row, 404);

        return $row;
    }

    private function validateActiveGroups(
        QrRestaurant $restaurant,
        int $product
    ): void {
        $groups = DB::table('qr_modifier_groups')
            ->where('restaurant_id', $restaurant->id)
            ->where('product_id', $product)
            ->where('is_active', true)
            ->lockForUpdate()
            ->get();

        $minimumTotal = 0;

        foreach ($groups as $group) {

            $available = DB::table('qr_modifier_options')
                ->where('restaurant_id', $restaurant->id)
                ->where('group_id', $group->id)
                ->where('is_active', true)
                ->count();

            if (
                $available < 1 ||
                $group->min_choices > $available ||
                $group->max_choices < $group->min_choices ||
                $group->max_choices < 1
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'options' => __(
                        'The active group must have enough available options.'
                    ),
                ]);
            }

            $minimumTotal += (int) $group->min_choices;
        }

        if ($minimumTotal > 50) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'options' => __(
                    'Required options exceed the allowed order item limit.'
                ),
            ]);
        }
    }

    public function setGroupStatus(
        Request $request,
        QrRestaurant $restaurant,
        int $product,
        int $group
    ) {
        $data = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        DB::transaction(function () use (
            $restaurant, $product, $group, $data
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $this->group(
                $restaurant, $product, $group
            );

            DB::table('qr_modifier_groups')
                ->where('restaurant_id', $restaurant->id)
                ->where('product_id', $product)
                ->where('id', $group)
                ->update([
                    'is_active' => (bool) $data['is_active'],
                    'updated_at' => now(),
                ]);

            $this->validateActiveGroups(
                $restaurant, $product
            );
        });

        return back()->with(
            'success',
            (bool) $data['is_active']
                ? __('Option group activated.')
                : __('Option group deactivated.')
        );
    }

    private function groupData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'name_ar' => 'nullable|string|max:120',
            'min_choices' => 'required|integer|min:0|max:20',
            'max_choices' => 'required|integer|min:1|max:20|gte:min_choices',
            'sort_order' => 'required|integer|min:0|max:100000',
        ]);
    }

    private function optionData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_ar' => 'nullable|string|max:120',
            'price' => 'required|numeric|decimal:0,2|min:0|max:999999.99',
            'sort_order' => 'required|integer|min:0|max:100000',
            'is_active' => 'required|boolean',
        ]);

        $parts = explode('.', (string) $data['price'], 2);

        $data['price_cents'] =
            ((int) $parts[0] * 100)
            + (int) str_pad($parts[1] ?? '', 2, '0');

        unset($data['price']);

        return $data;
    }

    public function index(
        QrRestaurant $restaurant,
        int $product
    ) {
        $product = $this->product($restaurant, $product);

        $groups = $product->modifierGroups()
            ->where('restaurant_id', $restaurant->id)
            ->with(['options' => fn ($q) =>
                $q->where('restaurant_id', $restaurant->id)])
            ->get();

        return response()->view(
            'menu.modifiers',
            compact('restaurant', 'product', 'groups')
        )->header('Cache-Control', 'private, no-store');
    }

    public function storeGroup(
        Request $request,
        QrRestaurant $restaurant,
        int $product
    ) {
        $data = $this->groupData($request);

        DB::transaction(function () use (
            $restaurant, $product, $data
        ) {
            QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            $row = $restaurant->products()
                ->lockForUpdate()
                ->findOrFail($product);

            abort_if(
                $row->modifierGroups()
                    ->where('restaurant_id', $restaurant->id)
                    ->count() >= 20,
                422,
                __('Maximum option groups reached.')
            );

            DB::table('qr_modifier_groups')->insert(
                array_merge($data, [
                    'restaurant_id' => $restaurant->id,
                    'product_id' => $product,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        });

        return back()->with(
            'success', __('Option group created.')
        );
    }

    public function updateGroup(
        Request $request,
        QrRestaurant $restaurant,
        int $product,
        int $group
    ) {
        $data = $this->groupData($request);

        DB::transaction(function () use (
            $restaurant, $product, $group, $data
        ) {
            QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            $this->group($restaurant, $product, $group);

            DB::table('qr_modifier_groups')
                ->where('restaurant_id', $restaurant->id)
                ->where('product_id', $product)
                ->where('id', $group)
                ->update(array_merge($data, [
                    'updated_at' => now(),
                ]));

            $this->validateActiveGroups(
                $restaurant, $product
            );
        });

        return back()->with(
            'success', __('Option group updated.')
        );
    }

    public function storeOption(
        Request $request,
        QrRestaurant $restaurant,
        int $product,
        int $group
    ) {
        $data = $this->optionData($request);

        DB::transaction(function () use (
            $restaurant, $product, $group, $data
        ) {
            QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            $this->group($restaurant, $product, $group);

            abort_if(
                DB::table('qr_modifier_options')
                    ->where('restaurant_id', $restaurant->id)
                    ->where('group_id', $group)
                    ->count() >= 50,
                422,
                __('Maximum options reached.')
            );

            DB::table('qr_modifier_options')->insert(
                array_merge($data, [
                    'restaurant_id' => $restaurant->id,
                    'group_id' => $group,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        });

        return back()->with(
            'success', __('Option created.')
        );
    }

    public function updateOption(
        Request $request,
        QrRestaurant $restaurant,
        int $product,
        int $group,
        int $option
    ) {
        $data = $this->optionData($request);

        DB::transaction(function () use (
            $restaurant, $product,
            $group, $option, $data
        ) {
            QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            $this->group($restaurant, $product, $group);

            $query = DB::table('qr_modifier_options')
                ->where('restaurant_id', $restaurant->id)
                ->where('group_id', $group)
                ->where('id', $option);

            abort_unless($query->exists(), 404);

            $query->update(array_merge($data, [
                'updated_at' => now(),
            ]));

            $this->validateActiveGroups(
                $restaurant, $product
            );
        });

        return back()->with(
            'success', __('Option updated.')
        );
    }

    public function destroyOption(
        QrRestaurant $restaurant,
        int $product,
        int $group,
        int $option
    ) {
        DB::transaction(function () use (
            $restaurant, $product, $group, $option
        ) {
            QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            $row = $this->group(
                $restaurant, $product, $group
            );

            abort_if($row->is_active, 409);

            $deleted = DB::table('qr_modifier_options')
                ->where('restaurant_id', $restaurant->id)
                ->where('group_id', $group)
                ->where('id', $option)
                ->delete();

            abort_unless($deleted, 404);
        });

        return back()->with(
            'success', __('Option removed.')
        );
    }

    public function destroyGroup(
        QrRestaurant $restaurant,
        int $product,
        int $group
    ) {
        DB::transaction(function () use (
            $restaurant, $product, $group
        ) {
            QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            $row = $this->group(
                $restaurant, $product, $group
            );

            abort_if($row->is_active, 409);

            DB::table('qr_modifier_groups')
                ->where('restaurant_id', $restaurant->id)
                ->where('product_id', $product)
                ->where('id', $group)
                ->delete();
        });

        return back()->with(
            'success', __('Option group removed.')
        );
    }
}
