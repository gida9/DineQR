<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class RatingController extends Controller
{
    public function store(Request $request, string $reference)
    {
        $order = QrOrder::query()
            ->where('public_id', $reference)
            ->firstOrFail();

        abort_unless(
            $request->session()->get(
                'dineqr.orders.'.$reference
            ) === $order->id,
            404
        );

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($order, $data) {

            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($order->restaurant_id);

            abort_unless($restaurant->is_active, 404);

            $current = $restaurant->orders()
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_unless(
                $current->status === 'completed' &&
                in_array(
                    $current->source,
                    ['qr', 'drive_thru'],
                    true
                ),
                422
            );

            $existing = DB::table('qr_ratings')
                ->where('restaurant_id', $restaurant->id)
                ->where('order_id', $current->id)
                ->exists();

            abort_if($existing, 409);

            DB::table('qr_ratings')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $current->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route(
            'customer.order.show',
            $reference
        )->with(
            'rating_success',
            __('Thank you for your feedback.')
        );
    }

    public function index(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $data = $request->validate([
            'rating' => 'nullable|integer|min:1|max:5'
        ]);

        $base = DB::table('qr_ratings')
            ->where('restaurant_id', $restaurant->id);

        $count = (clone $base)->count();
        $average = (clone $base)->avg('rating');

        $distribution = (clone $base)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $ratings = DB::table('qr_ratings as r')
            ->join('qr_orders as o', function ($join) {
                $join->on('r.order_id', '=', 'o.id')
                    ->on(
                        'r.restaurant_id',
                        '=',
                        'o.restaurant_id'
                    );
            })
            ->where('r.restaurant_id', $restaurant->id)
            ->when(
                $data['rating'] ?? null,
                fn ($q, $value) =>
                    $q->where('r.rating', $value)
            )
            ->select('r.*', 'o.code as order_code', 'o.source')
            ->orderByDesc('r.id')
            ->paginate(25)
            ->withQueryString();

        return response()->view(
            'operations.ratings',
            compact(
                'restaurant',
                'count',
                'average',
                'distribution',
                'ratings'
            )
        )->header('Cache-Control', 'private, no-store');
    }
}
