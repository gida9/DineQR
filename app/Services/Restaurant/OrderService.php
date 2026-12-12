<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrOrder;
use App\Models\Restaurant\QrRestaurantUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class OrderService
{
    public function create(
        QrRestaurant $restaurant,
        int $tableId,
        array $items,
        ?int $tokenId,
        string $reference,
        ?int $waiterId = null,
        ?string $waiterProof = null,
        ?User $employee = null
    ): QrOrder {
        // An order has exactly one origin: QR token, station link or employee.
        abort_if(
            $employee !== null && ($waiterId !== null || $tokenId !== null),
            422
        );

        return DB::transaction(function () use (
            $restaurant, $tableId, $items, $tokenId, $reference, $waiterId, $waiterProof, $employee
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless(
                $restaurant->is_active &&
                $restaurant->menu_published,
                404
            );

            $table = $restaurant->tables()
                ->lockForUpdate()
                ->findOrFail($tableId);

            abort_unless($table->is_active, 404);

            abort_if(
                $table->reserved_until &&
                \Illuminate\Support\Carbon::parse(
                    $table->reserved_until
                )->isFuture(),
                422,
                'Table is reserved. Contact restaurant staff.'
            );


            $token = null;
            $waiter = null;

            if ($employee !== null) {
                // Re-check the membership inside the transaction so a role
                // revoked mid-request cannot still place an order.
                QrRestaurantUser::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('user_id', $employee->id)
                    ->lockForUpdate()
                    ->first();

                app(RestaurantContext::class)->authorize(
                    $employee,
                    $restaurant,
                    'orders.create'
                );
            } elseif ($waiterId !== null) {
                $waiter = DB::table('qr_waiter_links')
                    ->where('restaurant_id', $restaurant->id)
                    ->where('is_active', true)
                    ->where(fn ($q) => $q
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now()))
                    ->lockForUpdate()
                    ->find($waiterId);

                abort_unless(
                    $waiter && $waiterProof &&
                    hash_equals(
                        hash('sha256', $waiter->password_hash),
                        $waiterProof
                    ),
                    403
                );
            } else {
                $token = $restaurant->tokens()
                    ->where('table_id', $tableId)
                    ->where('type', 'dine_in')
                    ->where('is_active', true)
                    ->where(fn ($q) => $q
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now()))
                    ->findOrFail($tokenId);
            }

            // public_id is unique across all orders, so look it up on its own.
            // An exact replay returns the original order; the same reference
            // reused for a different table or origin (e.g. a form restored by
            // the browser's Back button) is refused instead of hitting the
            // unique index with a server error.
            $existing = QrOrder::query()
                ->where('public_id', $reference)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $same = fn ($stored, $given) => $stored === null
                    ? $given === null
                    : $given !== null && (int) $stored === (int) $given;

                if (
                    $same($existing->restaurant_id, $restaurant->id) &&
                    $same($existing->table_id, $tableId) &&
                    $same($existing->token_id, $token?->id) &&
                    $same($existing->waiter_link_id, $waiter?->id) &&
                    $same($existing->created_by_user_id, $employee?->id)
                ) {
                    return $existing;
                }

                throw ValidationException::withMessages([
                    'items' => __('This order was already sent. Reload the page to start a new order.'),
                ]);
            }

            $rows = [];
            $total = 0;

            foreach ($items as $item) {
                $qty = (int) $item['qty'];

                if ($qty === 0) {
                    continue;
                }

                abort_unless($qty >= 1 && $qty <= 50, 422);

                $product = $restaurant->products()
                    ->where('is_active', true)
                    ->whereHas('category', fn ($q) =>
                        $q->where('is_active', true))
                    ->lockForUpdate()
                    ->find($item['product_id']);

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => 'A selected product is unavailable.',
                    ]);
                }

                $pricing = app(ModifierPricingService::class)->calculate(
                    $restaurant,
                    $product,
                    $item['modifier_ids'] ?? []
                );

                $price = $pricing['unit_price_cents'];

                if (
                    isset($item['expected_unit_price_cents']) &&
                    (int) $item['expected_unit_price_cents'] !== $price
                ) {
                    throw ValidationException::withMessages([
                        'items' => __(
                            'Prices have changed. Please review your cart and try again.'
                        ),
                    ]);
                }

                $subtotal = $price * $qty;
                $total += $subtotal;

                $rows[] = [
                    'restaurant_id' => $restaurant->id,
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'name_ar' => $product->name_ar,
                    'qty' => $qty,
                    'price' => $this->money($price),
                    'base_price_cents' => $pricing['base_price_cents'],
                    'modifier_total_cents' => $pricing['modifier_total_cents'],
                    'modifier_snapshot' => json_encode(
                        $pricing['modifier_snapshot'],
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                    ),
                    'subtotal' => $this->money($subtotal),
                    'notes' => $item['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (!$rows || $total > 999999999999) {
                throw ValidationException::withMessages([
                    'items' => 'Please select valid products.',
                ]);
            }

            $session = DB::table('qr_table_sessions')
                ->where('restaurant_id', $restaurant->id)
                ->where('table_id', $tableId)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            $sessionId = $session?->id;
            abort_if($sessionId && DB::table('qr_table_bill_shares')
                ->where('restaurant_id', $restaurant->id)
                ->where('session_id', $sessionId)->exists(), 422,
                'This table bill is being settled. Ask the cashier.');

            if (!$sessionId) {
                $sessionId = DB::table('qr_table_sessions')
                    ->insertGetId([
                        'restaurant_id' => $restaurant->id,
                        'table_id' => $tableId,
                        'session_key' => (string) Str::uuid(),
                        'status' => 'open',
                        'guest_count' => 1,
                        'opened_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            $order = new QrOrder();

            $order->forceFill([
                'restaurant_id' => $restaurant->id,
                'table_id' => $tableId,
                'session_id' => $sessionId,
                'token_id' => $token?->id,
                'waiter_link_id' => $waiter?->id,
                'created_by_user_id' => $employee?->id,
                'waiter_name' => $waiter?->name ?? $employee?->name,
                'public_id' => $reference,
                'code' => 'DQ-'.Str::upper(Str::random(12)),
                'source' => ($waiter || $employee) ? 'waiter' : 'qr',
                'order_type' => 'dine_in',
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'currency' => $restaurant->currency,
                'subtotal' => $this->money($total),
                'total' => $this->money($total),
            ])->save();

            foreach ($rows as &$row) {
                $row['qr_order_id'] = $order->id;
            }

            unset($row);

            DB::table('qr_order_items')->insert($rows);

            DB::table('qr_order_status_history')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $order->id,
                'to_status' => 'pending',
                'actor_type' => ($waiter || $employee) ? 'waiter' : 'qr',
                'user_id' => $employee?->id,
                'created_at' => now(),
            ]);

            return $order;
        });
    }


    public function driveThru(
        QrRestaurant $restaurant,
        string $token,
        array $data
    ): QrOrder {
        return DB::transaction(function () use (
            $restaurant, $token, $data
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless(
                $restaurant->is_active &&
                $restaurant->menu_published,
                404
            );

            $access = DB::table('qr_drive_thru_tokens')
                ->where('restaurant_id', $restaurant->id)
                ->where('token', $token)
                ->where('is_active', true)
                ->where(fn ($q) => $q
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()))
                ->lockForUpdate()
                ->first();

            abort_unless($access, 404);

            $existing = $restaurant->orders()
                ->where('public_id', $data['reference'])
                ->where('source', 'drive_thru')
                ->first();

            if ($existing) {
                return $existing;
            }

            $rows = [];
            $total = 0;

            foreach ($data['items'] as $item) {
                $qty = (int) $item['qty'];

                abort_unless($qty >= 1 && $qty <= 50, 422);

                $product = $restaurant->products()
                    ->where('is_active', true)
                    ->whereHas('category', fn ($q) =>
                        $q->where('is_active', true))
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);

                $pricing = app(ModifierPricingService::class)->calculate(
                    $restaurant,
                    $product,
                    $item['modifier_ids'] ?? []
                );

                $price = $pricing['unit_price_cents'];

                if (
                    isset($item['expected_unit_price_cents']) &&
                    (int) $item['expected_unit_price_cents'] !== $price
                ) {
                    throw ValidationException::withMessages([
                        'items' => __(
                            'Prices have changed. Please review your cart and try again.'
                        ),
                    ]);
                }

                $subtotal = $price * $qty;
                $total += $subtotal;

                $rows[] = [
                    'restaurant_id' => $restaurant->id,
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'name_ar' => $product->name_ar,
                    'qty' => $qty,
                    'price' => $this->money($price),
                    'base_price_cents' => $pricing['base_price_cents'],
                    'modifier_total_cents' => $pricing['modifier_total_cents'],
                    'modifier_snapshot' => json_encode(
                        $pricing['modifier_snapshot'],
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                    ),
                    'subtotal' => $this->money($subtotal),
                    'notes' => $item['notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            abort_if(
                !$rows || $total > 999999999999,
                422,
                'Invalid order.'
            );

            $order = new QrOrder();

            $order->forceFill([
                'restaurant_id' => $restaurant->id,
                'public_id' => $data['reference'],
                'code' => 'DT-'.Str::upper(Str::random(12)),
                'source' => 'drive_thru',
                'order_type' => 'drive_thru',
                'table_id' => null,
                'session_id' => null,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'currency' => $restaurant->currency,
                'car_type' => $data['car_type'],
                'car_color' => $data['car_color'],
                'notes' => $data['vehicle_reference'] ?? null,
                'subtotal' => $this->money($total),
                'total' => $this->money($total),
            ])->save();

            foreach ($rows as &$row) {
                $row['qr_order_id'] = $order->id;
            }

            unset($row);

            DB::table('qr_order_items')->insert($rows);

            DB::table('qr_order_status_history')->insert([
                'restaurant_id' => $restaurant->id,
                'order_id' => $order->id,
                'to_status' => 'pending',
                'actor_type' => 'drive_thru',
                'created_at' => now(),
            ]);

            return $order;
        }, 3);
    }

    private function money(int $cents): string
    {
        return intdiv($cents, 100).'.'
            .str_pad(
                (string) ($cents % 100),
                2, '0', STR_PAD_LEFT
            );
    }
}
