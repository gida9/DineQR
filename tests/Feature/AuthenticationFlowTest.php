<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_restaurant_owner(): void
    {
        $response = $this->post('/register', [
            'name' => 'Demo Owner',
            'email' => 'owner@example.test',
            'restaurant_name' => 'Demo Restaurant',
            'password' => 'DemoPassword123',
            'password_confirmation' => 'DemoPassword123',
        ]);

        $response->assertRedirect(route('restaurants.index'));

        $this->assertAuthenticated();

        $this->assertDatabaseHas('qr_restaurant_users', [
            'user_id' => auth()->id(),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('qr_restaurants', [
            'name' => 'Demo Restaurant',
        ]);
    }

    public function test_valid_login(): void
    {
        User::factory()->create([
            'email' => 'login@example.test',
            'password' => Hash::make('DemoPassword123'),
        ]);

        $this->post('/login', [
            'email' => 'login@example.test',
            'password' => 'DemoPassword123',
        ])->assertRedirect(route('restaurants.index'));

        $this->assertAuthenticated();
    }

    public function test_invalid_login_is_rejected(): void
    {
        $this->post('/login', [
            'email' => 'invalid@example.test',
            'password' => 'WrongPassword123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_cannot_open_restaurants(): void
    {
        $this->get('/restaurants')
            ->assertRedirect(route('login'));
    }

    public function test_user_cannot_open_another_restaurant(): void
    {
        $user = User::factory()->create();

        $restaurant = QrRestaurant::create([
            'name' => 'Other Restaurant',
            'slug' => 'other-restaurant',
        ]);

        $this->actingAs($user)
            ->get(route('restaurants.dashboard', $restaurant->slug))
            ->assertForbidden();
    }

    public function test_owner_can_open_own_dashboard(): void
    {
        $user = User::factory()->create();

        $restaurant = QrRestaurant::create([
            'name' => 'Own Restaurant',
            'slug' => 'own-restaurant',
            'is_active' => true,
        ]);

        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $restaurant->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('restaurants.dashboard', $restaurant->slug))
            ->assertOk()
            ->assertSee('Own Restaurant');
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
