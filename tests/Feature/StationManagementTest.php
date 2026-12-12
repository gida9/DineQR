<?php

namespace Tests\Feature;

use App\Models\Restaurant\QrRestaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StationManagementTest extends TestCase
{
    use RefreshDatabase;

    private function restaurantWith(string $role): array
    {
        $restaurant = QrRestaurant::create([
            'name' => 'Station Cafe',
            'slug' => 'station-'.Str::lower(Str::random(8)),
            'is_active' => true,
        ]);

        $user = User::factory()->create();

        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $restaurant->id,
            'user_id' => $user->id,
            'role' => $role,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$restaurant, $user];
    }

    public function test_owner_creates_kitchen_and_waiter_stations(): void
    {
        [$restaurant, $owner] = $this->restaurantWith('owner');

        $this->actingAs($owner);

        $this->post(route('restaurants.stations.create', $restaurant->slug), [
            'kind' => 'kitchen',
            'name' => 'Main Kitchen',
            'password' => 'kitchen-pass-1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('restaurants.stations.create', $restaurant->slug), [
            'kind' => 'waiter',
            'name' => 'Floor Tablet',
            'password' => 'waiter-pass-1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $kitchen = DB::table('qr_kitchen_tokens')
            ->where('restaurant_id', $restaurant->id)->first();
        $waiter = DB::table('qr_waiter_links')
            ->where('restaurant_id', $restaurant->id)->first();

        $this->assertNotNull($kitchen);
        $this->assertSame('Main Kitchen', $kitchen->name);
        $this->assertTrue((bool) $kitchen->is_active);
        $this->assertSame(hash('sha256', $kitchen->code), $kitchen->token_hash);
        $this->assertTrue(Hash::check('kitchen-pass-1', $kitchen->password_hash));

        $this->assertNotNull($waiter);
        $this->assertSame('Floor Tablet', $waiter->name);
        $this->assertTrue((bool) $waiter->is_active);
        $this->assertTrue(Hash::check('waiter-pass-1', $waiter->password_hash));

        // The new links open the station login screens.
        $this->get(route('stations.open', ['kitchen', $kitchen->code]))->assertOk();
        $this->get(route('stations.open', ['waiter', $waiter->code]))->assertOk();
    }

    public function test_new_waiter_station_keeps_existing_links_and_waiter_accounts(): void
    {
        [$restaurant, $owner] = $this->restaurantWith('owner');

        // An existing waiter employee account and an existing waiter link.
        $waiterUser = User::factory()->create();
        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $restaurant->id,
            'user_id' => $waiterUser->id,
            'role' => 'waiter',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $existingCode = Str::random(48);
        $existingId = DB::table('qr_waiter_links')->insertGetId([
            'restaurant_id' => $restaurant->id,
            'name' => 'Existing Tablet',
            'code' => $existingCode,
            'password_hash' => Hash::make('existing-pass'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $existingHash = DB::table('qr_waiter_links')->find($existingId)->password_hash;

        $this->actingAs($owner)
            ->post(route('restaurants.stations.create', $restaurant->slug), [
                'kind' => 'waiter',
                'name' => 'Second Tablet',
                'password' => 'second-pass-1',
            ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, DB::table('qr_waiter_links')
            ->where('restaurant_id', $restaurant->id)->count());

        $existing = DB::table('qr_waiter_links')->find($existingId);
        $this->assertSame('Existing Tablet', $existing->name);
        $this->assertSame($existingCode, $existing->code);
        $this->assertSame($existingHash, $existing->password_hash);
        $this->assertTrue((bool) $existing->is_active);

        // The waiter employee account and membership are untouched.
        $this->assertDatabaseHas('qr_restaurant_users', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $waiterUser->id,
            'role' => 'waiter',
            'is_active' => true,
        ]);
        $this->actingAs($waiterUser)
            ->get(route('restaurants.work.waiter', $restaurant->slug))
            ->assertOk();
    }

    public function test_only_staff_managers_can_create_stations(): void
    {
        foreach (['manager', 'cashier', 'kitchen', 'waiter'] as $role) {
            [$restaurant, $user] = $this->restaurantWith($role);

            $this->actingAs($user)
                ->post(route('restaurants.stations.create', $restaurant->slug), [
                    'kind' => 'kitchen',
                    'name' => 'Sneaky',
                    'password' => 'sneaky-pass-1',
                ])->assertForbidden();
        }

        $this->assertSame(0, DB::table('qr_kitchen_tokens')->count());
    }
}
