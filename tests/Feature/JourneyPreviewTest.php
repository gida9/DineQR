<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

final class JourneyPreviewTest extends TestCase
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


    public function test_owner_can_preview_customer_journey(): void
    {
        $f = $this->fixture();

        $this->actingAs($f['user'])
            ->get(route('restaurants.design-preview', $f['slug']))
            ->assertOk()
            ->assertSee('Design preview')
            ->assertSee('Welcome!')
            ->assertSee('data-preview-target="menu"', false)
            ->assertSee('data-preview-target="payment"', false);
    }

    public function test_guest_cannot_preview(): void
    {
        $f = $this->fixture();

        $this->get(route(
            'restaurants.design-preview', $f['slug']
        ))->assertRedirect();
    }

    public function test_foreign_owner_cannot_preview(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();

        $this->actingAs($a['user'])
            ->get(route(
                'restaurants.design-preview', $b['slug']
            ))->assertForbidden();
    }

    public function test_waiter_cannot_edit_design_preview(): void
    {
        $f = $this->fixture('waiter');

        $this->actingAs($f['user'])
            ->get(route(
                'restaurants.design-preview', $f['slug']
            ))->assertForbidden();
    }
}
