<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SecureTableBillingTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(string $role = 'owner'): array
    {
        $user = User::factory()->create();

        $slug = Str::random(20);

        $restaurant = DB::table('qr_restaurants')
            ->insertGetId([
                'name' => 'Test Restaurant',
                'slug' => $slug,
                'currency' => 'SAR',
                'timezone' => 'Asia/Riyadh',
                'locale' => 'en',
                'is_active' => true,
                'menu_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $restaurant,
            'user_id' => $user->id,
            'role' => $role,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $table = DB::table('qr_tables')->insertGetId([
            'restaurant_id' => $restaurant,
            'name' => 'Table 04',
            'code' => 'T04',
            'capacity' => 4,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $session = DB::table('qr_table_sessions')
            ->insertGetId([
                'restaurant_id' => $restaurant,
                'table_id' => $table,
                'session_key' => (string) Str::uuid(),
                'status' => 'open',
                'guest_count' => 4,
                'opened_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $orders = [];

        foreach (['qr' => '40.00', 'waiter' => '60.00'] as $source => $total) {
            $orders[] = DB::table('qr_orders')->insertGetId([
                'restaurant_id' => $restaurant,
                'table_id' => $table,
                'session_id' => $session,
                'public_id' => (string) Str::uuid(),
                'code' => 'TEST-'.Str::random(12),
                'source' => $source,
                'order_type' => 'dine_in',
                'status' => 'served',
                'payment_status' => 'unpaid',
                'currency' => 'SAR',
                'subtotal' => $total,
                'total' => $total,
                'paid_total' => '0.00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return compact(
            'user', 'restaurant', 'slug',
            'table', 'session', 'orders'
        );
    }

    private function orderItem(
        array $f,
        int $orderId,
        int $quantity = 2,
        string $price = '20.00',
        ?string $subtotal = null
    ): int {
        return DB::table('qr_order_items')->insertGetId([
            'restaurant_id' => $f['restaurant'],
            'qr_order_id' => $orderId,
            'product_id' => null,
            'name' => 'Test Item',
            'name_ar' => 'صنف تجريبي',
            'qty' => $quantity,
            'price' => $price,
            'subtotal' => $subtotal ?? number_format(
                $quantity * (float) $price,
                2,
                '.',
                ''
            ),
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function itemPayload(int $itemId, int $quantity = 1): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'method' => 'cash',
            'mode' => 'items',
            'items' => [[
                'order_item_id' => $itemId,
                'quantity' => $quantity,
            ]],
        ];
    }

    private function payment(array $f): string
    {
        return route('restaurants.billing.pay', [
            $f['slug'], $f['session']
        ]);
    }

    private function closeUrl(array $f): string
    {
        return route('restaurants.billing.close', [
            $f['slug'], $f['session']
        ]);
    }

    private function billUrl(array $f): string
    {
        return route('customer.shared-bill.show', [
            $f['slug'], $f['session']
        ]);
    }

    private function accessUrl(array $f, int $minutes = 10): string
    {
        return URL::temporarySignedRoute(
            'customer.shared-bill.unlock',
            now()->addMinutes($minutes),
            [
                'restaurant' => $f['slug'],
                'session' => $f['session'],
            ]
        );
    }

    private function payload(string $amount = '30.00'): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'method' => 'cash',
            'mode' => 'partial',
            'amount' => $amount,
        ];
    }

    public function test_item_payment_records_selected_unit_and_partial_balance(): void
    {
        $f = $this->fixture();
        $itemId = $this->orderItem($f, $f['orders'][0]);
        $data = $this->itemPayload($itemId, 1);

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $this->assertDatabaseHas('qr_orders', [
            'id' => $f['orders'][0],
            'paid_total' => '20.00',
            'payment_status' => 'partial',
        ]);

        $this->assertDatabaseHas('qr_payments', [
            'order_id' => $f['orders'][0],
            'amount' => '20.00',
            'method' => 'cash',
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('qr_payment_item_allocations', [
            'order_id' => $f['orders'][0],
            'order_item_id' => $itemId,
            'unit_number' => 1,
            'quantity' => 1,
            'amount_cents' => 2000,
            'allocation_type' => 'item',
        ]);
    }

    public function test_replaying_same_item_payment_does_not_charge_twice(): void
    {
        $f = $this->fixture();
        $itemId = $this->orderItem($f, $f['orders'][0]);
        $data = $this->itemPayload($itemId, 1);

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $this->post($this->payment($f), $data)
            ->assertRedirect();

        $this->assertDatabaseCount('qr_payments', 1);
        $this->assertDatabaseCount('qr_payment_item_allocations', 1);

        $this->assertDatabaseHas('qr_orders', [
            'id' => $f['orders'][0],
            'paid_total' => '20.00',
        ]);
    }

    public function test_reusing_item_payment_reference_with_different_quantity_returns_conflict(): void
    {
        $f = $this->fixture();
        $itemId = $this->orderItem($f, $f['orders'][0]);
        $data = $this->itemPayload($itemId, 1);

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $data['items'][0]['quantity'] = 2;

        $this->postJson($this->payment($f), $data)
            ->assertStatus(409);

        $this->assertDatabaseCount('qr_payments', 1);
        $this->assertDatabaseCount('qr_payment_item_allocations', 1);
    }

    public function test_already_paid_item_unit_cannot_be_paid_again(): void
    {
        $f = $this->fixture();
        $itemId = $this->orderItem($f, $f['orders'][0]);

        $this->actingAs($f['user'])
            ->post($this->payment($f), $this->itemPayload($itemId, 1))
            ->assertRedirect();

        $this->postJson(
            $this->payment($f),
            $this->itemPayload($itemId, 2)
        )->assertUnprocessable();

        $this->assertDatabaseCount('qr_payments', 1);
        $this->assertDatabaseCount('qr_payment_item_allocations', 1);

        $this->assertDatabaseHas('qr_orders', [
            'id' => $f['orders'][0],
            'paid_total' => '20.00',
        ]);
    }

    public function test_item_payment_rejects_quantity_above_order_item_quantity(): void
    {
        $f = $this->fixture();
        $itemId = $this->orderItem($f, $f['orders'][0]);

        $this->actingAs($f['user'])
            ->postJson(
                $this->payment($f),
                $this->itemPayload($itemId, 3)
            )->assertUnprocessable();

        $this->assertDatabaseCount('qr_payments', 0);
        $this->assertDatabaseCount('qr_payment_item_allocations', 0);
    }

    public function test_item_payment_rejects_order_total_mismatch(): void
    {
        $f = $this->fixture();
        $itemId = $this->orderItem(
            $f,
            $f['orders'][0],
            2,
            '15.00',
            '30.00'
        );

        $this->actingAs($f['user'])
            ->postJson(
                $this->payment($f),
                $this->itemPayload($itemId, 1)
            )->assertUnprocessable();

        $this->assertDatabaseCount('qr_payments', 0);
        $this->assertDatabaseCount('qr_payment_item_allocations', 0);
    }

    public function test_item_payment_rejects_order_with_unallocated_previous_payment(): void
    {
        $f = $this->fixture();
        $itemId = $this->orderItem($f, $f['orders'][0]);

        $this->actingAs($f['user'])
            ->post($this->payment($f), $this->payload('5.00'))
            ->assertRedirect();

        $this->postJson(
            $this->payment($f),
            $this->itemPayload($itemId, 1)
        )->assertUnprocessable();

        $this->assertDatabaseCount('qr_payments', 1);
        $this->assertDatabaseCount('qr_payment_item_allocations', 0);
    }

    public function test_shared_bill_requires_grant(): void
    {
        $f = $this->fixture();

        $this->get($this->billUrl($f))
            ->assertForbidden();
    }

    public function test_valid_link_shows_all_table_orders(): void
    {
        $f = $this->fixture();

        $this->get($this->accessUrl($f))
            ->assertRedirect($this->billUrl($f));

        $this->get($this->billUrl($f))
            ->assertOk()
            ->assertSee('100.00')
            ->assertSee('Waiter')
            ->assertSee('Qr');
    }

    public function test_expired_link_is_rejected(): void
    {
        $f = $this->fixture();

        $this->get($this->accessUrl($f, -10))
            ->assertForbidden();
    }

    public function test_grant_cannot_access_another_restaurant(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();

        $this->get($this->accessUrl($a))
            ->assertRedirect();

        $this->get($this->billUrl($b))
            ->assertForbidden();
    }

    public function test_closed_session_revokes_bill_access(): void
    {
        $f = $this->fixture();

        $this->get($this->accessUrl($f))
            ->assertRedirect();

        DB::table('qr_table_sessions')
            ->where('id', $f['session'])
            ->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

        $this->get($this->billUrl($f))
            ->assertNotFound();
    }

    public function test_partial_table_payment(): void
    {
        $f = $this->fixture();

        $this->actingAs($f['user'])
            ->post($this->payment($f), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('qr_orders', [
            'id' => $f['orders'][0],
            'paid_total' => 30,
            'payment_status' => 'partial',
        ]);
    }

    public function test_table_payment_cannot_exceed_balance(): void
    {
        $f = $this->fixture();

        $this->actingAs($f['user'])
            ->postJson(
                $this->payment($f),
                $this->payload('101.00')
            )->assertUnprocessable();

        $this->assertDatabaseCount('qr_payments', 0);
    }

    public function test_duplicate_reference_is_not_paid_twice(): void
    {
        $f = $this->fixture();
        $data = $this->payload();

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $this->post($this->payment($f), $data)
            ->assertRedirect();

        $this->assertDatabaseCount('qr_payments', 1);
    }

    public function test_reusing_table_payment_reference_with_different_amount_returns_conflict(): void
    {
        $f = $this->fixture();
        $data = $this->payload('30.00');

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $data['amount'] = '35.00';

        $this->postJson($this->payment($f), $data)
            ->assertStatus(409);

        $this->assertDatabaseCount('qr_payments', 1);

        $this->assertDatabaseHas('qr_orders', [
            'id' => $f['orders'][0],
            'paid_total' => '30.00',
        ]);
    }

    public function test_reusing_table_payment_reference_with_different_method_returns_conflict(): void
    {
        $f = $this->fixture();
        $data = $this->payload('30.00');

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $data['method'] = 'card';

        $this->postJson($this->payment($f), $data)
            ->assertStatus(409);

        $this->assertDatabaseCount('qr_payments', 1);

        $this->assertDatabaseHas('qr_payments', [
            'method' => 'cash',
            'amount' => '30.00',
        ]);
    }

    public function test_legacy_payment_reference_rejects_a_different_partial_amount(): void
    {
        $f = $this->fixture();
        $data = $this->payload('30.00');

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        DB::table('qr_payments')
            ->where('idempotency_key', 'like', 'dq:'.$data['reference'].':%')
            ->update(['request_hash' => null]);

        $data['amount'] = '35.00';

        $this->postJson($this->payment($f), $data)
            ->assertStatus(409);

        $this->assertDatabaseCount('qr_payments', 1);
    }

    public function test_reusing_full_payment_reference_with_partial_mode_returns_conflict(): void
    {
        $f = $this->fixture();
        $data = [
            'reference' => (string) Str::uuid(),
            'method' => 'cash',
            'mode' => 'full',
        ];

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $data['mode'] = 'partial';
        $data['amount'] = '100.00';

        $this->postJson($this->payment($f), $data)
            ->assertStatus(409);

        $this->assertDatabaseCount('qr_payments', 2);
    }

    public function test_reusing_payment_reference_with_different_external_reference_returns_conflict(): void
    {
        $f = $this->fixture();
        $data = $this->payload('30.00');
        $data['external_reference'] = 'POS-100';

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $data['external_reference'] = 'POS-101';

        $this->postJson($this->payment($f), $data)
            ->assertStatus(409);

        $this->assertDatabaseCount('qr_payments', 1);
    }

    public function test_unpaid_table_cannot_close(): void
    {
        $f = $this->fixture();

        $this->actingAs($f['user'])
            ->postJson($this->closeUrl($f))
            ->assertUnprocessable();

        $this->assertDatabaseHas('qr_table_sessions', [
            'id' => $f['session'],
            'status' => 'open',
        ]);
    }

    public function test_full_payment_releases_table(): void
    {
        $f = $this->fixture('cashier');

        $data = [
            'reference' => (string) Str::uuid(),
            'method' => 'cash',
            'mode' => 'full',
        ];

        $this->actingAs($f['user'])
            ->post($this->payment($f), $data)
            ->assertRedirect();

        $this->post($this->closeUrl($f))
            ->assertRedirect();

        $this->assertDatabaseHas('qr_table_sessions', [
            'id' => $f['session'],
            'status' => 'closed',
        ]);

        $this->assertDatabaseHas('qr_orders', [
            'id' => $f['orders'][0],
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseHas('qr_orders', [
            'id' => $f['orders'][1],
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseCount('qr_payments', 2);
    }

    public function test_waiter_cannot_pay_table_bill(): void
    {
        $f = $this->fixture('waiter');

        $this->actingAs($f['user'])
            ->postJson(
                $this->payment($f),
                $this->payload()
            )->assertForbidden();
    }

    public function test_foreign_table_session_cannot_be_paid(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();

        $this->actingAs($a['user'])
            ->postJson(
                route('restaurants.billing.pay', [
                    $a['slug'], $b['session']
                ]),
                $this->payload()
            )->assertNotFound();

        $this->assertDatabaseCount('qr_payments', 0);
    }
}
