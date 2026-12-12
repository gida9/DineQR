<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function restaurant(): int
    {
        return DB::table('qr_restaurants')->insertGetId([
            'name' => 'Security Test Restaurant',
            'slug' => Str::random(20),
            'is_active' => true,
            'currency' => 'SAR',
            'timezone' => 'Asia/Riyadh',
            'locale' => 'en',
            'menu_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function station(int $restaurant, string $kind): array
    {
        $code = Str::random(48);
        $password = Str::random(20);

        $data = [
            'restaurant_id' => $restaurant,
            'name' => 'Test '.ucfirst($kind),
            'code' => $code,
            'password_hash' => Hash::make($password),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $table = $kind === 'kitchen'
            ? 'qr_kitchen_tokens'
            : 'qr_waiter_links';

        if ($kind === 'kitchen') {
            $data['token_hash'] = hash('sha256', $code);
        }

        $id = DB::table($table)->insertGetId($data);

        return [
            'id' => $id,
            'code' => $code,
            'password' => $password,
            'kind' => $kind,
            'table' => $table,
            'restaurant_id' => $restaurant,
        ];
    }

    private function unlock(array $station): void
    {
        $this->post(route('stations.login', [
            $station['kind'], $station['code']
        ]), [
            'password' => $station['password'],
        ])->assertRedirect(route('stations.open', [
            $station['kind'], $station['code']
        ]));
    }

    public function test_kitchen_feed_requires_password(): void
    {
        $station = $this->station($this->restaurant(), 'kitchen');

        $this->get(route('stations.feed', $station['code']))
            ->assertForbidden();
    }

    public function test_wrong_password_does_not_unlock_station(): void
    {
        $station = $this->station($this->restaurant(), 'kitchen');

        $this->from(route('stations.open', [
            'kitchen', $station['code']
        ]))->post(route('stations.login', [
            'kitchen', $station['code']
        ]), [
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('password');

        $this->get(route('stations.feed', $station['code']))
            ->assertForbidden();
    }

    public function test_kitchen_cannot_access_another_kitchen(): void
    {
        $a = $this->station($this->restaurant(), 'kitchen');
        $b = $this->station($this->restaurant(), 'kitchen');

        $this->unlock($a);

        $this->get(route('stations.feed', $a['code']))
            ->assertOk();

        $this->get(route('stations.feed', $b['code']))
            ->assertForbidden();
    }

    public function test_waiter_access_does_not_unlock_kitchen(): void
    {
        $restaurant = $this->restaurant();

        $waiter = $this->station($restaurant, 'waiter');
        $kitchen = $this->station($restaurant, 'kitchen');

        $this->unlock($waiter);

        $this->get(route('stations.feed', $kitchen['code']))
            ->assertForbidden();
    }

    public function test_disabled_kitchen_access_is_revoked(): void
    {
        $station = $this->station($this->restaurant(), 'kitchen');

        $this->unlock($station);

        DB::table($station['table'])
            ->where('id', $station['id'])
            ->update(['is_active' => false]);

        $this->get(route('stations.feed', $station['code']))
            ->assertNotFound();
    }

    public function test_password_change_revokes_existing_access(): void
    {
        $station = $this->station($this->restaurant(), 'kitchen');

        $this->unlock($station);

        DB::table($station['table'])
            ->where('id', $station['id'])
            ->update([
                'password_hash' => Hash::make(Str::random(24)),
            ]);

        $this->get(route('stations.feed', $station['code']))
            ->assertForbidden();
    }

    public function test_expired_station_link_is_rejected(): void
    {
        $station = $this->station($this->restaurant(), 'kitchen');

        DB::table($station['table'])
            ->where('id', $station['id'])
            ->update(['expires_at' => now()->subMinute()]);

        $this->get(route('stations.open', [
            'kitchen', $station['code']
        ]))->assertNotFound();
    }

    public function test_waiter_order_requires_station_login(): void
    {
        $station = $this->station($this->restaurant(), 'waiter');

        $this->postJson(route('stations.order', $station['code']), [])
            ->assertForbidden();
    }

    public function test_disabled_restaurant_revokes_station(): void
    {
        $station = $this->station($this->restaurant(), 'kitchen');

        $this->unlock($station);

        DB::table('qr_restaurants')
            ->where('id', $station['restaurant_id'])
            ->update(['is_active' => false]);

        $this->get(route('stations.feed', $station['code']))
            ->assertNotFound();
    }

    public function test_kitchen_login_does_not_grant_admin_access(): void
    {
        $station = $this->station($this->restaurant(), 'kitchen');

        $this->unlock($station);

        $this->assertGuest();

        $this->get(route('restaurants.index'))
            ->assertRedirect();
    }

    public function test_kitchen_cannot_modify_foreign_order(): void
    {
        $restaurantA = $this->restaurant();
        $restaurantB = $this->restaurant();

        $station = $this->station($restaurantA, 'kitchen');

        $order = DB::table('qr_orders')->insertGetId([
            'restaurant_id' => $restaurantB,
            'public_id' => (string) Str::uuid(),
            'code' => 'TEST-'.Str::random(12),
            'source' => 'qr',
            'order_type' => 'dine_in',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'currency' => 'SAR',
            'subtotal' => 50,
            'total' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->unlock($station);

        $this->postJson(route('stations.transition', [
            'kitchen', $station['code'], $order
        ]), [
            'status' => 'accepted',
        ])->assertNotFound();

        $this->assertDatabaseHas('qr_orders', [
            'id' => $order,
            'status' => 'pending',
        ]);
    }
}
