<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ModifierManagementTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(
        string $role = 'owner'
    ): array {
        $user = User::factory()->create();

        $r = QrRestaurant::create([
            'name' => 'Modifier Management Test',
            'slug' => 'modifier-admin-'.Str::random(12),
            'is_active' => true,
        ]);

        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $r->id,
            'user_id' => $user->id,
            'role' => $role,
            'is_active' => true,
        ]);

        $category = $r->categories()->create([
            'name' => 'Food',
            'is_active' => true,
        ]);

        $product = $r->products()->create([
            'qr_menu_category_id' => $category->id,
            'name' => 'Test Burger',
            'price' => '25.00',
            'is_active' => true,
        ]);

        $params = [$r->slug, $product->id];

        return compact(
            'user', 'r', 'product', 'params'
        );
    }

    private function groupData(): array
    {
        return [
            'name' => 'Size',
            'name_ar' => 'الحجم',
            'min_choices' => 1,
            'max_choices' => 1,
            'sort_order' => 0,
        ];
    }

    public function test_owner_manages_product_options(): void
    {
        $f = $this->fixture();

        $this->actingAs($f['user']);

        $this->get(route(
            'restaurants.modifiers.index',
            $f['params']
        ))->assertOk()->assertSee('Test Burger');

        $this->post(route(
            'restaurants.modifiers.groups.store',
            $f['params']
        ), array_merge(
            $this->groupData(),
            ['is_active' => true]
        ))->assertRedirect()->assertSessionHasNoErrors();

        $group = DB::table('qr_modifier_groups')
            ->where('product_id', $f['product']->id)
            ->first();

        $this->assertFalse((bool) $group->is_active);

        $params = [...$f['params'], $group->id];

        $this->post(route(
            'restaurants.modifiers.options.store',
            $params
        ), [
            'name' => 'Large',
            'name_ar' => 'كبير',
            'price' => '10.50',
            'sort_order' => 0,
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $option = DB::table('qr_modifier_options')
            ->where('group_id', $group->id)
            ->first();

        $this->assertSame(
            1050, (int) $option->price_cents
        );

        $this->put(route(
            'restaurants.modifiers.options.update',
            [...$params, $option->id]
        ), [
            'name' => 'Large updated',
            'price' => '12.75',
            'sort_order' => 1,
            'is_active' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas(
            'qr_modifier_options', [
                'id' => $option->id,
                'price_cents' => 1275,
                'is_active' => false,
            ]
        );

        $this->put(route(
            'restaurants.modifiers.groups.update',
            $params
        ), array_merge(
            $this->groupData(),
            ['name' => 'Sizes updated']
        ))->assertRedirect()->assertSessionHasNoErrors();

        $this->get(route(
            'restaurants.modifiers.index',
            $f['params']
        ))->assertOk()
            ->assertSee('Sizes updated')
            ->assertSee('Large updated');

        $this->delete(route(
            'restaurants.modifiers.options.destroy',
            [...$params, $option->id]
        ))->assertRedirect();

        $this->assertDatabaseCount(
            'qr_modifier_options', 0
        );

        $this->delete(route(
            'restaurants.modifiers.groups.destroy',
            $params
        ))->assertRedirect();

        $this->assertDatabaseCount(
            'qr_modifier_groups', 0
        );
    }


    private function activationFixture(
        array $f
    ): array {
        $group = DB::table('qr_modifier_groups')
            ->insertGetId([
                'restaurant_id' => $f['r']->id,
                'product_id' => $f['product']->id,
                'name' => 'Required size',
                'min_choices' => 1,
                'max_choices' => 1,
                'is_active' => false,
            ]);

        $option = DB::table('qr_modifier_options')
            ->insertGetId([
                'restaurant_id' => $f['r']->id,
                'group_id' => $group,
                'name' => 'Large',
                'price_cents' => 500,
                'is_active' => true,
            ]);

        return [
            'group' => $group,
            'option' => $option,
            'params' => [...$f['params'], $group],
        ];
    }

    public function test_owner_can_activate_and_deactivate_group(): void
    {
        $f = $this->fixture();
        $a = $this->activationFixture($f);

        $this->actingAs($f['user']);

        $url = route(
            'restaurants.modifiers.groups.status',
            $a['params']
        );

        $this->patch($url, [
            'is_active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qr_modifier_groups', [
            'id' => $a['group'],
            'is_active' => true,
        ]);

        $this->get(route(
            'restaurants.modifiers.index',
            $f['params']
        ))->assertOk()->assertSee('Deactivate');

        $this->patch($url, [
            'is_active' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qr_modifier_groups', [
            'id' => $a['group'],
            'is_active' => false,
        ]);
    }

    public function test_empty_group_cannot_be_activated(): void
    {
        $f = $this->fixture();
        $a = $this->activationFixture($f);

        DB::table('qr_modifier_options')
            ->where('id', $a['option'])
            ->update(['is_active' => false]);

        $this->actingAs($f['user'])->patchJson(
            route(
                'restaurants.modifiers.groups.status',
                $a['params']
            ),
            ['is_active' => 1]
        )->assertUnprocessable();

        $this->assertDatabaseHas('qr_modifier_groups', [
            'id' => $a['group'],
            'is_active' => false,
        ]);
    }

    public function test_required_option_cannot_be_disabled(): void
    {
        $f = $this->fixture();
        $a = $this->activationFixture($f);

        $this->actingAs($f['user']);

        $this->patch(route(
            'restaurants.modifiers.groups.status',
            $a['params']
        ), [
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->putJson(route(
            'restaurants.modifiers.options.update',
            [...$a['params'], $a['option']]
        ), [
            'name' => 'Large',
            'price' => '5.00',
            'sort_order' => 0,
            'is_active' => false,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('qr_modifier_options', [
            'id' => $a['option'],
            'is_active' => true,
        ]);
    }

    public function test_active_group_limits_cannot_make_order_impossible(): void
    {
        $f = $this->fixture();
        $a = $this->activationFixture($f);

        $this->actingAs($f['user']);

        $this->patch(route(
            'restaurants.modifiers.groups.status',
            $a['params']
        ), [
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->putJson(route(
            'restaurants.modifiers.groups.update',
            $a['params']
        ), [
            'name' => 'Required size',
            'min_choices' => 2,
            'max_choices' => 2,
            'sort_order' => 0,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('qr_modifier_groups', [
            'id' => $a['group'],
            'min_choices' => 1,
            'max_choices' => 1,
        ]);
    }

    public function test_foreign_owner_cannot_activate_group(): void
    {
        $f = $this->fixture();
        $foreign = $this->fixture();
        $a = $this->activationFixture($f);

        $this->actingAs($foreign['user'])->patchJson(
            route(
                'restaurants.modifiers.groups.status',
                $a['params']
            ),
            ['is_active' => 1]
        )->assertForbidden();

        $this->assertDatabaseHas('qr_modifier_groups', [
            'id' => $a['group'],
            'is_active' => false,
        ]);
    }

    public function test_waiter_cannot_activate_group(): void
    {
        $f = $this->fixture('waiter');
        $a = $this->activationFixture($f);

        $this->actingAs($f['user'])->patchJson(
            route(
                'restaurants.modifiers.groups.status',
                $a['params']
            ),
            ['is_active' => 1]
        )->assertForbidden();

        $this->assertDatabaseHas('qr_modifier_groups', [
            'id' => $a['group'],
            'is_active' => false,
        ]);
    }

    public function test_invalid_group_limits_are_rejected(): void
    {
        $f = $this->fixture();

        $this->actingAs($f['user'])
            ->postJson(route(
                'restaurants.modifiers.groups.store',
                $f['params']
            ), array_merge(
                $this->groupData(),
                ['min_choices' => 5, 'max_choices' => 1]
            ))->assertUnprocessable();

        $this->assertDatabaseCount(
            'qr_modifier_groups', 0
        );
    }

    public function test_foreign_restaurant_cannot_manage_options(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();

        $this->actingAs($b['user'])
            ->get(route(
                'restaurants.modifiers.index',
                $a['params']
            ))->assertForbidden();

        $this->postJson(route(
            'restaurants.modifiers.groups.store',
            $a['params']
        ), $this->groupData())
            ->assertForbidden();
    }

    public function test_foreign_product_cannot_be_used(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();

        $this->actingAs($a['user'])
            ->postJson(route(
                'restaurants.modifiers.groups.store',
                [$a['r']->slug, $b['product']->id]
            ), $this->groupData())
            ->assertNotFound();

        $this->assertDatabaseCount(
            'qr_modifier_groups', 0
        );
    }

    public function test_waiter_cannot_manage_options(): void
    {
        $f = $this->fixture('waiter');

        $this->actingAs($f['user'])
            ->get(route(
                'restaurants.modifiers.index',
                $f['params']
            ))->assertForbidden();
    }

    public function test_guest_cannot_manage_options(): void
    {
        $f = $this->fixture();

        $this->get(route(
            'restaurants.modifiers.index',
            $f['params']
        ))->assertRedirect(route('login'));
    }

    public function test_foreign_group_cannot_receive_options(): void
    {
        $a = $this->fixture();
        $b = $this->fixture();

        $group = DB::table('qr_modifier_groups')->insertGetId([
            'restaurant_id' => $b['r']->id,
            'product_id' => $b['product']->id,
            'name' => 'Foreign group',
            'min_choices' => 0,
            'max_choices' => 1,
            'is_active' => false,
        ]);

        $this->actingAs($a['user'])
            ->postJson(route(
                'restaurants.modifiers.options.store',
                [...$a['params'], $group]
            ), [
                'name' => 'Extra',
                'price' => '5.00',
                'sort_order' => 0,
                'is_active' => 1,
            ])->assertNotFound();

        $this->assertDatabaseCount(
            'qr_modifier_options', 0
        );
    }
}
