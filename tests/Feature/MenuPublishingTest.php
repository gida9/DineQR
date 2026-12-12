<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MenuPublishingTest extends TestCase
{
    use RefreshDatabase;

    private function restaurant(): QrRestaurant
    {
        $user = User::factory()->create();

        $restaurant = QrRestaurant::create([
            'name' => 'Demo Restaurant',
            'slug' => 'demo-menu',
            'is_active' => true,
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

    public function test_draft_menu_is_not_public(): void
    {
        $r = $this->restaurant();

        $this->get(route('customer.menu', $r->slug))
            ->assertNotFound();
    }

    public function test_owner_can_open_builder_and_preview(): void
    {
        $r = $this->restaurant();

        $this->get(route('restaurants.builder.edit', $r->slug))
            ->assertOk();

        $this->get(route('restaurants.builder.preview', $r->slug))
            ->assertOk();
    }

    public function test_publish_and_unpublish(): void
    {
        $r = $this->restaurant();

        $category = $r->categories()->create([
            'name' => 'Main dishes',
            'is_active' => true,
        ]);

        $r->products()->create([
            'qr_menu_category_id' => $category->id,
            'name' => 'Available Burger',
            'price' => 25,
            'is_active' => true,
        ]);

        $r->products()->create([
            'qr_menu_category_id' => $category->id,
            'name' => 'Hidden Burger',
            'price' => 20,
            'is_active' => false,
        ]);

        $this->post(route('restaurants.builder.publish', $r->slug), [
            'published' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qr_restaurants', [
            'id' => $r->id,
            'menu_published' => true,
        ]);

        $this->get(route('customer.menu', $r->slug))
            ->assertOk()
            ->assertSee('Available Burger')
            ->assertDontSee('Hidden Burger');

        $this->post(route('restaurants.builder.publish', $r->slug), [
            'published' => 0,
        ])->assertSessionHasNoErrors();

        $this->get(route('customer.menu', $r->slug))
            ->assertNotFound();
    }

    public function test_empty_menu_cannot_be_published(): void
    {
        $r = $this->restaurant();

        $this->post(route('restaurants.builder.publish', $r->slug), [
            'published' => 1,
        ])->assertSessionHasErrors('menu');
    }

    public function test_other_user_cannot_edit_menu_theme(): void
    {
        $r = $this->restaurant();

        $this->actingAs(User::factory()->create())
            ->get(route('restaurants.builder.edit', $r->slug))
            ->assertForbidden();
    }
}
