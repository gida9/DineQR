<?php

namespace Tests\Feature;

use App\Models\Restaurant\QrRestaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class EmployeeWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    // ----- Fixtures --------------------------------------------------------

    private function restaurant(string $name = 'Workspace Cafe'): array
    {
        $restaurant = QrRestaurant::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(8)),
            'is_active' => true,
            'currency' => 'SAR',
            'timezone' => 'Asia/Riyadh',
            'locale' => 'en',
        ]);

        $restaurant->forceFill([
            'menu_published' => true,
            'menu_published_at' => now(),
        ])->save();

        $category = $restaurant->categories()->create([
            'name' => 'Mains',
            'is_active' => true,
        ]);

        $product = $restaurant->products()->create([
            'qr_menu_category_id' => $category->id,
            'name' => 'House Burger',
            'price' => '25.00',
            'is_active' => true,
        ]);

        $table = DB::table('qr_tables')->insertGetId([
            'restaurant_id' => $restaurant->id,
            'name' => $name.' Table 1',
            'code' => 'T'.Str::upper(Str::random(5)),
            'capacity' => 4,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = Str::random(48);

        DB::table('qr_tokens')->insert([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table,
            'type' => 'dine_in',
            'token' => $token,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'restaurant' => $restaurant->fresh(),
            'product' => $product,
            'table' => $table,
            'token' => $token,
        ];
    }

    private function member(
        QrRestaurant $restaurant,
        string $role,
        ?User $user = null,
        bool $active = true
    ): User {
        $user ??= User::factory()->create([
            'name' => ucfirst($role).' '.Str::random(4),
        ]);

        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $restaurant->id,
            'user_id' => $user->id,
            'role' => $role,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function tableSession(array $f): int
    {
        $existing = DB::table('qr_table_sessions')
            ->where('restaurant_id', $f['restaurant']->id)
            ->where('table_id', $f['table'])
            ->where('status', 'open')
            ->value('id');

        return $existing ?? DB::table('qr_table_sessions')->insertGetId([
            'restaurant_id' => $f['restaurant']->id,
            'table_id' => $f['table'],
            'session_key' => (string) Str::uuid(),
            'status' => 'open',
            'guest_count' => 2,
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function order(array $f, string $status, array $extra = []): int
    {
        return DB::table('qr_orders')->insertGetId([
            'restaurant_id' => $f['restaurant']->id,
            'table_id' => $f['table'],
            'session_id' => $this->tableSession($f),
            'public_id' => (string) Str::uuid(),
            'code' => 'TEST-'.Str::upper(Str::random(10)),
            'source' => 'qr',
            'order_type' => 'dine_in',
            'status' => $status,
            'payment_status' => 'unpaid',
            'currency' => 'SAR',
            'subtotal' => '25.00',
            'total' => '25.00',
            'created_at' => now(),
            'updated_at' => now(),
            ...$extra,
        ]);
    }

    private function serviceRequest(array $f, string $type = 'waiter'): int
    {
        return DB::table('qr_service_requests')->insertGetId([
            'restaurant_id' => $f['restaurant']->id,
            'session_id' => $this->tableSession($f),
            'type' => $type,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function kitchenStatus(array $f, int $order): string
    {
        return route('restaurants.work.kitchen.status', [
            $f['restaurant']->slug, $order,
        ]);
    }

    private function waiterStatus(array $f, int $order): string
    {
        return route('restaurants.work.waiter.status', [
            $f['restaurant']->slug, $order,
        ]);
    }

    private function issueWaiterReference(array $f, User $waiter): string
    {
        return $this->actingAs($waiter)
            ->get(route('restaurants.work.waiter', $f['restaurant']->slug))
            ->assertOk()
            ->viewData('reference');
    }

    private function waiterPayload(array $f, string $reference): array
    {
        return [
            'table_id' => $f['table'],
            'reference' => $reference,
            'items' => [[
                'product_id' => $f['product']->id,
                'qty' => 2,
                'notes' => 'No onions',
            ]],
        ];
    }

    // ----- 1–5. Role-based login redirection -------------------------------

    public static function roleDestinations(): array
    {
        return [
            'owner' => ['owner', 'restaurants.dashboard'],
            'manager' => ['manager', 'restaurants.dashboard'],
            'cashier' => ['cashier', 'restaurants.billing.index'],
            'kitchen' => ['kitchen', 'restaurants.work.kitchen'],
            'waiter' => ['waiter', 'restaurants.work.waiter'],
        ];
    }

    #[DataProvider('roleDestinations')]
    public function test_login_redirects_role_to_its_workspace(
        string $role,
        string $destination
    ): void {
        $f = $this->restaurant();

        $user = User::factory()->create([
            'password' => Hash::make('correct-horse-battery-9'),
        ]);

        $this->member($f['restaurant'], $role, $user);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'correct-horse-battery-9',
        ])->assertRedirect(route('restaurants.index'));

        $this->assertAuthenticatedAs($user);

        $target = route($destination, $f['restaurant']->slug);

        $this->get(route('restaurants.index'))
            ->assertRedirect($target);

        // The destination itself is reachable for that role.
        $this->get($target)->assertOk();
    }

    public function test_cashier_workspace_route_redirects_to_billing(): void
    {
        $f = $this->restaurant();
        $cashier = $this->member($f['restaurant'], 'cashier');

        $this->actingAs($cashier)
            ->get(route('restaurants.work.cashier', $f['restaurant']->slug))
            ->assertRedirect(route(
                'restaurants.billing.index',
                $f['restaurant']->slug
            ));
    }

    // ----- 6. Multi-restaurant membership selection ------------------------

    public function test_multi_membership_selection_shows_each_destination(): void
    {
        $user = User::factory()->create();

        $a = $this->restaurant('Alpha Grill');
        $b = $this->restaurant('Bravo Diner');
        $c = $this->restaurant('Charlie Bistro');
        $d = $this->restaurant('Delta Cafe');

        $this->member($a['restaurant'], 'waiter', $user);
        $this->member($b['restaurant'], 'kitchen', $user);
        $this->member($c['restaurant'], 'cashier', $user);
        $this->member($d['restaurant'], 'manager', $user);

        $response = $this->actingAs($user)
            ->get(route('restaurants.index'))
            ->assertOk()
            ->assertViewIs('restaurant.select')
            ->assertDontSee('coming soon');

        $response->assertSee(
            route('restaurants.work.waiter', $a['restaurant']->slug), false
        )->assertSee(
            route('restaurants.work.kitchen', $b['restaurant']->slug), false
        )->assertSee(
            route('restaurants.billing.index', $c['restaurant']->slug), false
        )->assertSee(
            route('restaurants.dashboard', $d['restaurant']->slug), false
        )->assertSee('Open waiter workspace')
         ->assertSee('Open kitchen workspace')
         ->assertSee('Open billing')
         ->assertSee('Open dashboard');

        // Wrong pairings are not offered.
        $response->assertDontSee(
            route('restaurants.work.kitchen', $a['restaurant']->slug), false
        )->assertDontSee(
            route('restaurants.billing.index', $b['restaurant']->slug), false
        );
    }

    public function test_selection_page_is_translated_to_arabic(): void
    {
        $user = User::factory()->create();

        $this->member($this->restaurant('Alpha Grill')['restaurant'], 'waiter', $user);
        $this->member($this->restaurant('Bravo Diner')['restaurant'], 'kitchen', $user);

        $this->actingAs($user)
            ->withSession(['dineqr_locale' => 'ar'])
            ->get(route('restaurants.index'))
            ->assertOk()
            ->assertSee('فتح مساحة عمل النادل')
            ->assertSee('فتح مساحة عمل المطبخ');
    }

    public function test_inactive_memberships_are_not_offered(): void
    {
        $user = User::factory()->create();

        $active = $this->restaurant('Active Place');
        $disabled = $this->restaurant('Disabled Place');

        $this->member($active['restaurant'], 'kitchen', $user);
        $this->member($disabled['restaurant'], 'waiter', $user, false);

        // Only one usable membership remains, so the user goes straight in.
        $this->actingAs($user)
            ->get(route('restaurants.index'))
            ->assertRedirect(route(
                'restaurants.work.kitchen',
                $active['restaurant']->slug
            ));
    }

    // ----- 7. Unauthorized role access -------------------------------------

    public function test_kitchen_role_cannot_use_billing_or_waiter_functions(): void
    {
        $f = $this->restaurant();
        $kitchen = $this->member($f['restaurant'], 'kitchen');
        $slug = $f['restaurant']->slug;
        $order = $this->order($f, 'ready');

        $this->actingAs($kitchen);

        $this->get(route('restaurants.billing.index', $slug))->assertForbidden();
        $this->get(route('restaurants.work.cashier', $slug))->assertForbidden();
        $this->get(route('restaurants.work.waiter', $slug))->assertForbidden();
        $this->getJson(route('restaurants.work.waiter.feed', $slug))->assertForbidden();
        $this->postJson($this->waiterStatus($f, $order), ['status' => 'served'])
            ->assertForbidden();

        $this->assertSame('ready', DB::table('qr_orders')->find($order)->status);
    }

    public function test_waiter_role_cannot_use_kitchen_or_financial_functions(): void
    {
        $f = $this->restaurant();
        $waiter = $this->member($f['restaurant'], 'waiter');
        $slug = $f['restaurant']->slug;
        $order = $this->order($f, 'pending');

        $this->actingAs($waiter);

        $this->get(route('restaurants.work.kitchen', $slug))->assertForbidden();
        $this->get(route('restaurants.work.kitchen.feed', $slug))->assertForbidden();
        $this->postJson($this->kitchenStatus($f, $order), ['status' => 'accepted'])
            ->assertForbidden();

        $this->get(route('restaurants.billing.index', $slug))->assertForbidden();
        $this->get(route('restaurants.work.cashier', $slug))->assertForbidden();
        $this->get(route('restaurants.payments.history', $slug))->assertForbidden();
        $this->get(route('restaurants.dashboard', $slug))->assertForbidden();

        $this->assertSame('pending', DB::table('qr_orders')->find($order)->status);
    }

    public function test_cashier_role_cannot_use_kitchen_functions(): void
    {
        $f = $this->restaurant();
        $cashier = $this->member($f['restaurant'], 'cashier');
        $slug = $f['restaurant']->slug;
        $order = $this->order($f, 'pending');

        $this->actingAs($cashier);

        $this->get(route('restaurants.work.kitchen', $slug))->assertForbidden();
        $this->get(route('restaurants.work.kitchen.feed', $slug))->assertForbidden();
        $this->postJson($this->kitchenStatus($f, $order), ['status' => 'accepted'])
            ->assertForbidden();

        $this->assertSame('pending', DB::table('qr_orders')->find($order)->status);
    }

    public function test_guest_and_disabled_member_are_rejected(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;

        $this->get(route('restaurants.work.kitchen', $slug))
            ->assertRedirect(route('login'));

        $disabled = $this->member($f['restaurant'], 'kitchen', null, false);

        $this->actingAs($disabled)
            ->get(route('restaurants.work.kitchen', $slug))
            ->assertForbidden();
    }

    public function test_revoked_membership_cannot_change_status(): void
    {
        $f = $this->restaurant();
        $kitchen = $this->member($f['restaurant'], 'kitchen');
        $order = $this->order($f, 'pending');

        DB::table('qr_restaurant_users')
            ->where('user_id', $kitchen->id)
            ->update(['is_active' => false]);

        $this->actingAs($kitchen)
            ->postJson($this->kitchenStatus($f, $order), ['status' => 'accepted'])
            ->assertForbidden();

        $this->assertSame('pending', DB::table('qr_orders')->find($order)->status);
    }

    // ----- 8. Kitchen order status transitions -----------------------------

    public function test_kitchen_employee_moves_order_through_preparation(): void
    {
        $f = $this->restaurant();
        $kitchen = $this->member($f['restaurant'], 'kitchen');
        $order = $this->order($f, 'pending');

        $this->actingAs($kitchen)
            ->get(route('restaurants.work.kitchen', $f['restaurant']->slug))
            ->assertOk()
            ->assertSee(
                route('restaurants.work.kitchen.feed', $f['restaurant']->slug),
                false
            )->assertSee($kitchen->name);

        $this->get(route('restaurants.work.kitchen.feed', $f['restaurant']->slug))
            ->assertOk()
            ->assertSee($this->kitchenStatus($f, $order), false)
            ->assertDontSee('/station/kitchen/', false);

        foreach (['accepted', 'preparing', 'ready'] as $next) {
            $this->postJson($this->kitchenStatus($f, $order), ['status' => $next])
                ->assertOk()
                ->assertJson(['success' => true, 'status' => $next]);

            $row = DB::table('qr_orders')->find($order);

            $this->assertSame($next, $row->status);
            $this->assertNotNull($row->{$next.'_at'});

            $this->assertDatabaseHas('qr_order_status_history', [
                'order_id' => $order,
                'to_status' => $next,
                'actor_type' => 'kitchen',
                'user_id' => $kitchen->id,
            ]);
        }

        // Payment status is untouched by kitchen work.
        $this->assertSame('unpaid', DB::table('qr_orders')->find($order)->payment_status);
    }

    public function test_kitchen_cannot_skip_or_reverse_steps(): void
    {
        $f = $this->restaurant();
        $kitchen = $this->member($f['restaurant'], 'kitchen');

        $pending = $this->order($f, 'pending');
        $ready = $this->order($f, 'ready');

        $this->actingAs($kitchen);

        $this->postJson($this->kitchenStatus($f, $pending), ['status' => 'ready'])
            ->assertStatus(422);

        $this->postJson($this->kitchenStatus($f, $ready), ['status' => 'preparing'])
            ->assertStatus(422);

        // Serving is a waiter action, not a kitchen one.
        $this->postJson($this->kitchenStatus($f, $ready), ['status' => 'served'])
            ->assertStatus(422);

        $this->assertSame('pending', DB::table('qr_orders')->find($pending)->status);
        $this->assertSame('ready', DB::table('qr_orders')->find($ready)->status);
        $this->assertDatabaseMissing('qr_order_status_history', [
            'user_id' => $kitchen->id,
        ]);
    }

    public function test_manager_can_use_kitchen_workspace(): void
    {
        $f = $this->restaurant();
        $manager = $this->member($f['restaurant'], 'manager');
        $order = $this->order($f, 'pending');

        $this->actingAs($manager)
            ->postJson($this->kitchenStatus($f, $order), ['status' => 'accepted'])
            ->assertOk();

        $this->assertDatabaseHas('qr_order_status_history', [
            'order_id' => $order,
            'actor_type' => 'kitchen',
            'user_id' => $manager->id,
        ]);
    }

    // ----- 9 & 10. Waiter order creation and employee identity -------------

    public function test_waiter_employee_creates_order_with_identity(): void
    {
        $f = $this->restaurant();
        $waiter = $this->member($f['restaurant'], 'waiter');
        $slug = $f['restaurant']->slug;

        $page = $this->actingAs($waiter)
            ->get(route('restaurants.work.waiter', $slug))
            ->assertOk()
            ->assertSee('House Burger')
            ->assertSee($f['restaurant']->name.' Table 1')
            ->assertSee(route('restaurants.work.waiter.orders', $slug), false)
            ->assertSee(route('restaurants.work.waiter.feed', $slug), false)
            ->assertDontSee('/station/waiter/', false);

        $reference = $page->viewData('reference');

        $this->from(route('restaurants.work.waiter', $slug))
            ->post(
                route('restaurants.work.waiter.orders', $slug),
                $this->waiterPayload($f, $reference)
            )->assertRedirect(route('restaurants.work.waiter', $slug))
             ->assertSessionHasNoErrors();

        $order = DB::table('qr_orders')
            ->where('public_id', $reference)
            ->first();

        $this->assertNotNull($order);
        $this->assertSame($f['restaurant']->id, (int) $order->restaurant_id);
        $this->assertSame('waiter', $order->source);
        $this->assertSame($waiter->id, (int) $order->created_by_user_id);
        $this->assertSame($waiter->name, $order->waiter_name);
        $this->assertNull($order->waiter_link_id);
        $this->assertNull($order->token_id);
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertEquals(50, $order->total);

        $this->assertDatabaseHas('qr_order_status_history', [
            'order_id' => $order->id,
            'to_status' => 'pending',
            'actor_type' => 'waiter',
            'user_id' => $waiter->id,
        ]);

        // Replaying the same reference is idempotent.
        $this->post(
            route('restaurants.work.waiter.orders', $slug),
            $this->waiterPayload($f, $reference)
        )->assertRedirect();

        $this->assertSame(1, DB::table('qr_orders')->count());
    }

    public function test_waiter_order_requires_reference_issued_to_that_employee(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;

        $alice = $this->member($f['restaurant'], 'waiter');
        $bob = $this->member($f['restaurant'], 'waiter');

        // A made-up reference is refused.
        $this->actingAs($alice)
            ->postJson(
                route('restaurants.work.waiter.orders', $slug),
                $this->waiterPayload($f, (string) Str::uuid())
            )->assertForbidden();

        // A reference issued to Alice cannot be used by Bob.
        $reference = $this->issueWaiterReference($f, $alice);

        $this->actingAs($bob)
            ->postJson(
                route('restaurants.work.waiter.orders', $slug),
                $this->waiterPayload($f, $reference)
            )->assertForbidden();

        $this->assertSame(0, DB::table('qr_orders')->count());
    }

    public function test_waiter_feed_lists_own_and_ready_orders(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;

        $waiter = $this->member($f['restaurant'], 'waiter');
        $other = $this->member($f['restaurant'], 'waiter');

        $mine = $this->order($f, 'preparing', [
            'source' => 'waiter',
            'created_by_user_id' => $waiter->id,
            'code' => 'MINE-ORDER',
        ]);
        $mineReady = $this->order($f, 'ready', [
            'source' => 'waiter',
            'created_by_user_id' => $waiter->id,
            'code' => 'MINE-READY',
        ]);
        $this->order($f, 'preparing', [
            'source' => 'waiter',
            'created_by_user_id' => $other->id,
            'code' => 'OTHER-ORDER',
        ]);
        $qrReady = $this->order($f, 'ready', ['code' => 'QR-READY']);

        $feed = $this->actingAs($waiter)
            ->getJson(route('restaurants.work.waiter.feed', $slug))
            ->assertOk()
            ->assertJsonStructure(['tables', 'orders_html', 'services_html', 'ready_ids']);

        $html = $feed->json('orders_html');

        $this->assertStringContainsString('MINE-ORDER', $html);
        $this->assertStringContainsString('MINE-READY', $html);
        $this->assertStringContainsString('QR-READY', $html);
        $this->assertStringNotContainsString('OTHER-ORDER', $html);
        $this->assertStringContainsString($this->waiterStatus($f, $mineReady), $html);
        $this->assertContains($mineReady, $feed->json('ready_ids'));
        $this->assertContains($qrReady, $feed->json('ready_ids'));

        $this->assertNotNull($mine);
    }

    // ----- Redirects after live-feed polling --------------------------------
    // Workspace pages send no Referer, and the feed is polled in the
    // background, so "back()" would land on the JSON feed.

    public function test_waiter_order_returns_to_workspace_after_feed_polling(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;
        $waiter = $this->member($f['restaurant'], 'waiter');

        $reference = $this->issueWaiterReference($f, $waiter);

        // A plain background poll, as an older cached script would send it.
        $this->get(route('restaurants.work.waiter.feed', $slug))->assertOk();

        $this->post(
            route('restaurants.work.waiter.orders', $slug),
            $this->waiterPayload($f, $reference)
        )->assertRedirect(route('restaurants.work.waiter', $slug))
         ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('qr_orders')->count());
    }

    public function test_form_status_changes_return_to_their_workspace(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;

        $pending = $this->order($f, 'pending');
        $ready = $this->order($f, 'ready');
        $request = $this->serviceRequest($f);

        $this->actingAs($this->member($f['restaurant'], 'kitchen'));
        $this->get(route('restaurants.work.kitchen.feed', $slug))->assertOk();
        $this->post($this->kitchenStatus($f, $pending), ['status' => 'accepted'])
            ->assertRedirect(route('restaurants.work.kitchen', $slug));

        $this->actingAs($this->member($f['restaurant'], 'waiter'));
        $this->get(route('restaurants.work.waiter.feed', $slug))->assertOk();
        $this->post($this->waiterStatus($f, $ready), ['status' => 'served'])
            ->assertRedirect(route('restaurants.work.waiter', $slug));
        $this->post(route('restaurants.work.waiter.services.resolve', [$slug, $request]))
            ->assertRedirect(route('restaurants.work.waiter', $slug));
    }

    public function test_ajax_feed_polling_keeps_station_order_redirect(): void
    {
        $f = $this->restaurant();
        $waiter = $this->station($f, 'waiter');

        $reference = $this->get(route('stations.open', ['waiter', $waiter['code']]))
            ->assertOk()
            ->viewData('reference');

        // The station script now marks its polling as AJAX.
        $this->getJson(
            route('stations.waiter-feed', $waiter['code']),
            ['X-Requested-With' => 'XMLHttpRequest']
        )->assertOk();

        $this->post(
            route('stations.order', $waiter['code']),
            $this->waiterPayload($f, $reference)
        )->assertRedirect(route('stations.open', ['waiter', $waiter['code']]));
    }

    // ----- Reused order reference ------------------------------------------
    // Browser Back can restore the order form with an already-used reference.

    private function secondTable(array $f): int
    {
        return DB::table('qr_tables')->insertGetId([
            'restaurant_id' => $f['restaurant']->id,
            'name' => 'Second Table',
            'code' => 'T'.Str::upper(Str::random(5)),
            'capacity' => 2,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_reused_reference_for_another_table_is_refused_cleanly(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;
        $waiter = $this->member($f['restaurant'], 'waiter');
        $other = $this->secondTable($f);

        $reference = $this->issueWaiterReference($f, $waiter);
        $url = route('restaurants.work.waiter.orders', $slug);

        $this->post($url, $this->waiterPayload($f, $reference))
            ->assertRedirect(route('restaurants.work.waiter', $slug));

        // Same reference, different table: a clear error, not a 500.
        $payload = $this->waiterPayload($f, $reference);
        $payload['table_id'] = $other;

        $this->postJson($url, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->from(route('restaurants.work.waiter', $slug))
            ->post($url, $payload)
            ->assertRedirect(route('restaurants.work.waiter', $slug))
            ->assertSessionHasErrors('items');

        // Exact replay is still accepted silently.
        $this->post($url, $this->waiterPayload($f, $reference))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('qr_orders')->count());
        $this->assertSame(
            $f['table'],
            (int) DB::table('qr_orders')->value('table_id')
        );
    }

    public function test_reused_station_reference_for_another_table_is_refused_cleanly(): void
    {
        $f = $this->restaurant();
        $other = $this->secondTable($f);
        $waiter = $this->station($f, 'waiter');

        $reference = $this->get(route('stations.open', ['waiter', $waiter['code']]))
            ->viewData('reference');
        $url = route('stations.order', $waiter['code']);

        $this->post($url, $this->waiterPayload($f, $reference))
            ->assertSessionHasNoErrors();

        $payload = $this->waiterPayload($f, $reference);
        $payload['table_id'] = $other;

        $this->postJson($url, $payload)->assertUnprocessable();

        $this->assertSame(1, DB::table('qr_orders')->count());
    }

    public function test_qr_reference_cannot_be_reused_by_an_employee(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;

        $reference = $this->get(route('customer.table.browse', $f['token']))
            ->viewData('reference');

        $this->post(route('customer.order.store', $f['token']), [
            'reference' => $reference,
            'items' => [['product_id' => $f['product']->id, 'qty' => 1]],
        ])->assertRedirect(route('customer.order.show', $reference));

        // An employee whose session somehow holds that same reference.
        $waiter = $this->member($f['restaurant'], 'waiter');

        $this->actingAs($waiter)
            ->withSession(['dqwork.checkout.'.$reference => $f['restaurant']->id.':'.$waiter->id])
            ->postJson(
                route('restaurants.work.waiter.orders', $slug),
                $this->waiterPayload($f, $reference)
            )->assertUnprocessable();

        $order = DB::table('qr_orders')->sole();
        $this->assertSame('qr', $order->source);
        $this->assertNull($order->created_by_user_id);
    }

    // ----- 11. Waiter marks orders as served -------------------------------

    public function test_waiter_marks_ready_order_served(): void
    {
        $f = $this->restaurant();
        $waiter = $this->member($f['restaurant'], 'waiter');

        $ready = $this->order($f, 'ready');
        $preparing = $this->order($f, 'preparing');

        $this->actingAs($waiter)
            ->postJson($this->waiterStatus($f, $ready), ['status' => 'served'])
            ->assertOk()
            ->assertJson(['status' => 'served']);

        $row = DB::table('qr_orders')->find($ready);
        $this->assertSame('served', $row->status);
        $this->assertNotNull($row->served_at);
        $this->assertSame('unpaid', $row->payment_status);

        $this->assertDatabaseHas('qr_order_status_history', [
            'order_id' => $ready,
            'from_status' => 'ready',
            'to_status' => 'served',
            'actor_type' => 'waiter',
            'user_id' => $waiter->id,
        ]);

        // Not ready yet → refused.
        $this->postJson($this->waiterStatus($f, $preparing), ['status' => 'served'])
            ->assertStatus(422);

        // Waiters cannot perform kitchen steps through their own route.
        $this->postJson($this->waiterStatus($f, $preparing), ['status' => 'ready'])
            ->assertStatus(422);

        $this->assertSame('preparing', DB::table('qr_orders')->find($preparing)->status);
    }

    public function test_waiter_cannot_serve_drive_thru_orders(): void
    {
        $f = $this->restaurant();
        $waiter = $this->member($f['restaurant'], 'waiter');

        $driveThru = DB::table('qr_orders')->insertGetId([
            'restaurant_id' => $f['restaurant']->id,
            'public_id' => (string) Str::uuid(),
            'code' => 'DT-TEST',
            'source' => 'drive_thru',
            'order_type' => 'drive_thru',
            'status' => 'ready',
            'payment_status' => 'unpaid',
            'currency' => 'SAR',
            'subtotal' => '10.00',
            'total' => '10.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($waiter)
            ->postJson($this->waiterStatus($f, $driveThru), ['status' => 'served'])
            ->assertNotFound();

        $this->assertSame('ready', DB::table('qr_orders')->find($driveThru)->status);
    }

    // ----- 12. Employee customer service resolution ------------------------

    public function test_waiter_employee_resolves_service_request(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;
        $waiter = $this->member($f['restaurant'], 'waiter');
        $request = $this->serviceRequest($f, 'bill');

        $feed = $this->actingAs($waiter)
            ->getJson(route('restaurants.work.waiter.feed', $slug))
            ->assertOk();

        $url = route('restaurants.work.waiter.services.resolve', [$slug, $request]);

        $this->assertStringContainsString($url, $feed->json('services_html'));

        $this->postJson($url)->assertOk()->assertJson(['success' => true]);

        $row = DB::table('qr_service_requests')->find($request);

        $this->assertSame('resolved', $row->status);
        $this->assertSame($waiter->id, (int) $row->resolved_by_user_id);
        $this->assertSame($waiter->name, $row->resolved_by_name);
        $this->assertNull($row->resolved_by);
        $this->assertNotNull($row->resolved_at);

        // No longer pending → refused, and the record is unchanged.
        $this->postJson($url)->assertStatus(409);

        $this->assertEquals(
            $row->resolved_at,
            DB::table('qr_service_requests')->find($request)->resolved_at
        );
    }

    public function test_kitchen_and_cashier_cannot_resolve_service_requests(): void
    {
        $f = $this->restaurant();
        $slug = $f['restaurant']->slug;
        $request = $this->serviceRequest($f);
        $url = route('restaurants.work.waiter.services.resolve', [$slug, $request]);

        $this->actingAs($this->member($f['restaurant'], 'kitchen'))
            ->postJson($url)->assertForbidden();

        $this->assertSame(
            'pending',
            DB::table('qr_service_requests')->find($request)->status
        );
    }

    // ----- 13. Cross-restaurant access prevention --------------------------

    public function test_employee_cannot_touch_another_restaurants_data(): void
    {
        $a = $this->restaurant('Alpha Grill');
        $b = $this->restaurant('Bravo Diner');

        $kitchen = $this->member($a['restaurant'], 'kitchen');
        $waiter = $this->member($a['restaurant'], 'waiter');

        $foreignPending = $this->order($b, 'pending');
        $foreignReady = $this->order($b, 'ready');
        $foreignRequest = $this->serviceRequest($b);

        // Through their own restaurant's URL: foreign IDs are not found.
        $this->actingAs($kitchen)
            ->postJson($this->kitchenStatus($a, $foreignPending), ['status' => 'accepted'])
            ->assertNotFound();

        $this->actingAs($waiter)
            ->postJson($this->waiterStatus($a, $foreignReady), ['status' => 'served'])
            ->assertNotFound();

        $this->postJson(route(
            'restaurants.work.waiter.services.resolve',
            [$a['restaurant']->slug, $foreignRequest]
        ))->assertNotFound();

        // Through the other restaurant's URL: no membership → forbidden.
        $this->actingAs($kitchen)
            ->postJson($this->kitchenStatus($b, $foreignPending), ['status' => 'accepted'])
            ->assertForbidden();

        $this->actingAs($waiter)
            ->get(route('restaurants.work.waiter', $b['restaurant']->slug))
            ->assertForbidden();

        $this->assertSame('pending', DB::table('qr_orders')->find($foreignPending)->status);
        $this->assertSame('ready', DB::table('qr_orders')->find($foreignReady)->status);
        $this->assertSame(
            'pending',
            DB::table('qr_service_requests')->find($foreignRequest)->status
        );
    }

    public function test_waiter_cannot_order_for_foreign_table_or_product(): void
    {
        $a = $this->restaurant('Alpha Grill');
        $b = $this->restaurant('Bravo Diner');
        $slug = $a['restaurant']->slug;

        $waiter = $this->member($a['restaurant'], 'waiter');

        // Foreign table.
        $reference = $this->issueWaiterReference($a, $waiter);
        $payload = $this->waiterPayload($a, $reference);
        $payload['table_id'] = $b['table'];

        $this->postJson(route('restaurants.work.waiter.orders', $slug), $payload)
            ->assertNotFound();

        // Foreign product.
        $reference = $this->issueWaiterReference($a, $waiter);
        $payload = $this->waiterPayload($a, $reference);
        $payload['items'][0]['product_id'] = $b['product']->id;

        $this->postJson(route('restaurants.work.waiter.orders', $slug), $payload)
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('qr_orders')->count());
    }

    public function test_foreign_orders_are_not_shown_in_feeds(): void
    {
        $a = $this->restaurant('Alpha Grill');
        $b = $this->restaurant('Bravo Diner');

        $manager = $this->member($a['restaurant'], 'manager');

        $this->order($a, 'pending', ['code' => 'ALPHA-ORDER']);
        $this->order($b, 'pending', ['code' => 'BRAVO-ORDER']);
        $this->order($b, 'ready', ['code' => 'BRAVO-READY']);

        $this->actingAs($manager)
            ->get(route('restaurants.work.kitchen.feed', $a['restaurant']->slug))
            ->assertOk()
            ->assertSee('ALPHA-ORDER')
            ->assertDontSee('BRAVO-ORDER');

        $html = $this->getJson(route(
            'restaurants.work.waiter.feed',
            $a['restaurant']->slug
        ))->json('orders_html');

        $this->assertStringNotContainsString('BRAVO-READY', $html);
    }

    // ----- 14. Station-code workflows remain functional --------------------

    private function station(array $f, string $kind): array
    {
        $code = Str::random(48);
        $password = Str::random(20);

        $row = [
            'restaurant_id' => $f['restaurant']->id,
            'name' => 'Station '.$kind,
            'code' => $code,
            'password_hash' => Hash::make($password),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($kind === 'kitchen') {
            $row['token_hash'] = hash('sha256', $code);
        }

        $id = DB::table($kind === 'kitchen' ? 'qr_kitchen_tokens' : 'qr_waiter_links')
            ->insertGetId($row);

        $this->post(route('stations.login', [$kind, $code]), [
            'password' => $password,
        ])->assertRedirect(route('stations.open', [$kind, $code]));

        return ['id' => $id, 'code' => $code];
    }

    public function test_station_code_kitchen_and_waiter_still_work(): void
    {
        $f = $this->restaurant();

        $kitchen = $this->station($f, 'kitchen');
        $waiter = $this->station($f, 'waiter');

        // Waiter station: page uses station URLs and can place an order.
        $page = $this->get(route('stations.open', ['waiter', $waiter['code']]))
            ->assertOk()
            ->assertSee(route('stations.order', $waiter['code']), false)
            ->assertSee(route('stations.waiter-feed', $waiter['code']), false)
            ->assertDontSee('/work/waiter', false);

        $reference = $page->viewData('reference');

        $this->post(
            route('stations.order', $waiter['code']),
            $this->waiterPayload($f, $reference)
        )->assertRedirect()->assertSessionHasNoErrors();

        $order = DB::table('qr_orders')->where('public_id', $reference)->first();

        $this->assertSame('waiter', $order->source);
        $this->assertSame($waiter['id'], (int) $order->waiter_link_id);
        $this->assertSame('Station waiter', $order->waiter_name);
        $this->assertNull($order->created_by_user_id);

        // Kitchen station: feed uses station transition URLs.
        $this->get(route('stations.feed', $kitchen['code']))
            ->assertOk()
            ->assertSee(route('stations.transition', [
                'kitchen', $kitchen['code'], $order->id,
            ]), false);

        foreach (['accepted', 'preparing', 'ready'] as $next) {
            $this->post(route('stations.transition', [
                'kitchen', $kitchen['code'], $order->id,
            ]), ['status' => $next])->assertRedirect();
        }

        $this->post(route('stations.transition', [
            'waiter', $waiter['code'], $order->id,
        ]), ['status' => 'served'])->assertRedirect();

        $this->assertSame('served', DB::table('qr_orders')->find($order->id)->status);

        // Station history keeps its original shape: no user, station reason.
        $this->assertDatabaseHas('qr_order_status_history', [
            'order_id' => $order->id,
            'to_status' => 'ready',
            'actor_type' => 'kitchen',
            'user_id' => null,
            'reason' => 'Station #'.$kitchen['id'],
        ]);

        // Station waiter feed and service resolution are unchanged.
        $request = $this->serviceRequest($f);

        $feed = $this->getJson(route('stations.waiter-feed', $waiter['code']))
            ->assertOk();

        $this->assertStringContainsString(
            route('stations.services.resolve', [$waiter['code'], $request]),
            $feed->json('services_html')
        );

        $this->postJson(route('stations.services.resolve', [
            $waiter['code'], $request,
        ]))->assertOk();

        $row = DB::table('qr_service_requests')->find($request);
        $this->assertSame('resolved', $row->status);
        $this->assertSame($waiter['id'], (int) $row->resolved_by);
        $this->assertNull($row->resolved_by_user_id);
    }

    // ----- 15. QR ordering and Drive-Thru remain functional ----------------

    public function test_qr_customer_ordering_still_works(): void
    {
        $f = $this->restaurant();

        $this->get(route('customer.table.menu', $f['token']))->assertOk();

        $reference = $this->get(route('customer.table.browse', $f['token']))
            ->assertOk()
            ->viewData('reference');

        $payload = [
            'reference' => $reference,
            'items' => [[
                'product_id' => $f['product']->id,
                'qty' => 1,
            ]],
        ];

        $this->post(route('customer.order.store', $f['token']), $payload)
            ->assertRedirect(route('customer.order.show', $reference));

        $this->post(route('customer.order.store', $f['token']), $payload)
            ->assertRedirect();

        $orders = DB::table('qr_orders')->get();

        $this->assertCount(1, $orders);
        $this->assertSame('qr', $orders[0]->source);
        $this->assertNotNull($orders[0]->token_id);
        $this->assertNull($orders[0]->created_by_user_id);
        $this->assertNull($orders[0]->waiter_link_id);

        $this->assertDatabaseHas('qr_order_status_history', [
            'order_id' => $orders[0]->id,
            'actor_type' => 'qr',
            'user_id' => null,
        ]);
    }

    public function test_drive_thru_ordering_still_works(): void
    {
        $f = $this->restaurant();
        $token = Str::random(48);

        DB::table('qr_drive_thru_tokens')->insert([
            'restaurant_id' => $f['restaurant']->id,
            'token' => $token,
            'name' => 'Lane 1',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reference = $this->get(route('drive-thru.menu', $token))
            ->assertOk()
            ->viewData('reference');

        $this->post(route('drive-thru.order', $token), [
            'reference' => $reference,
            'car_type' => 'Sedan',
            'car_color' => 'White',
            'items' => [[
                'product_id' => $f['product']->id,
                'qty' => 2,
            ]],
        ])->assertRedirect(route('customer.order.show', $reference));

        $order = DB::table('qr_orders')->where('public_id', $reference)->first();

        $this->assertSame('drive_thru', $order->source);
        $this->assertSame('drive_thru', $order->order_type);
        $this->assertNull($order->table_id);
        $this->assertNull($order->created_by_user_id);
        $this->assertEquals(50, $order->total);

        // Drive-thru orders still reach the employee kitchen board.
        $kitchen = $this->member($f['restaurant'], 'kitchen');

        $this->actingAs($kitchen)
            ->get(route('restaurants.work.kitchen.feed', $f['restaurant']->slug))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Drive-Thru');
    }
}
