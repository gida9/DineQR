<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class VehicleBillingTest extends TestCase
{
    use RefreshDatabase;

    private function setupRestaurant(
        string $role = 'owner'
    ): array {
        $user = User::factory()->create();

        $slug = Str::random(24);

        $restaurant = DB::table('qr_restaurants')
            ->insertGetId([
                'name' => 'Test Restaurant',
                'slug' => $slug,
                'currency' => 'SAR',
                'timezone' => 'Asia/Riyadh',
                'locale' => 'en',
                'is_active' => true,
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

        $order = DB::table('qr_orders')->insertGetId([
            'restaurant_id' => $restaurant,
            'public_id' => (string) Str::uuid(),
            'code' => 'TEST-'.Str::random(16),
            'source' => 'drive_thru',
            'order_type' => 'drive_thru',
            'status' => 'served',
            'payment_status' => 'unpaid',
            'currency' => 'SAR',
            'subtotal' => '100.00',
            'total' => '100.00',
            'paid_total' => '0.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact(
            'user', 'restaurant', 'slug', 'order'
        );
    }

    private function payload(string $amount): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'method' => 'cash',
            'amount' => $amount,
        ];
    }

    private function url(array $fixture): string
    {
        return route('restaurants.vehicle-bills.pay', [
            $fixture['slug'],
            $fixture['order'],
        ]);
    }

    public function test_partial_payment_is_recorded(): void
    {
        $a = $this->setupRestaurant();

        $this->actingAs($a['user'])
            ->post($this->url($a), $this->payload('35.50'))
            ->assertRedirect();

        $this->assertDatabaseHas('qr_orders', [
            'id' => $a['order'],
            'payment_status' => 'partial',
            'paid_total' => 35.50,
        ]);

        $this->assertDatabaseCount('qr_payments', 1);
    }

    public function test_payment_cannot_exceed_balance(): void
    {
        $a = $this->setupRestaurant();

        $this->actingAs($a['user'])
            ->postJson($this->url($a), $this->payload('101.00'))
            ->assertUnprocessable();

        $this->assertDatabaseCount('qr_payments', 0);
    }

    public function test_duplicate_payment_is_not_recorded_twice(): void
    {
        $a = $this->setupRestaurant();

        $data = $this->payload('50.00');

        $this->actingAs($a['user'])
            ->post($this->url($a), $data)
            ->assertRedirect();

        $this->post($this->url($a), $data)
            ->assertRedirect();

        $this->assertDatabaseCount('qr_payments', 1);

        $this->assertDatabaseHas('qr_orders', [
            'id' => $a['order'],
            'paid_total' => 50,
        ]);
    }

    public function test_waiter_cannot_record_payment(): void
    {
        $a = $this->setupRestaurant('waiter');

        $this->actingAs($a['user'])
            ->postJson($this->url($a), $this->payload('10.00'))
            ->assertForbidden();

        $this->assertDatabaseCount('qr_payments', 0);
    }

    public function test_foreign_order_cannot_be_paid(): void
    {
        $a = $this->setupRestaurant();
        $b = $this->setupRestaurant();

        $this->actingAs($a['user'])
            ->postJson(
                route('restaurants.vehicle-bills.pay', [
                    $a['slug'], $b['order']
                ]),
                $this->payload('10.00')
            )->assertNotFound();

        $this->assertDatabaseCount('qr_payments', 0);
    }

    public function test_unpaid_order_cannot_be_completed(): void
    {
        $a = $this->setupRestaurant();

        $this->actingAs($a['user'])
            ->postJson(
                route('restaurants.vehicle-bills.complete', [
                    $a['slug'], $a['order']
                ])
            )->assertUnprocessable();

        $this->assertDatabaseHas('qr_orders', [
            'id' => $a['order'],
            'status' => 'served',
        ]);
    }

    public function test_fully_paid_order_can_be_completed(): void
    {
        $a = $this->setupRestaurant('cashier');

        $this->actingAs($a['user'])
            ->post($this->url($a), $this->payload('100.00'))
            ->assertRedirect();

        $this->post(
            route('restaurants.vehicle-bills.complete', [
                $a['slug'], $a['order']
            ])
        )->assertRedirect();

        $this->assertDatabaseHas('qr_orders', [
            'id' => $a['order'],
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
    }
}
