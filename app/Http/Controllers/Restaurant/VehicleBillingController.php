<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\BillingService;
use App\Services\Restaurant\VehicleBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class VehicleBillingController extends Controller
{
    public function index(QrRestaurant $restaurant)
    {
        $orders = $restaurant->orders()
            ->where('source', 'drive_thru')
            ->whereNotIn('status', ['cancelled'])
            ->latest()
            ->paginate(30);

        return response()->view(
            'billing.vehicles',
            compact('restaurant', 'orders')
        )->header('Cache-Control', 'private, no-store');
    }

    public function show(
        QrRestaurant $restaurant,
        int $order,
        BillingService $money
    ) {
        $order = $restaurant->orders()
            ->where('source', 'drive_thru')
            ->with(['items.product', 'payments'])
            ->findOrFail($order);

        $remaining = max(
            0,
            $money->cents($order->total)
                - $money->cents($order->paid_total)
        );

        return response()->view(
            'billing.vehicle',
            compact(
                'restaurant', 'order',
                'money', 'remaining'
            )
        )->header('Cache-Control', 'private, no-store');
    }

    public function pay(
        Request $request,
        QrRestaurant $restaurant,
        int $order,
        VehicleBillingService $billing
    ) {
        $data = $request->validate([
            'reference' => 'required|uuid',
            'amount' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            'method' => 'required|in:cash,card',
            'external_reference' => 'nullable|string|max:100',
        ]);

        $billing->pay(
            $restaurant,
            $order,
            $data,
            $request->user()->id
        );

        return back()->with(
            'success', 'Payment recorded.'
        );
    }

    public function complete(
        Request $request,
        QrRestaurant $restaurant,
        int $order,
        VehicleBillingService $billing
    ) {
        $billing->complete(
            $restaurant,
            $order,
            $request->user()->id
        );

        return back()->with(
            'success', 'Order completed.'
        );
    }

    public function history(QrRestaurant $restaurant)
    {
        $payments = DB::table('qr_payments as p')
            ->join('qr_orders as o', function ($join) {
                $join->on('o.id', '=', 'p.order_id')
                    ->on('o.restaurant_id', '=', 'p.restaurant_id');
            })
            ->where('p.restaurant_id', $restaurant->id)
            ->select(
                'p.id', 'p.amount', 'p.currency',
                'p.refunded_amount', 'p.method',
                'p.status', 'p.reference', 'p.paid_at',
                'o.code', 'o.source'
            )
            ->orderByDesc('p.id')
            ->paginate(30);

        return response()->view(
            'billing.history',
            compact('restaurant', 'payments')
        )->header('Cache-Control', 'private, no-store');
    }
}
