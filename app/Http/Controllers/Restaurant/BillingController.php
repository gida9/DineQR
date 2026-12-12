<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\BillingService;
use Illuminate\Http\Request;

final class BillingController extends Controller
{
    public function index(
        QrRestaurant $restaurant,
        BillingService $billing
    ) {
        $sessions = $restaurant->sessions()
            ->where('status', 'open')
            ->with(['table', 'orders'])
            ->latest()
            ->paginate(30);

        return response()->view(
            'billing.index',
            compact('restaurant', 'sessions', 'billing')
        )->header('Cache-Control', 'private, no-store');
    }

    public function show(
        QrRestaurant $restaurant,
        int $session,
        BillingService $billing
    ) {
        $bill = $billing->bill($restaurant, $session);
        $bill['shares'] = \Illuminate\Support\Facades\DB::table('qr_table_bill_shares')->where('restaurant_id',$restaurant->id)->where('session_id',$session)->orderBy('number')->get();

        $orderIds = collect($bill['orders'] ?? [])->pluck('id')->all();

        $bill['paidItemUnits'] = empty($orderIds)
            ? collect()
            : app('db')->table('qr_payment_item_allocations')
                ->selectRaw('order_item_id, COUNT(*) as paid_units')
                ->whereIn('order_id', $orderIds)
                ->whereNotNull('order_item_id')
                ->groupBy('order_item_id')
                ->pluck('paid_units', 'order_item_id');

        return response()->view(
            'billing.show',
            array_merge(
                $bill,
                compact('restaurant', 'billing')
            )
        )->header('Cache-Control', 'private, no-store');
    }

    public function pay(
        Request $request,
        QrRestaurant $restaurant,
        int $session,
        BillingService $billing
    ) {
        $data = $request->validate([
            'reference' => 'required|uuid',
            'method' => 'required|in:cash,card',
            'mode' => 'required|in:full,partial,equal,items',
            'items' => 'required_if:mode,items|array|min:1',
            'items.*.order_item_id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'amount' => [
                'required_if:mode,partial',
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:9999999999.99',
            ],
            'parts' => [
                'required_if:mode,equal',
                'nullable',
                'integer',
                'min:2',
                'max:20',
            ],
            'external_reference' =>
                'nullable|string|max:100',
        ]);

        $billing->payment(
            $restaurant,
            $session,
            $data,
            $request->user()->id
        );

        return back()->with('success', 'Payment recorded.');
    }

    public function close(
        Request $request,
        QrRestaurant $restaurant,
        int $session,
        BillingService $billing
    ) {
        $billing->close(
            $restaurant,
            $session,
            $request->user()->id
        );

        return redirect()->route(
            'restaurants.billing.index',
            $restaurant->slug
        )->with('success', 'Table session closed.');
    }
}
