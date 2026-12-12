<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class MenuBuilderController extends Controller
{
    public function edit(QrRestaurant $restaurant)
    {
        $theme = $restaurant->themeSetting()->first();

        return view('menu.builder', compact(
            'restaurant', 'theme'
        ));
    }

    public function update(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $rules = [];

        foreach ([
            'primary_color',
            'secondary_color',
            'background_color',
            'text_color',
            'header_bg_color',
            'header_text_color',
            'category_bg_color',
            'category_text_color',
            'heading_color',
            'button_bg_color',
            'button_text_color',
            'price_color',
            'muted_text_color',
        ] as $field) {
            $rules[$field] = [
                'required',
                'regex:/^#[0-9a-fA-F]{6}$/',
            ];
        }

        $rules += [
            'customer_layout' => ['sometimes', 'in:clean,premium,visual'],
            'logo_alignment' => ['sometimes', 'in:left,center,right'],
            'logo_card' => ['sometimes', 'boolean'],
            'font_family' => [
                'required',
                'in:system,serif,sans-serif,monospace',
            ],
            'font_size_base' => [
                'required', 'integer', 'min:12', 'max:22',
            ],
            'font_weight' => [
                'required', 'integer', 'in:400,500,600,700',
            ],
            'heading_font_size' => [
                'required', 'integer', 'min:18', 'max:48',
            ],
            'description_font_size' => [
                'required', 'integer', 'min:12', 'max:22',
            ],
            'logo_size' => [
                'required', 'integer', 'min:30', 'max:120',
            ],
            'layout_mode' => [
                'required', 'in:full,split',
            ],
            'left_width' => [
                'required', 'integer', 'min:30', 'max:70',
            ],
            'background_opacity' => [
                'required', 'numeric', 'min:0', 'max:1',
            ],
            'logo' => [
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'menu_icon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_menu_icon' => ['sometimes', 'boolean'],
            'remove_background' => ['sometimes', 'boolean'],
            'background' => [
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],
        ];

        $data = $request->validate($rules);
        unset($data['logo'], $data['background'], $data['menu_icon'], $data['remove_menu_icon'], $data['remove_background']);

        $data['right_width'] = 100 - $data['left_width'];
        $data['font_size'] = $data['font_size_base'];

        $theme = $restaurant->themeSetting()->first();
        $created = [];
        $oldFiles = [];

        try {
            foreach ([
                'logo' => 'logo_path',
                'background' => 'background_image',
                'menu_icon' => 'menu_icon_path',
            ] as $input => $column) {
                if ($input !== 'logo' && $request->boolean('remove_'.$input)) {
                    $data[$column] = null;
                    if ($theme?->{$column}) $oldFiles[] = $theme->{$column};
                    continue;
                }
                if ($request->hasFile($input)) {
                    $path = $request->file($input)->store(
                        'dineqr/themes/'.$restaurant->id,
                        'public'
                    );

                    if (!$path) {
                        throw new \RuntimeException(
                            'Image upload failed.'
                        );
                    }

                    $created[] = $path;
                    $data[$column] = $path;

                    if ($theme?->{$column}) {
                        $oldFiles[] = $theme->{$column};
                    }
                }
            }

            DB::transaction(function () use ($restaurant, $data) {
                $restaurant->themeSetting()->updateOrCreate(
                    [],
                    $data
                );
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($created);
            throw $e;
        }

        Storage::disk('public')->delete(array_values(array_filter($oldFiles, fn ($path) => str_starts_with($path, 'dineqr/themes/'.$restaurant->id.'/'))));

        return back()->with('success', 'Menu design saved.');
    }


    public function journeyPreview(QrRestaurant $restaurant)
    {
        return response()->view(
            'customer.design-preview',
            compact('restaurant')
        )->header('Cache-Control', 'private, no-store');
    }

    public function preview(QrRestaurant $restaurant)
    {
        return $this->renderMenu($restaurant, true);
    }

    public function publish(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $data = $request->validate([
            'published' => ['required', 'boolean'],
        ]);

        if ($data['published']) {
            $available = $restaurant->products()
                ->where('is_active', true)
                ->whereHas('category', function ($query) {
                    $query->where('is_active', true);
                })
                ->exists();

            if (!$available) {
                return back()->withErrors([
                    'menu' => 'Add an available product before publishing.',
                ]);
            }
        }

        $restaurant->forceFill([
            'menu_published' => $data['published'],
            'menu_published_at' => $data['published'] ? now() : null,
        ])->save();

        return back()->with(
            'success',
            $data['published'] ? 'Menu published.' : 'Menu unpublished.'
        );
    }

    public function publicMenu(QrRestaurant $restaurant)
    {
        abort_unless(
            $restaurant->is_active &&
            $restaurant->menu_published,
            404
        );

        return $this->renderMenu($restaurant, false);
    }

    private function renderMenu(
        QrRestaurant $restaurant,
        bool $preview
    ) {
        $theme = $restaurant->themeSetting()->first();

        $categories = $restaurant->categories()
            ->where('is_active', true)
            ->with(['products' => function ($query) {
                $query->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id');
            }])
            ->orderBy('sort_order')
            ->get();

        return response()->view(
            'customer.digital-menu',
            compact('restaurant', 'theme', 'categories', 'preview')
        )->header('Cache-Control', 'private, no-store');
    }
}
