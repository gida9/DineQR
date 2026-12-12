<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class OperationsController extends Controller
{
    public function index(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $data = $request->validate([
            'status' => 'nullable|in:pending,accepted,preparing,ready,served,completed,cancelled',
            'source' => 'nullable|in:qr,waiter,cashier,drive_thru',
            'search' => 'nullable|string|max:80',
        ]);

        $orders = $restaurant->orders()
            ->with(['table', 'items'])
            ->when(
                $data['status'] ?? null,
                fn ($q, $value) =>
                    $q->where('status', $value)
            )
            ->when(
                $data['source'] ?? null,
                fn ($q, $value) =>
                    $q->where('source', $value)
            )
            ->when(
                $data['search'] ?? null,
                fn ($q, $value) =>
                    $q->where('code', 'like', '%'.$value.'%')
            )
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view(
            'operations.index',
            compact('restaurant', 'orders')
        );
    }

    private function reportRange(
        Request $request,
        QrRestaurant $restaurant
    ): array {
        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);

        $timezone = $restaurant->timezone ?: 'Asia/Riyadh';

        $today = \Carbon\CarbonImmutable::now($timezone);

        $from = $data['from']
            ?? $today->startOfMonth()->toDateString();

        $to = $data['to'] ?? $today->toDateString();

        if ($from > $to) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'to' => __('The end date must not be before the start date.'),
            ]);
        }

        $start = \Carbon\CarbonImmutable::parse(
            $from, $timezone
        )->startOfDay();

        $end = \Carbon\CarbonImmutable::parse(
            $to, $timezone
        )->addDay()->startOfDay();

        $storageTimezone = config('app.timezone', 'UTC');

        return [
            $from,
            $to,
            $start->setTimezone($storageTimezone),
            $end->setTimezone($storageTimezone),
        ];
    }

    public function reports(
        Request $request,
        QrRestaurant $restaurant
    ) {
        [$from, $to, $start, $end] =
            $this->reportRange($request, $restaurant);

        $orders = $restaurant->orders()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end);

        $count = (clone $orders)->count();

        $cancelled = (clone $orders)
            ->where('status', 'cancelled')
            ->count();

        $sales = (clone $orders)
            ->where('status', '!=', 'cancelled')
            ->selectRaw(
                'currency, SUM(total) AS gross_total,
                 SUM(paid_total) AS paid_total'
            )
            ->groupBy('currency')
            ->get();

        $payments = DB::table('qr_payments')
            ->where('restaurant_id', $restaurant->id)
            ->where('status', 'paid')
            ->where('paid_at', '>=', $start)
            ->where('paid_at', '<', $end)
            ->selectRaw(
                'currency, method,
                 SUM(amount - refunded_amount) AS total'
            )
            ->groupBy('currency', 'method')
            ->get();

        $products = DB::table('qr_order_items as i')
            ->join('qr_orders as o', function ($join) {
                $join->on('o.id', '=', 'i.qr_order_id')
                    ->on('o.restaurant_id', '=', 'i.restaurant_id');
            })
            ->where('i.restaurant_id', $restaurant->id)
            ->where('o.status', '!=', 'cancelled')
            ->where('o.created_at', '>=', $start)
            ->where('o.created_at', '<', $end)
            ->selectRaw('i.name, SUM(i.qty) AS quantity')
            ->groupBy('i.name')
            ->orderByDesc('quantity')
            ->limit(10)
            ->get();

        return view(
            'operations.reports',
            compact(
                'restaurant', 'from', 'to', 'count',
                'cancelled', 'sales', 'payments', 'products'
            )
        );
    }

    public function export(
        Request $request,
        QrRestaurant $restaurant
    ) {
        [$from, $to, $start, $end] =
            $this->reportRange($request, $restaurant);

        return response()->streamDownload(
            function () use ($restaurant, $start, $end) {
                $out = fopen('php://output', 'w');

                fputcsv($out, [
                    'Order', 'Date', 'Source', 'Status',
                    'Currency', 'Total', 'Paid'
                ], ',', '"', '');

                $safe = static function ($value) {
                    $value = (string) $value;

                    return preg_match(
                        '/^[\s]*[=+\-@]|^[\t\r\n]/u',
                        $value
                    ) ? "'".$value : $value;
                };

                foreach (
                    $restaurant->orders()
                        ->where('created_at', '>=', $start)
                        ->where('created_at', '<', $end)
                        ->orderBy('id')->cursor()
                    as $order
                ) {
                    fputcsv($out, array_map($safe, [
                        $order->code,
                        $order->created_at,
                        $order->source,
                        $order->status,
                        $order->currency,
                        $order->total,
                        $order->paid_total,
                    ]), ',', '"', '');
                }

                fclose($out);
            },
            'dineqr-orders-'.$from.'-'.$to.'.csv',
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }
}
