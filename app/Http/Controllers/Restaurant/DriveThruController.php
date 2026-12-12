<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

final class DriveThruController extends Controller
{
    private function access(string $token): array
    {
        $link = DB::table('qr_drive_thru_tokens')
            ->where('token', $token)
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->first();

        abort_unless($link, 404);

        $restaurant = QrRestaurant::query()
            ->where('is_active', true)
            ->where('menu_published', true)
            ->with('themeSetting')
            ->findOrFail($link->restaurant_id);

        return [$restaurant, $link];
    }

    public function index(QrRestaurant $restaurant)
    {
        $links = DB::table('qr_drive_thru_tokens')
            ->where('restaurant_id', $restaurant->id)
            ->latest()
            ->get();

        $query = $restaurant->orders()
            ->where('source', 'drive_thru');

        $counts = [
            'New orders' => (clone $query)
                ->where('status', 'pending')->count(),

            'Preparing' => (clone $query)
                ->whereIn('status', ['accepted', 'preparing'])->count(),

            'Ready' => (clone $query)
                ->where('status', 'ready')->count(),
        ];

        $orders = $query
            ->with('items')
            ->latest()
            ->paginate(30);

        return response()->view(
            'drive-thru.index',
            compact('restaurant', 'links', 'orders', 'counts')
        )->header('Cache-Control', 'private, no-store');
    }

    public function generate(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $data = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        DB::table('qr_drive_thru_tokens')->insert([
            'restaurant_id' => $restaurant->id,
            'name' => $data['name'],
            'token' => Str::random(64),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Drive-Thru QR created.');
    }

    public function disable(
        QrRestaurant $restaurant,
        int $link
    ) {
        $query = DB::table('qr_drive_thru_tokens')
            ->where('restaurant_id', $restaurant->id)
            ->where('id', $link);

        abort_unless($query->exists(), 404);

        $query->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Access disabled.');
    }

    public function qr(
        Request $request,
        QrRestaurant $restaurant,
        int $link
    ) {
        $row = DB::table('qr_drive_thru_tokens')
            ->where('restaurant_id', $restaurant->id)
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->find($link);

        abort_unless($row, 404);

        $url = rtrim(config('app.url'), '/')
            .route('drive-thru.menu', $row->token, false);

        $qr = (new SvgWriter())->write(
            new QrCode(data: $url, size: 360, margin: 20)
        );

        return response($qr->getString())
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'private, no-store')
            ->header(
                'Content-Disposition',
                ($request->boolean('download')
                    ? 'attachment' : 'inline')
                .'; filename="drive-thru-qr.svg"'
            );
    }

    public function menu(Request $request, string $token)
    {
        [$restaurant, $link] = $this->access($token);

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
            'dqdrive.checkout.'.$reference,
            $link->id
        );

        return response()->view(
            'drive-thru.menu',
            compact(
                'restaurant', 'categories',
                'reference', 'token'
            )
        )->header('Cache-Control', 'private, no-store')
         ->header('Referrer-Policy', 'no-referrer');
    }

    public function order(
        Request $request,
        string $token,
        OrderService $service
    ) {
        [$restaurant, $link] = $this->access($token);

        $data = $request->validate([
            'reference' => 'required|uuid',
            'car_type' => 'required|string|max:80',
            'car_color' => 'required|string|max:50',
            'vehicle_reference' => 'nullable|string|max:30',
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
                'dqdrive.checkout.'.$data['reference']
            ) === $link->id,
            403
        );

        $order = $service->driveThru(
            $restaurant, $token, $data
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

    public function collect(
        Request $request,
        QrRestaurant $restaurant,
        int $order
    ) {
        DB::transaction(function () use (
            $restaurant, $order, $request
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $row = $restaurant->orders()
                ->where('source', 'drive_thru')
                ->lockForUpdate()
                ->findOrFail($order);

            abort_unless($row->status === 'ready', 422);

            $row->forceFill([
                'status' => 'served',
                'served_at' => now(),
            ])->save();

            DB::table('qr_order_status_history')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $row->id,
                'user_id' => $request->user()->id,
                'from_status' => 'ready',
                'to_status' => 'served',
                'actor_type' => 'staff',
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Order handed to customer.');
    }
}
