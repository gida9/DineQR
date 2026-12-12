<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DynamicRestaurantFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_waiter_orders_reach_kitchen_and_settle_one_table(): void
    {

        // Isolate throttling for this integration test only.
        $this->withoutMiddleware(
            \Illuminate\Routing\Middleware\ThrottleRequests::class
        );

        $this->withoutMiddleware(
            \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class
        );

        $owner = User::factory()->create();
        $r = QrRestaurant::create(['name'=>'Integration Cafe','slug'=>'integration-cafe','is_active'=>true]);
        DB::table('qr_restaurant_users')->insert(['restaurant_id'=>$r->id,'user_id'=>$owner->id,'role'=>'owner','is_active'=>true]);
        $this->actingAs($owner);
        $this->post(route('restaurants.menu.categories.store',$r->slug), ['name'=>'Burgers','name_ar'=>'برجر','sort_order'=>0,'is_active'=>1])->assertSessionHasNoErrors();
        $category=$r->categories()->firstOrFail();
        $this->post(route('restaurants.menu.products.store',$r->slug), ['qr_menu_category_id'=>$category->id,'name'=>'Integration Burger','name_ar'=>'برجر تجريبي','price'=>'25.50','sort_order'=>0,'is_active'=>1])->assertSessionHasNoErrors();
        $product=$r->products()->firstOrFail();
        $product->update(['is_active'=>true]);
        $this->post(route('restaurants.builder.publish',$r->slug),['published'=>1])->assertSessionHasNoErrors();
        $this->post(route('restaurants.tables.store',$r->slug),['name'=>'Integration Table','code'=>'IT01','capacity'=>4])->assertSessionHasNoErrors();
        $table=$r->tables()->firstOrFail();
        $token=$table->qrToken->token;
        $this->get(route('customer.table.menu',$token))->assertOk();
        $menu=$this->get(route('customer.table.browse',$token))->assertOk()->assertSee('Integration Burger');
        $ref=$menu->viewData('reference');
        $payload=['reference'=>$ref,'items'=>[['product_id'=>$product->id,'qty'=>2,'notes'=>'No onions','price'=>'0.01']]];
        $this->post(route('customer.order.store',$token),$payload)->assertRedirect(route('customer.order.show',$ref));
        $this->post(route('customer.order.store',$token),$payload)->assertRedirect();
        $a=$r->orders()->where('public_id',$ref)->firstOrFail();
        $this->assertEquals(51,$a->total);
        $this->assertEquals($table->id,$a->table_id);
        $this->assertSame('No onions',$a->items()->firstOrFail()->notes);
        $this->assertSame(1,$r->orders()->count());

        // DINEQR SERVICE INTEGRATION V5.2

        $serviceUrl = route(
            'customer.service.request', $token
        );

        $this->postJson($serviceUrl, [
            'type' => 'invalid'
        ])->assertUnprocessable();

        $this->post($serviceUrl, [
            'type' => 'waiter'
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post($serviceUrl, [
            'type' => 'waiter'
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount(
            'qr_service_requests', 1
        );

        $this->post($serviceUrl, [
            'type' => 'bill'
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount(
            'qr_service_requests', 2
        );

        $this->assertDatabaseHas(
            'qr_service_requests', [
                'restaurant_id' => $r->id,
                'session_id' => $a->session_id,
                'type' => 'waiter',
                'status' => 'pending',
            ]
        );

        $this->assertDatabaseHas(
            'qr_service_requests', [
                'restaurant_id' => $r->id,
                'session_id' => $a->session_id,
                'type' => 'bill',
                'status' => 'pending',
            ]
        );

        $this->assertEquals(0, $r->payments()->count());


        // DINEQR RATINGS V5.3

        $ratingUrl = route('customer.rating.store', $ref);

        $this->postJson($ratingUrl, [
            'rating' => 5
        ])->assertUnprocessable();

        $this->assertDatabaseCount('qr_ratings', 0);

        $product->update(['price'=>'30.00']);
        $this->assertEquals(51,$a->fresh()->total);
        $stations=[];
        foreach (['kitchen'=>'qr_kitchen_tokens','waiter'=>'qr_waiter_links'] as $kind=>$name) {
            $code=Str::random(48); $password=Str::random(20);
            $row=['restaurant_id'=>$r->id,'name'=>'Integration '.$kind,'code'=>$code,'password_hash'=>Hash::make($password),'is_active'=>true,'created_at'=>now(),'updated_at'=>now()];
            if ($kind==='kitchen') $row['token_hash']=hash('sha256',$code);
            DB::table($name)->insert($row);
            $stations[$kind]=$code;
            $this->post(route('stations.login',[$kind,$code]),['password'=>$password])->assertRedirect();
        }
        $waiter=$this->get(route('stations.open',['waiter',$stations['waiter']]))->assertOk();

        $feed = $this->getJson(
            route('stations.waiter-feed', $stations['waiter'])
        )->assertOk();

        $this->assertStringContainsString(
            'Integration Table',
            $feed->json('services_html')
        );

        $requests = DB::table('qr_service_requests')
            ->where('restaurant_id', $r->id)
            ->get();

        foreach ($requests as $item) {

            $this->postJson(route(
                'stations.services.resolve',
                [$stations['kitchen'], $item->id]
            ))->assertNotFound();

            $this->postJson(route(
                'stations.services.resolve',
                [$stations['waiter'], $item->id]
            ))->assertOk()->assertJson([
                'success' => true
            ]);

            $this->assertDatabaseHas(
                'qr_service_requests', [
                    'id' => $item->id,
                    'status' => 'resolved',
                    'resolved_by_name' => 'Integration waiter',
                ]
            );

            $resolved = DB::table('qr_service_requests')
                ->find($item->id);

            $this->assertNotNull($resolved->resolved_at);

            // Repeated resolution must remain idempotent.
            $this->postJson(route(
                'stations.services.resolve',
                [$stations['waiter'], $item->id]
            ))->assertOk();

            $this->assertEquals(
                $resolved->resolved_at,
                DB::table('qr_service_requests')
                    ->find($item->id)->resolved_at
            );
        }

        $this->assertEquals(
            0,
            DB::table('qr_service_requests')
                ->where('status', 'pending')->count()
        );

        // A different restaurant cannot resolve this request.
        $foreign = QrRestaurant::create([
            'name' => 'Foreign Cafe',
            'slug' => 'foreign-services-cafe',
            'is_active' => true,
        ]);

        $foreignCode = Str::random(48);
        $foreignPassword = Str::random(20);

        DB::table('qr_waiter_links')->insert([
            'restaurant_id' => $foreign->id,
            'name' => 'Foreign waiter',
            'code' => $foreignCode,
            'password_hash' => Hash::make($foreignPassword),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('stations.login', [
            'waiter', $foreignCode
        ]), [
            'password' => $foreignPassword,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->postJson(route(
            'stations.services.resolve',
            [$foreignCode, $requests->first()->id]
        ))->assertNotFound();

        $foreignFeed = $this->getJson(
            route('stations.waiter-feed', $foreignCode)
        )->assertOk();

        $this->assertStringNotContainsString(
            'Integration Table',
            $foreignFeed->json('services_html')
        );

        $wref=$waiter->viewData('reference');
        $this->post(route('stations.order',$stations['waiter']),['table_id'=>$table->id,'reference'=>$wref,'items'=>[['product_id'=>$product->id,'qty'=>1]]])->assertRedirect()->assertSessionHasNoErrors();
        $b=$r->orders()->where('public_id',$wref)->firstOrFail();
        $this->assertEquals($a->session_id,$b->session_id);
        $this->assertEquals(30,$b->total);
        $this->assertSame('Integration waiter',$b->waiter_name);
        $this->get(route('stations.feed',$stations['kitchen']))->assertOk()->assertSee('Integration Table')->assertSee('Integration waiter')->assertSee('Integration Burger');
        foreach ([$a,$b] as $order) {
            foreach (['accepted','preparing','ready'] as $status) {
                $this->post(route('stations.transition',['kitchen',$stations['kitchen'],$order->id]),['status'=>$status])->assertRedirect();
                $this->assertSame($status,$order->fresh()->status);
            }
            $this->post(route('stations.transition',['waiter',$stations['waiter'],$order->id]),['status'=>'served'])->assertRedirect();
            $this->assertSame('served',$order->fresh()->status);
        }
        $this->get(route('customer.order.show',$ref))->assertOk();
        $this->actingAs($owner)->post(route('restaurants.billing.pay',[$r->slug,$a->session_id]),['reference'=>(string)Str::uuid(),'method'=>'cash','mode'=>'full'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(81,$r->payments()->sum('amount'));
        $this->post(route('restaurants.billing.close',[$r->slug,$a->session_id]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('completed',$a->fresh()->status);
        $this->assertSame('completed',$b->fresh()->status);

        $this->assertFalse($table->sessions()->where('status','open')->exists());

        $this->get(route('customer.order.show', $ref))
            ->assertOk()
            ->assertSee('dq-star-picker', false);

        $this->postJson($ratingUrl, [
            'rating' => 6
        ])->assertUnprocessable();

        $this->postJson($ratingUrl, [
            'rating' => 0
        ])->assertUnprocessable();

        $this->post($ratingUrl, [
            'rating' => 4,
            'comment' => 'Excellent service',
        ])->assertRedirect(
            route('customer.order.show', $ref)
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('qr_ratings', [
            'restaurant_id' => $r->id,
            'order_id' => $a->id,
            'rating' => 4,
            'comment' => 'Excellent service',
        ]);

        $this->get(route('customer.order.show', $ref))
            ->assertOk()
            ->assertSee('Excellent service')
            ->assertDontSee('dq-star-picker', false);

        $this->postJson($ratingUrl, [
            'rating' => 1
        ])->assertConflict();

        $this->assertDatabaseCount('qr_ratings', 1);

        $this->postJson(
            route('customer.rating.store', $wref),
            ['rating' => 5]
        )->assertNotFound();

        $this->get(route(
            'restaurants.ratings.index',
            $r->slug
        ))->assertOk()
            ->assertSee('Excellent service');

        $this->get(route(
            'restaurants.ratings.index',
            $foreign->slug
        ))->assertForbidden();

        $this->get(route(
            'restaurants.ratings.index',
            ['restaurant' => $r->slug, 'rating' => 1]
        ))->assertOk()
            ->assertDontSee('Excellent service');

        $this->app['session']->forget(
            'dineqr.orders.'.$ref
        );

        $this->postJson($ratingUrl, [
            'rating' => 5
        ])->assertNotFound();

        $this->assertDatabaseCount('qr_ratings', 1);


        // Closed sessions cannot receive new service requests.
        $this->postJson($serviceUrl, [
            'type' => 'waiter'
        ])->assertForbidden();

        $this->assertDatabaseCount(
            'qr_service_requests', 2
        );


    }
}
