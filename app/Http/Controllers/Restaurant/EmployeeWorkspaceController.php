<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\CustomerServiceRequestService;
use App\Services\Restaurant\EmployeeOrderStatusService;
use App\Services\Restaurant\OrderService;
use App\Services\Restaurant\WorkspaceBoardService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Kitchen and waiter screens for signed-in employees.
 *
 * Every route is guarded by EnsureRestaurantPermission; the services
 * re-check membership and permission inside their transactions.
 * The station-code screens in StationController are unchanged.
 */
final class EmployeeWorkspaceController extends Controller
{
    public function __construct(
        private readonly WorkspaceBoardService $board
    ) {
    }

    // ----- Kitchen ---------------------------------------------------------

    public function kitchen(Request $request, QrRestaurant $restaurant)
    {
        $restaurant->loadMissing('themeSetting');

        return $this->screen('stations.kitchen', [
            ...$this->employeeView($request, $restaurant, 'kitchen'),
            'feedUrl' => route('restaurants.work.kitchen.feed', $restaurant),
        ]);
    }

    public function kitchenFeed(Request $request, QrRestaurant $restaurant)
    {
        $orders = $this->board->kitchenOrders($restaurant);

        $transitionUrl = fn ($order) => route(
            'restaurants.work.kitchen.status',
            [$restaurant, $order->id]
        );

        return $this->screen(
            'stations.kitchen-feed',
            compact('restaurant', 'orders', 'transitionUrl')
        );
    }

    public function kitchenStatus(
        Request $request,
        QrRestaurant $restaurant,
        int $order,
        EmployeeOrderStatusService $status
    ) {
        $data = $request->validate([
            'status' => 'required|in:accepted,preparing,ready',
        ]);

        $updated = $status->transition(
            $restaurant,
            $request->user(),
            'kitchen',
            $order,
            $data['status']
        );

        return $this->updated($request, $restaurant, 'kitchen', $updated->status);
    }

    // ----- Waiter ----------------------------------------------------------

    public function waiter(Request $request, QrRestaurant $restaurant)
    {
        $restaurant->loadMissing('themeSetting');

        $user = $request->user();

        $reference = (string) Str::uuid();

        $request->session()->put(
            $this->checkoutKey($reference),
            $this->checkoutGrant($restaurant, $user->id)
        );

        $tables = $this->board->waiterTables($restaurant);
        $products = $this->board->waiterProducts($restaurant);
        $orders = $this->board->waiterOrders($restaurant, $user->id);

        return $this->screen('stations.waiter', [
            ...$this->employeeView($request, $restaurant, 'waiter'),
            ...compact('tables', 'products', 'orders', 'reference'),
            ...$this->waiterUrls($restaurant),
        ]);
    }

    public function waiterFeed(
        Request $request,
        QrRestaurant $restaurant,
        CustomerServiceRequestService $services
    ) {
        $user = $request->user();

        $orders = $this->board->waiterOrders($restaurant, $user->id);
        $urls = $this->waiterUrls($restaurant);

        return response()->json([
            'tables' => $this->board->tableStates($restaurant),
            'orders_html' => view('stations.waiter-orders', [
                'restaurant' => $restaurant,
                'orders' => $orders,
                'transitionUrl' => $urls['transitionUrl'],
            ])->render(),
            'services_html' => view('stations.service-requests', [
                'requests' => $services->pending($restaurant),
                'resolveUrl' => $urls['resolveUrl'],
            ])->render(),
            'ready_ids' => $orders
                ->where('status', 'ready')
                ->pluck('id')
                ->values(),
        ])->header('Cache-Control', 'private, no-store')
          ->header('Referrer-Policy', 'no-referrer');
    }

    public function waiterOrder(
        Request $request,
        QrRestaurant $restaurant,
        OrderService $service
    ) {
        $data = $request->validate([
            'table_id' => 'required|integer|min:1',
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

        $user = $request->user();

        // The reference must have been issued to this employee for this
        // restaurant by the waiter screen; it doubles as the idempotency key.
        abort_unless(
            $request->session()->get($this->checkoutKey($data['reference']))
                === $this->checkoutGrant($restaurant, $user->id),
            403
        );

        // Table, products and modifiers are all re-validated against this
        // restaurant inside OrderService.
        $service->create(
            $restaurant,
            (int) $data['table_id'],
            $data['items'],
            null,
            $data['reference'],
            null,
            null,
            $user
        );

        // Explicit target: back() would follow the session's previous URL,
        // which the live feed polling overwrites with the JSON feed.
        return redirect()
            ->route('restaurants.work.waiter', $restaurant)
            ->with('success', __('Order sent to kitchen.'));
    }

    public function waiterStatus(
        Request $request,
        QrRestaurant $restaurant,
        int $order,
        EmployeeOrderStatusService $status
    ) {
        $data = $request->validate([
            'status' => 'required|in:served',
        ]);

        $updated = $status->transition(
            $restaurant,
            $request->user(),
            'waiter',
            $order,
            $data['status']
        );

        return $this->updated($request, $restaurant, 'waiter', $updated->status);
    }

    public function resolveService(
        Request $request,
        QrRestaurant $restaurant,
        int $serviceRequest,
        CustomerServiceRequestService $services
    ) {
        $services->resolveByEmployee(
            $restaurant,
            $request->user(),
            $serviceRequest
        );

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->route('restaurants.work.waiter', $restaurant)
            ->with('success', __('Request resolved.'));
    }

    // ----- Cashier ---------------------------------------------------------

    public function cashier(QrRestaurant $restaurant)
    {
        return redirect()->route('restaurants.billing.index', $restaurant);
    }

    // ----- Helpers ---------------------------------------------------------

    private function employeeView(
        Request $request,
        QrRestaurant $restaurant,
        string $kind
    ): array {
        return [
            'restaurant' => $restaurant,
            'kind' => $kind,
            'employee' => $request->user(),
            'membership' => $request->attributes->get('restaurant_membership'),
        ];
    }

    private function waiterUrls(QrRestaurant $restaurant): array
    {
        return [
            'orderUrl' => route('restaurants.work.waiter.orders', $restaurant),
            'feedUrl' => route('restaurants.work.waiter.feed', $restaurant),
            'transitionUrl' => fn ($order) => route(
                'restaurants.work.waiter.status',
                [$restaurant, $order->id]
            ),
            'resolveUrl' => fn ($item) => route(
                'restaurants.work.waiter.services.resolve',
                [$restaurant, $item->id]
            ),
        ];
    }

    private function checkoutKey(string $reference): string
    {
        return 'dqwork.checkout.'.$reference;
    }

    private function checkoutGrant(QrRestaurant $restaurant, int $userId): string
    {
        return $restaurant->id.':'.$userId;
    }

    private function updated(
        Request $request,
        QrRestaurant $restaurant,
        string $workspace,
        string $status
    ) {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $status,
            ]);
        }

        return redirect()
            ->route('restaurants.work.'.$workspace, $restaurant)
            ->with('success', __('Order updated.'));
    }

    private function screen(string $view, array $data)
    {
        return response()->view($view, $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
