<?php

namespace Tests\Feature;

use App\Enums\RestaurantRole;
use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\RestaurantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RestaurantAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function restaurant(string $slug): QrRestaurant
    {
        return QrRestaurant::create([
            'name' => 'Demo Restaurant',
            'slug' => $slug,
            'is_active' => true,
        ]);
    }

    private function assign(
        User $user,
        QrRestaurant $restaurant,
        RestaurantRole $role,
        bool $active = true
    ): void {
        DB::table('qr_restaurant_users')->insert([
            'restaurant_id' => $restaurant->id,
            'user_id' => $user->id,
            'role' => $role->value,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_owner_can_manage_menu(): void
    {
        $user = User::factory()->create();
        $restaurant = $this->restaurant('demo-one');

        $this->assign(
            $user,
            $restaurant,
            RestaurantRole::Owner
        );

        $membership = app(RestaurantContext::class)
            ->authorize(
                $user,
                $restaurant,
                'menu.manage'
            );

        $this->assertSame('owner', $membership->role);
    }

    public function test_cross_restaurant_access_is_denied(): void
    {
        $user = User::factory()->create();

        $first = $this->restaurant('demo-one');
        $second = $this->restaurant('demo-two');

        $this->assign(
            $user,
            $first,
            RestaurantRole::Owner
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);

        app(RestaurantContext::class)->authorize(
            $user,
            $second,
            'menu.manage'
        );
    }

    public function test_waiter_cannot_manage_payments(): void
    {
        $user = User::factory()->create();
        $restaurant = $this->restaurant('demo-one');

        $this->assign(
            $user,
            $restaurant,
            RestaurantRole::Waiter
        );

        $this->expectException(HttpException::class);

        app(RestaurantContext::class)->authorize(
            $user,
            $restaurant,
            'payments.manage'
        );
    }

    public function test_disabled_membership_is_denied(): void
    {
        $user = User::factory()->create();
        $restaurant = $this->restaurant('demo-one');

        $this->assign(
            $user,
            $restaurant,
            RestaurantRole::Owner,
            false
        );

        $this->expectException(HttpException::class);

        app(RestaurantContext::class)->authorize(
            $user,
            $restaurant,
            'menu.manage'
        );
    }

    public function test_disabled_restaurant_is_denied(): void
    {
        $user = User::factory()->create();
        $restaurant = $this->restaurant('demo-one');

        $this->assign(
            $user,
            $restaurant,
            RestaurantRole::Owner
        );

        $restaurant->update(['is_active' => false]);

        $this->expectException(HttpException::class);

        app(RestaurantContext::class)->authorize(
            $user,
            $restaurant,
            'menu.manage'
        );
    }

    public function test_kitchen_role_permissions(): void
    {
        $this->assertTrue(
            RestaurantRole::Kitchen->allows('kitchen.manage')
        );

        $this->assertFalse(
            RestaurantRole::Kitchen->allows('payments.manage')
        );

        $this->assertFalse(
            RestaurantRole::Kitchen->allows('staff.manage')
        );
    }
}
