<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
final class FixedShareBillingTest extends TestCase {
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


    public function test_fixed_rounding_and_settlement(): void {
        $f=$this->fixture(); $this->actingAs($f['user']);
        $args=[$f['slug'],$f['session']];
        $this->post(route('restaurants.billing.shares.create',$args),['parts'=>3])->assertRedirect();
        $shares=DB::table('qr_table_bill_shares')->orderBy('number')->get();
        $this->assertSame([3334,3333,3333],$shares->pluck('amount_cents')->map(fn($v)=>(int)$v)->all());
        $this->post(route('restaurants.billing.pay',$args),['reference'=>(string)Str::uuid(),'method'=>'cash','mode'=>'full'])->assertStatus(422);
        foreach($shares as $s) {
            $this->post(route('restaurants.billing.shares.pay',[...$args,$s->id]),['method'=>'cash'])->assertRedirect();
            $this->post(route('restaurants.billing.shares.pay',[...$args,$s->id]),['method'=>'cash'])->assertRedirect();
        }
        $this->assertEquals(100,DB::table('qr_payments')->sum('amount'));
        $this->assertEquals(3,DB::table('qr_table_bill_shares')->whereNotNull('paid_at')->count());
        $this->post(route('restaurants.billing.shares.cancel',$args))->assertStatus(422);
        $this->post(route('restaurants.billing.close',$args))->assertRedirect();
        $this->assertDatabaseHas('qr_table_sessions',['id'=>$f['session'],'status'=>'closed']);
    }
    public function test_waiter_cannot_split(): void {
        $f=$this->fixture('waiter');
        $this->actingAs($f['user'])->post(route('restaurants.billing.shares.create',[$f['slug'],$f['session']]),['parts'=>3])->assertForbidden();
    }
    public function test_unpaid_split_can_be_cancelled(): void {
        $f=$this->fixture(); $this->actingAs($f['user']); $args=[$f['slug'],$f['session']];
        $this->post(route('restaurants.billing.shares.create',$args),['parts'=>2])->assertRedirect();
        $this->post(route('restaurants.billing.shares.cancel',$args))->assertRedirect();
        $this->assertDatabaseCount('qr_table_bill_shares',0);
    }
}
