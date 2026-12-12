<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class MenuController extends Controller
{
    public function index(QrRestaurant $restaurant)
    {
        $categories = $restaurant->categories()
            ->with(['products' => fn ($q) =>
                $q->orderBy('sort_order')->orderBy('id')
            ])
            ->orderBy('sort_order')
            ->get();

        return view('menu.index', compact(
            'restaurant', 'categories'
        ));
    }

    private function categoryData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    public function storeCategory(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $restaurant->categories()->create(
            $this->categoryData($request)
        );

        return back()->with('success', 'Category created.');
    }

    public function updateCategory(
        Request $request,
        QrRestaurant $restaurant,
        int $category
    ) {
        $restaurant->categories()
            ->findOrFail($category)
            ->update($this->categoryData($request));

        return back()->with('success', 'Category updated.');
    }

    public function destroyCategory(
        QrRestaurant $restaurant,
        int $category
    ) {
        $row = $restaurant->categories()->findOrFail($category);

        if ($row->products()->exists()) {
            return back()->withErrors([
                'category' => 'Move or remove products first.',
            ]);
        }

        $row->delete();

        return back()->with('success', 'Category removed.');
    }

    private function productData(
        Request $request,
        QrRestaurant $restaurant
    ): array {
        return $request->validate([
            'qr_menu_category_id' => [
                'required',
                Rule::exists('qr_menu_categories', 'id')
                    ->where('restaurant_id', $restaurant->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'description_ar' => ['nullable', 'string', 'max:3000'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    public function storeProduct(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $data = $this->productData($request, $restaurant);
        unset($data['image']);

        $path = $request->file('image')?->store(
            'dineqr/products/'.$restaurant->id,
            'public'
        );

        $data['image_path'] = $path;
        $data['is_active'] = true;

        try {
            $restaurant->products()->create($data);
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }

        return back()->with('success', 'Product created.');
    }

    public function updateProduct(
        Request $request,
        QrRestaurant $restaurant,
        int $product
    ) {
        $row = $restaurant->products()->findOrFail($product);

        $data = $this->productData($request, $restaurant);
        unset($data['image']);

        $request->validate([
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $old = $row->image_path;

        $new = $request->file('image')?->store(
            'dineqr/products/'.$restaurant->id,
            'public'
        );

        if ($new) {
            $data['image_path'] = $new;
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        try {
            $row->update($data);
        } catch (\Throwable $e) {
            if ($new) {
                Storage::disk('public')->delete($new);
            }
            throw $e;
        }

        if ($old && $old !== $row->image_path) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('success', 'Product updated.');
    }

    public function toggleProduct(
        QrRestaurant $restaurant,
        int $product
    ) {
        $row = $restaurant->products()->findOrFail($product);

        $row->update([
            'is_active' => !$row->is_active,
        ]);

        return back()->with('success', 'Availability updated.');
    }

    public function destroyProduct(
        QrRestaurant $restaurant,
        int $product
    ) {
        $row = $restaurant->products()->findOrFail($product);

        if (DB::table('qr_order_items')
            ->where('restaurant_id', $restaurant->id)
            ->where('product_id', $row->id)->exists()) {

            $row->update(['is_active' => false]);

            return back()->with(
                'success',
                'Product archived to preserve order history.'
            );
        }

        $image = $row->image_path;

        $row->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return back()->with('success', 'Product removed.');
    }
}
