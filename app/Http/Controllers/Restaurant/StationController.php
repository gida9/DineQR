<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class StationController extends Controller
{
    private function table(string $kind): string
    {
        abort_unless(in_array($kind, ['kitchen', 'waiter'], true), 404);

        return $kind === 'kitchen'
            ? 'qr_kitchen_tokens'
            : 'qr_waiter_links';
    }

    public function index(QrRestaurant $restaurant)
    {
        $links = [];

        foreach (['kitchen', 'waiter'] as $kind) {
            $links[$kind] = DB::table($this->table($kind))
                ->where('restaurant_id', $restaurant->id)
                ->select('id', 'name', 'code', 'is_active', 'expires_at')
                ->get();
        }

        return view('stations.manage', compact('restaurant', 'links'));
    }

    public function create(Request $request, QrRestaurant $restaurant)
    {
        $data = $request->validate([
            'kind' => 'required|in:kitchen,waiter',
            'name' => 'required|string|max:100',
            'password' => 'required|string|min:8|max:72',
        ]);

        $code = Str::random(48);

        $row = [
            'restaurant_id' => $restaurant->id,
            'name' => $data['name'],
            'code' => $code,
            'password_hash' => Hash::make($data['password']),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($data['kind'] === 'kitchen') {
            $row['token_hash'] = hash('sha256', $code);
        }

        DB::table($this->table($data['kind']))->insert($row);

        return back()->with('success', 'Access link created.');
    }

    public function disable(
        QrRestaurant $restaurant,
        string $kind,
        int $id
    ) {
        $query = DB::table($this->table($kind))
            ->where('restaurant_id', $restaurant->id)
            ->where('id', $id);

        abort_unless($query->exists(), 404);

        $query->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Access revoked.');
    }

    public function password(
        Request $request,
        QrRestaurant $restaurant,
        string $kind,
        int $id
    ) {
        $data = $request->validate([
            'password' => 'required|string|min:8|max:72',
        ]);

        $query = DB::table($this->table($kind))
            ->where('restaurant_id', $restaurant->id)
            ->where('id', $id);

        abort_unless($query->exists(), 404);

        $query->update([
            'password_hash' => Hash::make($data['password']),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Password changed.');
    }

    private function access(string $kind, string $code): array
    {
        $link = DB::table($this->table($kind))
            ->where('code', $code)
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->first();

        abort_unless($link, 404);

        $restaurant = QrRestaurant::query()
            ->where('is_active', true)
            ->with('themeSetting')
            ->findOrFail($link->restaurant_id);

        return [$restaurant, $link];
    }

    private function key(string $kind, string $code): string
    {
        return 'dqstation.'.$kind.'.'.hash('sha256', $code);
    }

    private function authorized(
        Request $request,
        string $kind,
        string $code
    ): array {
        [$restaurant, $link] = $this->access($kind, $code);

        $grant = $request->session()->get(
            $this->key($kind, $code)
        );

        abort_unless(
            is_array($grant) &&
            ($grant['until'] ?? 0) > time() &&
            ($grant['restaurant_id'] ?? null) === $restaurant->id &&
            ($grant['station_id'] ?? null) === $link->id &&
            ($grant['kind'] ?? null) === $kind &&
            hash_equals(
                hash('sha256', $link->password_hash),
                (string) ($grant['proof'] ?? '')
            ),
            403
        );

        return [$restaurant, $link];
    }

    public function login(
        Request $request,
        string $kind,
        string $code
    ) {
        [$restaurant, $link] = $this->access($kind, $code);

        $data = $request->validate([
            'password' => 'required|string|max:72',
        ]);

        if (!Hash::check($data['password'], $link->password_hash)) {
            return back()->withErrors([
                'password' => 'Invalid password.',
            ]);
        }

        $request->session()->regenerate();

        $request->session()->put(
            $this->key($kind, $code),
            [
                'proof' => hash('sha256', $link->password_hash),
                'until' => time() + 28800,
                'restaurant_id' => $restaurant->id,
                'station_id' => $link->id,
                'kind' => $kind,
            ]
        );

        return redirect()->route('stations.open', [$kind, $code]);
    }

    public function logout(
        Request $request,
        string $kind,
        string $code
    ) {
        $request->session()->forget(
            $this->key($kind, $code)
        );

        return redirect()->route('stations.open', [$kind, $code]);
    }

    public function open(
        Request $request,
        string $kind,
        string $code
    ) {
        [$restaurant, $link] = $this->access($kind, $code);

        $grant = $request->session()->get(
            $this->key($kind, $code)
        );

        if (
            !is_array($grant) ||
            ($grant['until'] ?? 0) <= time() ||
            ($grant['restaurant_id'] ?? null) !== $restaurant->id ||
            ($grant['station_id'] ?? null) !== $link->id ||
            ($grant['kind'] ?? null) !== $kind ||
            !hash_equals(
                hash('sha256', $link->password_hash),
                (string) ($grant['proof'] ?? '')
            )
        ) {
            return $this->screen(
                'stations.login',
                compact('restaurant', 'link', 'kind', 'code')
            );
        }

        if ($kind === 'kitchen') {
            return $this->screen(
                'stations.kitchen',
                compact('restaurant', 'link', 'kind', 'code')
            );
        }

        $tables = $restaurant->tables()
            ->where('is_active', true)
            ->with(['sessions' => fn ($q) => $q->where('status', 'open')])
            ->get();

        $products = $restaurant->products()
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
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
            ->orderBy('sort_order')
            ->get();

        $orders = $restaurant->orders()
            ->where('order_type', 'dine_in')
            ->whereNotNull('table_id')
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready'])
            ->with(['table', 'items.product'])
            ->latest()
            ->limit(100)
            ->get();

        $reference = (string) Str::uuid();

        $request->session()->put(
            'dqwaiter.checkout.'.$reference,
            $link->id
        );

        return $this->screen(
            'stations.waiter',
            compact(
                'restaurant', 'link', 'kind', 'code',
                'tables', 'products', 'orders', 'reference'
            )
        );
    }

    public function order(
        Request $request,
        string $code,
        OrderService $service
    ) {
        [$restaurant, $link] = $this->authorized(
            $request, 'waiter', $code
        );

        $data = $request->validate([
            'table_id' => 'required|integer',
            'reference' => 'required|uuid',
            'items' => 'required|array|min:1|max:50',
            'items.*.product_id' => 'required|integer|min:1',
            'items.*.qty' => 'required|integer|min:1|max:50',
            'items.*.expected_unit_price_cents' =>
                'sometimes|required|integer|min:0|max:999999999999',
            'items.*.modifier_ids' => 'sometimes|array|max:50',
            'items.*.modifier_ids.*' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string|max:500',
        ]);

        abort_unless(
            $request->session()->get(
                'dqwaiter.checkout.'.$data['reference']
            ) === $link->id,
            403
        );

        $service->create(
            $restaurant,
            $data['table_id'],
            $data['items'],
            null,
            $data['reference'],
            $link->id,
            hash('sha256', $link->password_hash)
        );

        return back()->with('success', 'Order sent to kitchen.');
    }

    public function feed(Request $request, string $code)
    {
        [$restaurant] = $this->authorized(
            $request, 'kitchen', $code
        );

        $orders = $restaurant->orders()
            ->whereIn('status', [
                'pending', 'accepted', 'preparing', 'ready'
            ])
            ->with(['items.product', 'table'])
            ->oldest()
            ->get();

        return $this->screen(
            'stations.kitchen-feed',
            compact('restaurant', 'orders', 'code')
        );
    }

    public function transition(
        Request $request,
        string $kind,
        string $code,
        int $order
    ) {
        [$restaurant, $link] = $this->authorized(
            $request, $kind, $code
        );

        $data = $request->validate([
            'status' => 'required|in:accepted,preparing,ready,served',
        ]);

        DB::transaction(function () use (
            $restaurant, $link, $kind, $order, $data
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $currentLink = DB::table($this->table($kind))
                ->where('restaurant_id', $restaurant->id)
                ->where('is_active', true)
                ->where(fn ($q) => $q
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()))
                ->lockForUpdate()
                ->find($link->id);

            abort_unless(
                $currentLink &&
                hash_equals(
                    $link->password_hash,
                    $currentLink->password_hash
                ),
                403
            );

            $row = $restaurant->orders()
                ->when($kind === 'waiter', fn ($q) =>
                    $q->where('order_type', 'dine_in')
                      ->whereNotNull('table_id'))
                ->lockForUpdate()
                ->findOrFail($order);

            $allowed = $kind === 'kitchen'
                ? [
                    'pending' => 'accepted',
                    'accepted' => 'preparing',
                    'preparing' => 'ready',
                ]
                : ['ready' => 'served'];

            $next = $data['status'];
            $previous = $row->status;

            abort_unless(
                ($allowed[$previous] ?? null) === $next,
                422
            );

            $row->forceFill([
                'status' => $next,
                $next.'_at' => now(),
            ])->save();

            DB::table('qr_order_status_history')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $row->id,
                'from_status' => $previous,
                'to_status' => $next,
                'actor_type' => $kind,
                'reason' => 'Station #'.$link->id,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Order updated.');
    }



    public function resolveService(
        Request $request,
        string $code,
        int $serviceRequest,
        \App\Services\Restaurant\CustomerServiceRequestService $services
    ) {
        [$restaurant, $link] = $this->authorized(
            $request, 'waiter', $code
        );

        $services->resolve(
            $restaurant, $link, $serviceRequest
        );

        return response()->json(['success' => true]);
    }

    public function waiterFeed(Request $request, string $code)
    {
        [$restaurant, $link] = $this->authorized(
            $request, 'waiter', $code
        );

        $tables = $restaurant->tables()
            ->with(['sessions' => fn ($q) =>
                $q->where('status', 'open')])
            ->get()
            ->map(function ($table) {

                $reserved = $table->reserved_until &&
                    \Illuminate\Support\Carbon::parse(
                        $table->reserved_until
                    )->isFuture();

                $state = !$table->is_active
                    ? 'disabled'
                    : ($table->sessions->isNotEmpty()
                        ? 'occupied'
                        : ($reserved ? 'reserved' : 'available'));

                return [
                    'id' => $table->id,
                    'state' => $state,
                ];
            });

        $orders = $restaurant->orders()
            ->where('order_type', 'dine_in')
            ->whereNotNull('table_id')
            ->whereIn('status', [
                'pending', 'accepted', 'preparing', 'ready'
            ])
            ->with(['table', 'items.product'])
            ->latest()
            ->limit(100)
            ->get();

        $html = view(
            'stations.waiter-orders',
            compact('restaurant', 'orders', 'code')
        )->render();

        return response()->json([
            'tables' => $tables,
            
'orders_html' => $html,
            'services_html' => view(
                'stations.service-requests',
                [
                    'requests' => app(
                        \App\Services\Restaurant\CustomerServiceRequestService::class
                    )->pending($restaurant),
                    'code' => $code,
                ]
            )->render(),
            'ready_ids' => $orders
                ->where('status', 'ready')
                ->where('waiter_link_id', $link->id)
                ->pluck('id')
                ->values(),
        ])->header('Cache-Control', 'private, no-store')
          ->header('Referrer-Policy', 'no-referrer');
    }

    private function screen(string $view, array $data)
    {
        return response()->view($view, $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
