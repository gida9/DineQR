<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\QrRestaurant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BillingService
{
    public function cents($value): int
    {
        $parts = explode('.', (string) $value, 2);

        return ((int) $parts[0] * 100)
            + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    public function money(int $value): string
    {
        return intdiv($value, 100).'.'
            .str_pad(
                (string) ($value % 100),
                2, '0', STR_PAD_LEFT
            );
    }

    public function bill(
        QrRestaurant $restaurant,
        int $sessionId
    ): array {
        $session = $restaurant->sessions()
            ->with('table')
            ->findOrFail($sessionId);

        $orders = $restaurant->orders()
            ->where('session_id', $session->id)
            ->where('status', '!=', 'cancelled')
            ->with('items.product')
            ->orderBy('id')
            ->get();

        $currencies = $orders->pluck('currency')->unique();

        abort_if($currencies->count() > 1, 422,
            'Mixed currency bill requires review.');

        $currency = $currencies->first()
            ?: $restaurant->currency;

        $total = $orders->sum(
            fn ($order) => $this->cents($order->total)
        );

        $paid = $orders->sum(
            fn ($order) => $this->cents($order->paid_total)
        );

        $remaining = max(0, $total - $paid);

        $canSettle = $orders->isNotEmpty()
            && $orders->every(
                fn ($order) => in_array(
                    $order->status,
                    ['served', 'completed'],
                    true
                )
            );

        return compact(
            'session', 'orders', 'currency',
            'total', 'paid', 'remaining', 'canSettle'
        );
    }

    private function paymentRequestHash(array $data): string
    {
        $mode = (string) ($data['mode'] ?? '');

        $payload = [
            'method' => (string) ($data['method'] ?? ''),
            'mode' => $mode,
            'amount' => $mode === 'partial'
                ? $this->money($this->cents($data['amount'] ?? '0'))
                : null,
            'parts' => $mode === 'equal'
                ? (int) ($data['parts'] ?? 0)
                : null,
            'external_reference' => isset($data['external_reference'])
                && trim((string) $data['external_reference']) !== ''
                    ? trim((string) $data['external_reference'])
                    : null,
        ];

        // Preserve the original hash payload for all legacy payment modes.
        if ($mode === 'items') {
            $payload['items'] = collect($data['items'] ?? [])
                ->map(fn ($item) => [
                    'order_item_id' => (int) ($item['order_item_id'] ?? 0),
                    'quantity' => (int) ($item['quantity'] ?? 0),
                ])
                ->sortBy('order_item_id')
                ->values()
                ->all();
        }

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES));
    }

    public function payment(
        QrRestaurant $restaurant,
        int $sessionId,
        array $data,
        int $userId,
        ?int $shareId = null
    ): void {
        DB::transaction(function () use (
            $restaurant, $sessionId, $data, $userId, $shareId
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $membership = DB::table('qr_restaurant_users')
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->first();

            $role = \App\Enums\RestaurantRole::tryFrom(
                $membership?->role ?? ''
            );

            abort_unless(
                $role?->allows('payments.manage'),
                403
            );

            $session = $restaurant->sessions()
                ->findOrFail($sessionId);

            $restaurant->tables()
                ->lockForUpdate()
                ->findOrFail($session->table_id);

            $session = $restaurant->sessions()
                ->lockForUpdate()
                ->findOrFail($sessionId);

            $shares = DB::table('qr_table_bill_shares')
                ->where('restaurant_id', $restaurant->id)->where('session_id', $sessionId);
            $share = null;
            if ($shareId !== null) {
                $share = (clone $shares)->where('id', $shareId)->lockForUpdate()->first();
                abort_unless($share, 404);
                $data['reference'] = $share->reference;
                $data['mode'] = 'partial';
                $data['amount'] = $this->money((int) $share->amount_cents);
            }
            $prefix = 'dq:'.$data['reference'].':';
            $requestHash = $this->paymentRequestHash($data);

            $orderIds = $restaurant->orders()
                ->where('session_id', $sessionId)
                ->pluck('id');

            $previous = DB::table('qr_payments')
                ->where('restaurant_id', $restaurant->id)
                ->whereIn('order_id', $orderIds)
                ->where('idempotency_key', 'like', $prefix.'%')
                ->get();

            if ($previous->isNotEmpty()) {
                $storedHashes = $previous->pluck('request_hash')
                    ->filter()
                    ->unique()
                    ->values();

                // Legacy rows predate request fingerprints. They remain safe to
                // replay as no-ops, but a newly fingerprinted request must never
                // be treated as equivalent to a different stored payload.
                abort_if(
                    $storedHashes->count() > 1
                    || ($storedHashes->isNotEmpty()
                        && $storedHashes->first() !== $requestHash)
                    || $previous->pluck('method')->unique()->count() > 1,
                    409,
                    'Payment reference was already used with a different payload.'
                );

                if ($storedHashes->isEmpty()) {
                    $legacyExternalReferences = $previous->pluck('reference')
                        ->unique();
                    $legacyAmount = $previous->sum(
                        fn ($payment) => $this->cents($payment->amount)
                    );

                    $legacyAmountChanged = $data['mode'] === 'partial'
                        && $legacyAmount !== $this->cents($data['amount'] ?? '0');

                    abort_if(
                        $legacyExternalReferences->count() > 1
                        || (string) $legacyExternalReferences->first()
                            !== (string) ($data['external_reference'] ?? '')
                        || $legacyAmountChanged,
                        409,
                        'Payment reference was already used with a different payload.'
                    );
                }

                return;
            }

            abort_if(
                $share && $share->paid_at,
                409,
                'This bill share has already been paid.'
            );

            abort_unless($session->status === 'open', 422,
                'Table session is closed.');
            abort_if($shareId === null && $shares->exists(), 422,
                'Use the saved bill shares.');
            abort_if($data['mode'] === 'equal', 422, 'Create fixed shares first.');

            abort_unless(
                in_array($data['method'], ['cash', 'card'], true),
                422
            );

            $orders = $restaurant->orders()
                ->where('session_id', $sessionId)
                ->where('status', '!=', 'cancelled')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            abort_if($orders->isEmpty(), 422);

            abort_if(
                $orders->pluck('currency')->unique()->count() > 1,
                422,
                'Mixed currency bill.'
            );

            abort_unless(
                $orders->every(fn ($order) =>
                    in_array(
                        $order->status,
                        ['served', 'completed'],
                        true
                    )),
                422,
                'All orders must be served before settlement.'
            );

            $remaining = $orders->sum(
                fn ($order) => max(
                    0,
                    $this->cents($order->total)
                    - $this->cents($order->paid_total)
                )
            );

            if ($data['mode'] === 'items') {
                abort_unless($shareId === null, 422,
                    'Item payments cannot be combined with fixed shares.');

                abort_if(
                    DB::table('qr_table_bill_shares')
                        ->where('restaurant_id', $restaurant->id)
                        ->where('session_id', $sessionId)
                        ->exists(),
                    422,
                    'Cancel fixed shares before paying selected items.'
                );

                $requestedItems = collect($data['items'] ?? [])
                    ->keyBy(fn ($item) => (int) $item['order_item_id']);

                abort_if($requestedItems->isEmpty(), 422,
                    'Select at least one item.');

                $orderIds = $orders->pluck('id')->all();

                $allItems = DB::table('qr_order_items')
                    ->where('restaurant_id', $restaurant->id)
                    ->whereIn('qr_order_id', $orderIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $selectedItems = $allItems->whereIn(
                    'id',
                    $requestedItems->keys()->all()
                )->keyBy('id');

                abort_unless(
                    $selectedItems->count() === $requestedItems->count(),
                    422,
                    'One or more selected items do not belong to this table session.'
                );

                $ordersById = $orders->keyBy('id');
                $itemsByOrder = $allItems->groupBy('qr_order_id');

                $selectedIds = $selectedItems->keys()->all();

                $usedUnits = DB::table('qr_payment_item_allocations')
                    ->whereIn('order_item_id', $selectedIds)
                    ->whereNotNull('unit_number')
                    ->get(['order_item_id', 'unit_number'])
                    ->groupBy('order_item_id')
                    ->map(fn ($rows) => $rows->pluck('unit_number')
                        ->map(fn ($number) => (int) $number)->all());

                $allocationsByOrder = [];
                $amountByOrder = [];

                foreach ($requestedItems as $itemId => $requestItem) {
                    $item = $selectedItems->get((int) $itemId);
                    $quantity = (int) $requestItem['quantity'];

                    abort_unless(
                        $quantity >= 1 && $quantity <= (int) $item->qty,
                        422,
                        'Selected quantity is not valid.'
                    );

                    $used = $usedUnits->get($item->id, []);
                    $availableUnits = array_values(array_diff(
                        range(1, (int) $item->qty),
                        $used
                    ));

                    abort_if(
                        count($availableUnits) < $quantity,
                        422,
                        'One or more selected item units have already been paid.'
                    );

                    $unitPrice = $this->cents($item->price);
                    $orderId = (int) $item->qr_order_id;

                    for ($i = 0; $i < $quantity; $i++) {
                        $allocationsByOrder[$orderId][] = [
                            'order_item_id' => (int) $item->id,
                            'unit_number' => (int) $availableUnits[$i],
                            'quantity' => 1,
                            'amount_cents' => $unitPrice,
                        ];
                    }

                    $amountByOrder[$orderId] =
                        ($amountByOrder[$orderId] ?? 0)
                        + ($unitPrice * $quantity);
                }

                foreach ($amountByOrder as $orderId => $orderAmount) {
                    $order = $ordersById->get($orderId);

                    // Only validate orders that actually contain selected items.
                    $itemsTotal = ($itemsByOrder->get($orderId) ?? collect())
                        ->sum(fn ($item) => $this->cents($item->subtotal));

                    abort_if(
                        $itemsTotal !== $this->cents($order->total),
                        422,
                        'Item payment is unavailable because this order total includes an unallocated adjustment.'
                    );

                    // A previous ordinary payment has no reliable item-level
                    // allocation, so do not guess which units it covered.
                    $hasUnallocatedPayment = DB::table('qr_payments as qp')
                        ->where('qp.order_id', $orderId)
                        ->where('qp.status', 'paid')
                        ->whereNotExists(function ($query) {
                            $query->select(DB::raw(1))
                                ->from('qr_payment_item_allocations as qpia')
                                ->whereColumn('qpia.payment_id', 'qp.id');
                        })
                        ->exists();

                    abort_if(
                        $hasUnallocatedPayment,
                        422,
                        'Item payment is unavailable because this order already has a payment that was not allocated to specific items.'
                    );

                    $orderTotal = $this->cents($order->total);
                    $orderPaid = $this->cents($order->paid_total);
                    $orderRemaining = max(0, $orderTotal - $orderPaid);

                    abort_if(
                        $orderAmount <= 0 || $orderAmount > $orderRemaining,
                        422,
                        'Selected items exceed the remaining order balance.'
                    );
                }

                foreach ($amountByOrder as $orderId => $orderAmount) {
                    $order = $ordersById->get($orderId);

                    $paymentId = DB::table('qr_payments')->insertGetId([
                        'restaurant_id' => $restaurant->id,
                        'order_id' => $orderId,
                        'public_id' => (string) Str::uuid(),
                        'idempotency_key' => $prefix.$orderId,
                        'request_hash' => $requestHash,
                        'method' => $data['method'],
                        'reference' => $data['external_reference'] ?? null,
                        'currency' => $order->currency,
                        'amount' => $this->money($orderAmount),
                        'refunded_amount' => '0.00',
                        'status' => 'paid',
                        'paid_at' => now(),
                        'recorded_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $now = now();
                    $allocationRows = [];

                    foreach ($allocationsByOrder[$orderId] as $allocation) {
                        $allocationRows[] = [
                            'restaurant_id' => $restaurant->id,
                            'payment_id' => $paymentId,
                            'order_id' => $orderId,
                            'order_item_id' => $allocation['order_item_id'],
                            'unit_number' => $allocation['unit_number'],
                            'quantity' => 1,
                            'amount_cents' => $allocation['amount_cents'],
                            'allocation_type' => 'item',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    DB::table('qr_payment_item_allocations')
                        ->insert($allocationRows);

                    $newPaid = $this->cents($order->paid_total)
                        + $orderAmount;
                    $fullyPaid = $newPaid === $this->cents($order->total);

                    $order->forceFill([
                        'paid_total' => $this->money($newPaid),
                        'payment_status' => $fullyPaid ? 'paid' : 'partial',
                        'paid_at' => $fullyPaid ? now() : null,
                    ])->save();
                }
            } else {
                $amount = match($data['mode']) {
                    'full' => $remaining,
                    'equal' => intdiv(
                        $remaining + (int) $data['parts'] - 1,
                        (int) $data['parts']
                    ),
                    'partial' => $this->cents($data['amount']),
                    default => 0,
                };

                abort_unless(
                    $amount > 0 && $amount <= $remaining,
                    422,
                    'Invalid payment amount.'
                );

                $left = $amount;

                foreach ($orders as $order) {
                    if ($left === 0) break;

                    $total = $this->cents($order->total);
                    $paid = $this->cents($order->paid_total);

                    abort_if($paid > $total, 422,
                        'Order balance requires review.');

                    $allocation = min($left, $total - $paid);

                    if ($allocation <= 0) continue;

                    DB::table('qr_payments')->insert([
                        'restaurant_id' => $restaurant->id,
                        'order_id' => $order->id,
                        'public_id' => (string) Str::uuid(),
                        'idempotency_key' => $prefix.$order->id,
                        'request_hash' => $requestHash,
                        'method' => $data['method'],
                        'reference' => $data['external_reference'] ?? null,
                        'currency' => $order->currency,
                        'amount' => $this->money($allocation),
                        'refunded_amount' => '0.00',
                        'status' => 'paid',
                        'paid_at' => now(),
                        'recorded_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $newPaid = $paid + $allocation;
                    $fullyPaid = $newPaid === $total;

                    $order->forceFill([
                        'paid_total' => $this->money($newPaid),
                        'payment_status' => $fullyPaid
                            ? 'paid' : 'partial',
                        'paid_at' => $fullyPaid ? now() : null,
                    ])->save();

                    $left -= $allocation;
                }

                abort_unless($left === 0, 422);
            }

            if ($share) {
                (clone $shares)->where('id', $share->id)->update([
                    'paid_at' => now(), 'updated_at' => now(),
                ]);
            }

        }, 3);
    }

    public function close(
        QrRestaurant $restaurant,
        int $sessionId,
        int $userId
    ): void {
        DB::transaction(function () use (
            $restaurant, $sessionId, $userId
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $membership = DB::table('qr_restaurant_users')
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->first();

            $role = \App\Enums\RestaurantRole::tryFrom(
                $membership?->role ?? ''
            );

            abort_unless(
                $role?->allows('payments.manage'),
                403
            );

            $session = $restaurant->sessions()
                ->findOrFail($sessionId);

            $restaurant->tables()
                ->lockForUpdate()
                ->findOrFail($session->table_id);

            $session = $restaurant->sessions()
                ->lockForUpdate()
                ->findOrFail($sessionId);

            if ($session->status === 'closed') {
                return;
            }

            abort_unless($session->status === 'open', 422);

            $orders = $restaurant->orders()
                ->where('session_id', $sessionId)
                ->where('status', '!=', 'cancelled')
                ->lockForUpdate()
                ->get();

            foreach ($orders as $order) {
                abort_unless(
                    in_array(
                        $order->status,
                        ['served', 'completed'],
                        true
                    ),
                    422,
                    'Unserved orders exist.'
                );

                abort_unless(
                    $this->cents($order->total)
                    === $this->cents($order->paid_total),
                    422,
                    'Unpaid orders exist.'
                );
            }

            foreach ($orders as $order) {
                if ($order->status === 'completed') continue;

                DB::table('qr_order_status_history')->insert([
                    'restaurant_id' => $restaurant->id,
                    'order_id' => $order->id,
                    'user_id' => $userId,
                    'from_status' => $order->status,
                    'to_status' => 'completed',
                    'actor_type' => 'cashier',
                    'created_at' => now(),
                ]);

                $order->forceFill([
                    'status' => 'completed',
                    'completed_at' => now(),
                ])->save();
            }

            $session->forceFill([
                'status' => 'closed',
                'closed_at' => now(),
            ])->save();

        }, 3);
    }
}
