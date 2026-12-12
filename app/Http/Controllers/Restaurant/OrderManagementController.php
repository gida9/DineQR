<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Enums\RestaurantRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class OrderManagementController extends Controller
{
    public function show(
        QrRestaurant $restaurant,
        int $order
    ) {
        $order = $restaurant->orders()
            ->with(['table', 'items.product'])
            ->findOrFail($order);

        $history = DB::table('qr_order_status_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.user_id')
            ->where('h.restaurant_id', $restaurant->id)
            ->where('h.order_id', $order->id)
            ->select('h.*', 'u.name as actor_name')
            ->orderByDesc('h.id')
            ->get();

        return response()->view(
            'operations.show',
            compact('restaurant', 'order', 'history')
        )->header('Cache-Control', 'private, no-store');
    }

    public function update(
        Request $request,
        QrRestaurant $restaurant,
        int $order
    ) {
        $data = $request->validate([
            'status' => 'required|in:accepted,preparing,ready,served,cancelled',
            'reason' => 'required_if:status,cancelled|nullable|string|max:500',
        ]);

        DB::transaction(function () use (
            $restaurant, $request, $order, $data
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $membership = DB::table('qr_restaurant_users')
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $request->user()->id)
                ->where('is_active', true)
                ->first();

            $role = RestaurantRole::tryFrom(
                $membership?->role ?? ''
            );

            abort_unless(
                $role?->allows('orders.manage'),
                403
            );

            $row = $restaurant->orders()
                ->lockForUpdate()
                ->findOrFail($order);

            $previous = $row->status;
            $next = $data['status'];

            if ($previous === $next) {
                return;
            }

            $allowed = [
                'pending' => ['accepted', 'cancelled'],
                'accepted' => ['preparing', 'cancelled'],
                'preparing' => ['ready', 'cancelled'],
                'ready' => ['served', 'cancelled'],
            ];

            abort_unless(
                in_array(
                    $next,
                    $allowed[$previous] ?? [],
                    true
                ),
                422,
                'Invalid order transition.'
            );

            if ($next === 'cancelled') {

                abort_if(
                    (float) $row->paid_total > 0 ||
                    $row->payment_status !== 'unpaid' ||
                    DB::table('qr_payments')
                        ->where('restaurant_id', $restaurant->id)
                        ->where('order_id', $row->id)
                        ->whereIn('status', ['pending', 'paid'])
                        ->exists(),
                    422,
                    'Paid or pending-payment orders require financial review.'
                );
            }

            $values = [
                'status' => $next,
                $next.'_at' => now(),
            ];

            if ($next === 'cancelled') {
                $values['cancellation_reason'] = $data['reason'];
            }

            $row->forceFill($values)->save();

            DB::table('qr_order_status_history')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $row->id,
                'user_id' => $request->user()->id,
                'from_status' => $previous,
                'to_status' => $next,
                'actor_type' => 'management',
                'reason' => $data['reason'] ?? null,
                'created_at' => now(),
            ]);

        }, 3);

        return back()->with('success', 'Order updated.');
    }
}
