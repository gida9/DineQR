<?php

namespace Tests\Feature;

use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ModifierOrderIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $r = QrRestaurant::create([
            'name' => 'Modifier Integration',
            'slug' => 'modifier-'.Str::random(12),
            'is_active' => true,
        ]);

        $r->forceFill([
            'is_active' => true,
            'menu_published' => true,
            'menu_published_at' => now(),
        ])->save();

        $r->refresh();

        $this->assertTrue((bool) $r->is_active);
        $this->assertTrue((bool) $r->menu_published);

        $category = $r->categories()->create([
            'name' => 'Food',
            'is_active' => true,
        ]);

        $product = $r->products()->create([
            'qr_menu_category_id' => $category->id,
            'name' => 'Burger',
            'price' => '25.00',
            'is_active' => true,
        ]);

        $group = DB::table('qr_modifier_groups')
            ->insertGetId([
                'restaurant_id' => $r->id,
                'product_id' => $product->id,
                'name' => 'Size',
                'min_choices' => 1,
                'max_choices' => 1,
                'is_active' => true,
            ]);

        $option = DB::table('qr_modifier_options')
            ->insertGetId([
                'restaurant_id' => $r->id,
                'group_id' => $group,
                'name' => 'Large',
                'price_cents' => 1000,
                'is_active' => true,
            ]);

        $token = Str::random(48);

        DB::table('qr_drive_thru_tokens')->insert([
            'restaurant_id' => $r->id,
            'name' => 'Test entrance',
            'token' => $token,
            'is_active' => true,
            'expires_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas(
            'qr_drive_thru_tokens',
            [
                'restaurant_id' => $r->id,
                'token' => $token,
                'is_active' => true,
            ]
        );

        $data = [
            'reference' => (string) Str::uuid(),
            'car_type' => 'Sedan',
            'car_color' => 'White',
            'items' => [[
                'product_id' => $product->id,
                'qty' => 2,
                'modifier_ids' => [$option],
            ]],
        ];

        return compact(
            'r', 'product', 'option', 'token', 'data'
        );
    }

    public function test_drive_thru_saves_modifier_prices(): void
    {
        $f = $this->fixture();

        $order = app(OrderService::class)->driveThru(
            $f['r'],
            $f['token'],
            $f['data']
        );

        $this->assertSame(
            '70.00', (string) $order->total
        );

        $item = $order->items()->firstOrFail();

        $this->assertSame(
            '35.00', (string) $item->price
        );

        $this->assertSame(
            '70.00', (string) $item->subtotal
        );

        $this->assertSame(
            2500, $item->base_price_cents
        );

        $this->assertSame(
            1000, $item->modifier_total_cents
        );

        $this->assertSame(
            'Large',
            $item->modifier_snapshot[0]['option_name']
        );

        DB::table('qr_modifier_options')
            ->where('id', $f['option'])
            ->update([
                'name' => 'Updated size',
                'price_cents' => 2000,
            ]);

        $item->refresh();

        $this->assertSame(
            'Large',
            $item->modifier_snapshot[0]['option_name']
        );

        $this->assertSame(
            '35.00', (string) $item->price
        );

        $data = $f['data'];
        $data['reference'] = (string) Str::uuid();

        $next = app(OrderService::class)->driveThru(
            $f['r'],
            $f['token'],
            $data
        );

        $this->assertSame(
            '90.00', (string) $next->total
        );
    }


    public function test_drive_thru_accepts_same_product_with_different_options(): void
    {
        $f = $this->fixture();

        $group = DB::table('qr_modifier_options')
            ->where('id', $f['option'])
            ->value('group_id');

        $small = DB::table('qr_modifier_options')->insertGetId([
            'restaurant_id' => $f['r']->id,
            'group_id' => $group,
            'name' => 'Small',
            'price_cents' => 0,
            'is_active' => true,
        ]);

        $menu = $this->get(
            route('drive-thru.menu', $f['token'])
        )->assertOk()
            ->assertSee('dq-product-dialog', false)
            ->assertSee('data-modifier-groups', false)
            ->assertSee('Large')
            ->assertSee('Small');

        $ref = $menu->viewData('reference');

        $data = [
            'reference' => $ref,
            'car_type' => 'Sedan',
            'car_color' => 'White',
            'items' => [
                [
                    'product_id' => $f['product']->id,
                    'qty' => 1,
                    'modifier_ids' => [$f['option']],
                    'notes' => 'Large portion',
                    'price' => '0.01',
                ],
                [
                    'product_id' => $f['product']->id,
                    'qty' => 1,
                    'modifier_ids' => [$small],
                    'notes' => 'Small portion',
                    'price' => '0.01',
                ],
            ],
        ];

        $this->post(
            route('drive-thru.order', $f['token']),
            $data
        )->assertRedirect(
            route('customer.order.show', $ref)
        )->assertSessionHasNoErrors();

        $order = $f['r']->orders()
            ->where('public_id', $ref)
            ->firstOrFail();

        $this->assertSame('60.00', (string) $order->total);

        $items = $order->items()->orderBy('id')->get();

        $this->assertCount(2, $items);

        $this->assertSame('35.00', (string) $items[0]->price);
        $this->assertSame('25.00', (string) $items[1]->price);

        $this->assertSame(
            'Large',
            $items[0]->modifier_snapshot[0]['option_name']
        );

        $this->assertSame(
            'Small',
            $items[1]->modifier_snapshot[0]['option_name']
        );

        $this->assertSame('Large portion', $items[0]->notes);
        $this->assertSame('Small portion', $items[1]->notes);
    }


    public function test_saved_modifiers_are_rendered_from_snapshot(): void
    {
        $f = $this->fixture();

        $order = app(OrderService::class)->driveThru(
            $f['r'],
            $f['token'],
            $f['data']
        );

        $item = $order->items()->firstOrFail();

        // Change the live option after order creation.
        DB::table('qr_modifier_options')
            ->where('id', $f['option'])
            ->update([
                'name' => 'New option name',
                'price_cents' => 2500,
            ]);

        $this->withSession([
            'dineqr.orders' => [
                $order->public_id => $order->id,
            ],
        ]);

        $this->get(route(
            'customer.order.show',
            $order->public_id
        ))->assertOk()
            ->assertSee('dq-order-modifiers', false)
            ->assertSee('Large')
            ->assertSee('10.00')
            ->assertDontSee('New option name');

        $this->assertSame(
            '35.00',
            (string) $item->fresh()->price
        );

        $html = \Illuminate\Support\Facades\Blade::render(
            '<x-dineqr.order-modifiers :item="$item" :show-prices="false"/>',
            ['item' => $item]
        );

        $this->assertStringContainsString(
            'Large', $html
        );

        $this->assertStringNotContainsString(
            '10.00', $html
        );
    }

    public function test_legacy_items_render_without_modifier_errors(): void
    {
        $f = $this->fixture();

        DB::table('qr_modifier_groups')
            ->where('product_id', $f['product']->id)
            ->update(['is_active' => false]);

        $data = $f['data'];
        $data['items'][0]['modifier_ids'] = [];

        $order = app(OrderService::class)->driveThru(
            $f['r'],
            $f['token'],
            $data
        );

        DB::table('qr_order_items')
            ->where('qr_order_id', $order->id)
            ->update([
                'modifier_snapshot' => null,
                'base_price_cents' => null,
                'modifier_total_cents' => 0,
            ]);

        $item = $order->items()->firstOrFail();

        $html = \Illuminate\Support\Facades\Blade::render(
            '<x-dineqr.order-modifiers :item="$item" :show-prices="true"/>',
            ['item' => $item]
        );

        $this->assertStringNotContainsString(
            'dq-order-modifiers', $html
        );

        $this->assertSame(
            '50.00',
            (string) $order->total
        );
    }


    public function test_stale_cart_price_is_rejected_without_creating_order(): void
    {
        $f = $this->fixture();

        $menu = $this->get(
            route('drive-thru.menu', $f['token'])
        )->assertOk();

        $data = $f['data'];

        $data['reference'] = $menu->viewData('reference');

        $data['items'][0]['expected_unit_price_cents'] = 3500;

        DB::table('qr_modifier_options')
            ->where('id', $f['option'])
            ->update(['price_cents' => 1500]);

        $this->postJson(
            route('drive-thru.order', $f['token']),
            $data
        )->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('qr_orders', 0);
        $this->assertDatabaseCount('qr_order_items', 0);

        $data['items'][0]['expected_unit_price_cents'] = 4000;

        $this->post(
            route('drive-thru.order', $f['token']),
            $data
        )->assertRedirect(
            route('customer.order.show', $data['reference'])
        )->assertSessionHasNoErrors();

        $order = $f['r']->orders()
            ->where('public_id', $data['reference'])
            ->firstOrFail();

        $this->assertSame('80.00', (string) $order->total);

        $this->get(route(
            'customer.order.show',
            $data['reference']
        ))->assertOk()
            ->assertSee('dq-cart-completion', false)
            ->assertSee($data['reference']);

        // Repeating the same checkout reference must not duplicate the order.
        $this->post(
            route('drive-thru.order', $f['token']),
            $data
        )->assertRedirect();

        $this->assertDatabaseCount('qr_orders', 1);
    }

    public function test_price_comparison_cannot_be_used_as_discount(): void
    {
        $f = $this->fixture();

        $data = $f['data'];

        $data['items'][0]['expected_unit_price_cents'] = 1;

        try {
            app(OrderService::class)->driveThru(
                $f['r'],
                $f['token'],
                $data
            );

            $this->fail('Manipulated price was accepted.');

        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        $this->assertDatabaseCount('qr_orders', 0);
    }

    public function test_missing_required_option_rejects_order(): void
    {
        $f = $this->fixture();

        $data = $f['data'];
        $data['items'][0]['modifier_ids'] = [];

        try {
            app(OrderService::class)->driveThru(
                $f['r'],
                $f['token'],
                $data
            );

            $this->fail(
                'Required modifier was not enforced'
            );

        } catch (ValidationException $e) {
            $this->assertArrayHasKey(
                'items', $e->errors()
            );
        }

        $this->assertDatabaseCount('qr_orders', 0);
        $this->assertDatabaseCount('qr_order_items', 0);
    }

    public function test_unpublished_restaurant_rejects_order(): void
    {
        $f = $this->fixture();

        $f['r']->forceFill([
            'menu_published' => false,
        ])->save();

        $this->expectException(
            \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class
        );

        app(OrderService::class)->driveThru(
            $f['r'],
            $f['token'],
            $f['data']
        );
    }
}
