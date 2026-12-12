<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrToken;
use App\Models\Restaurant\QrOrder;
use App\Services\Restaurant\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class CustomerOrderController extends Controller
{
    private function token(string $token): QrToken
    {
        $access = QrToken::query()
            ->where('token', $token)
            ->where('type', 'dine_in')
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->with(['restaurant', 'table'])
            ->firstOrFail();

        abort_unless(
            $access->restaurant?->is_active &&
            $access->restaurant?->menu_published &&
            $access->table?->is_active &&
            $access->table->restaurant_id === $access->restaurant_id,
            404
        );

        return $access;
    }



    public function requestService(
        Request $request,
        string $token,
        \App\Services\Restaurant\CustomerServiceRequestService $services
    ) {
        $access = $this->token($token);

        $data = $request->validate([
            'type' => 'required|in:waiter,bill',
        ]);

        $owned = $request->session()->get('dineqr.orders', []);

        $ids = array_values(array_filter(
            is_array($owned) ? $owned : [],
            fn ($id) => is_int($id) && $id > 0
        ));

        $services->create(
            $access->restaurant,
            $access->table_id,
            $access->id,
            $ids,
            $data['type']
        );

        return back()->with(
            'dq_service_success',
            __('Service request sent.')
        );
    }

    public function landing(string $token)
    {
        $access = $this->token($token);
        $restaurant = $access->restaurant;
        $table = $access->table;

        $restaurant->load('themeSetting');

        return response()->view(
            'customer.landing',
            compact('restaurant', 'table', 'token')
        )->header('Cache-Control', 'private, no-store')
         ->header('Referrer-Policy', 'no-referrer');
    }

    public function bill(Request $request, string $token)
    {
        $access = $this->token($token);
        $restaurant = $access->restaurant;
        $table = $access->table;

        // DINEQR QR BILL FLOW V6
        $current = $restaurant->sessions()
            ->where('table_id', $table->id)
            ->where('status', 'open')
            ->latest('id')
            ->first();

        if ($current) {
            $grant = $request->session()->get(
                'dq.shared_bill.'
                .$restaurant->id.'.'.$current->id
            );

            if (
                is_array($grant) &&
                ($grant['until'] ?? 0) > time() &&
                hash_equals(
                    hash('sha256', $current->session_key),
                    (string) ($grant['proof'] ?? '')
                )
            ) {
                return redirect()->route(
                    'customer.shared-bill.show',
                    [$restaurant->slug, $current->id]
                )->header(
                    'Cache-Control',
                    'private, no-store'
                );
            }
        }


        $restaurant->load('themeSetting');

        // A static table QR must not expose other diners' orders.
        $owned = $request->session()->get('dineqr.orders', []);

        $ids = array_values(array_filter(
            is_array($owned) ? $owned : [],
            fn ($id) => is_int($id) && $id > 0
        ));

        $query = $restaurant->orders()
            ->where('table_id', $table->id)
            ->whereIn('id', $ids)
            ->where('status', '!=', 'cancelled');

        $latest = (clone $query)
            ->orderByDesc('id')
            ->first();

        $orders = $latest
            ? $query->where('session_id', $latest->session_id)
                ->where('currency', $latest->currency)
                ->with('items.product')
                ->orderBy('id')
                ->get()
            : collect();

        $currency = $latest?->currency ?: $restaurant->currency;

        $toCents = static function ($amount): int {
            $parts = explode('.', (string) $amount, 2);

            return ((int) $parts[0] * 100)
                + (int) str_pad($parts[1] ?? '', 2, '0');
        };

        $totalCents = $orders->sum(
            fn ($order) => $toCents($order->total)
        );

        $paidCents = $orders->sum(
            fn ($order) => $toCents($order->paid_total)
        );

        $remainingCents = max(0, $totalCents - $paidCents);

        return response()->view(
            'customer.bill',
            compact(
                'restaurant', 'table', 'token',
                'orders', 'currency', 'totalCents',
                'paidCents', 'remainingCents'
            )
        )->header('Cache-Control', 'private, no-store')
         ->header('Referrer-Policy', 'no-referrer');
    }

    public function menu(Request $request, string $token)
    {
        $access = $this->token($token);
        $restaurant = $access->restaurant;
        $table = $access->table;
        $theme = $restaurant->themeSetting()->first();

        $categories = $restaurant->categories()
            ->where('is_active', true)
            ->with(['products' => fn ($q) =>
                $q->where('is_active', true)
                    ->with([
                        'modifierGroups' => fn ($groups) =>
                            $groups
                                ->where('is_active', true)
                                ->where('restaurant_id', $restaurant->id)
                                ->with([
                                    'options' => fn ($options) =>
                                        $options
                                            ->where('is_active', true)
                                            ->where('restaurant_id', $restaurant->id)
                                ])
                    ])
                    ->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $reference = (string) Str::uuid();

        $request->session()->put(
            'dineqr.checkout.'.$reference,
            $access->id
        );

        return response()->view(
            'customer.table-menu',
            compact(
                'restaurant', 'table', 'theme',
                'categories', 'token', 'reference'
            )
        )->header('Cache-Control', 'private, no-store')
         ->header('Referrer-Policy', 'no-referrer');
    }

    public function store(
        Request $request,
        string $token,
        OrderService $service
    ) {
        $access = $this->token($token);

        $data = $request->validate([
            'reference' => ['required', 'uuid'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => [
                'required', 'integer', 'min:1'
            ],
            'items.*.qty' => [
                'required', 'integer', 'min:1', 'max:50'
            ],
            'items.*.expected_unit_price_cents' =>
                'sometimes|required|integer|min:0|max:999999999999',
            'items.*.modifier_ids' => 'sometimes|array|max:50',
            'items.*.modifier_ids.*' => 'required|integer|min:1',
            'items.*.notes' => [
                'nullable', 'string', 'max:500'
            ],
        ]);

        abort_unless(
            $request->session()->get(
                'dineqr.checkout.'.$data['reference']
            ) === $access->id,
            403
        );

        $order = $service->create(
            $access->restaurant,
            $access->table_id,
            $data['items'],
            $access->id,
            $data['reference']
        );

        $request->session()->put(
            'dineqr.orders.'.$order->public_id,
            $order->id
        );

        return redirect()->route(
            'customer.order.show',
            $order->public_id
        );
    }

    public function show(Request $request, string $reference)
    {
        $order = QrOrder::query()
            ->where('public_id', $reference)
            ->with(['restaurant.themeSetting', 'items.product', 'table'])
            ->firstOrFail();

        abort_unless(
            $request->session()->get(
                'dineqr.orders.'.$reference
            ) === $order->id,
            404
        );

        $rating = null;

        if ($order->status === 'completed' &&
            in_array($order->source, ['qr', 'drive_thru'], true)) {

            $rating = \Illuminate\Support\Facades\DB::table('qr_ratings')
                ->where('restaurant_id', $order->restaurant_id)
                ->where('order_id', $order->id)
                ->first();
        }

        return response()->view(
            'customer.order-status',
            compact('order', 'rating')
        )->header('Cache-Control', 'private, no-store');
    }
}
