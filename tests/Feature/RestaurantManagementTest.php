<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestaurantManagementTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): QrRestaurant
    {
        $user = User::factory()->create();

        $restaurant = QrRestaurant::create([
            'name' => 'Demo Kitchen',
            'slug' => 'demo-kitchen',
        ]);

        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $restaurant->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($user);

        return $restaurant;
    }

    public function test_owner_can_manage_menu(): void
    {
        $r = $this->owner();

        $this->get(route('restaurants.menu.index', $r->slug))
            ->assertOk();

        $this->post(route('restaurants.menu.categories.store', $r->slug), [
            'name' => 'Main dishes',
            'sort_order' => 0,
            'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $category = $r->categories()->firstOrFail();

        $this->post(route('restaurants.menu.products.store', $r->slug), [
            'qr_menu_category_id' => $category->id,
            'name' => 'Demo burger',
            'price' => '25.50',
            'sort_order' => 0,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qr_products', [
            'restaurant_id' => $r->id,
            'name' => 'Demo burger',
            'price' => 25.50,
        ]);
    }

    public function test_foreign_category_cannot_be_used(): void
    {
        $r = $this->owner();

        $other = QrRestaurant::create([
            'name' => 'Other',
            'slug' => 'other',
        ]);

        $category = $other->categories()->create([
            'name' => 'Foreign category',
        ]);

        $this->post(route('restaurants.menu.products.store', $r->slug), [
            'qr_menu_category_id' => $category->id,
            'name' => 'Invalid',
            'price' => 20,
            'sort_order' => 0,
        ])->assertSessionHasErrors('qr_menu_category_id');

        $this->assertDatabaseCount('qr_products', 0);
    }

    public function test_table_creation_generates_token(): void
    {
        $r = $this->owner();

        $this->post(route('restaurants.tables.store', $r->slug), [
            'name' => 'Table 01',
            'code' => 'T01',
            'capacity' => 4,
        ])->assertSessionHasNoErrors();

        $table = $r->tables()->firstOrFail();

        $this->assertDatabaseHas('qr_tokens', [
            'restaurant_id' => $r->id,
            'table_id' => $table->id,
            'is_active' => true,
        ]);

        $this->assertSame(64, strlen($table->qrToken->token));

        $this->get(route('restaurants.tables.index', $r->slug))
            ->assertOk()->assertSee('Table 01');
    }

    public function test_other_restaurant_is_forbidden(): void
    {
        $this->owner();

        $other = QrRestaurant::create([
            'name' => 'Other',
            'slug' => 'other',
        ]);

        $this->get(route('restaurants.menu.index', $other->slug))
            ->assertForbidden();

        $this->get(route('restaurants.tables.index', $other->slug))
            ->assertForbidden();
    }
}
