<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestaurantWideThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_saved_theme_applies_to_existing_and_future_table_qrs(): void
    {
        $user = User::factory()->create();
        $r = QrRestaurant::create(['name'=>'Shared Menu','slug'=>'shared-menu-test','is_active'=>true]);
        DB::table('qr_restaurant_users')->insert(['restaurant_id'=>$r->id,'user_id'=>$user->id,'role'=>'owner','is_active'=>true]);
        $category = $r->categories()->create(['name'=>'Meals','is_active'=>true]);
        $r->products()->create(['qr_menu_category_id'=>$category->id,'name'=>'Shared Burger','price'=>25,'is_active'=>true]);
        $this->actingAs($user);
        $this->post(route('restaurants.builder.publish',$r->slug),['published'=>1])->assertSessionHasNoErrors();
        $create = function ($n) use ($r) {
            $this->post(route('restaurants.tables.store',$r->slug),['name'=>'Dining '.$n,'code'=>'T'.$n,'capacity'=>4])->assertSessionHasNoErrors();
            return $r->tables()->where('code','T'.$n)->firstOrFail()->qrToken->token;
        };
        $a=$create(1); $b=$create(2);
        $this->assertNotSame($a,$b);
        $colors=array_fill_keys(['primary_color','secondary_color','background_color','text_color','header_bg_color','header_text_color','category_bg_color','category_text_color','heading_color','button_bg_color','button_text_color','price_color','muted_text_color'],'#123abc');
        $settings=$colors+['font_family'=>'system','font_size_base'=>16,'font_weight'=>400,'heading_font_size'=>24,'description_font_size'=>14,'logo_size'=>60,'layout_mode'=>'full','left_width'=>50,'background_opacity'=>1,'logo_alignment'=>'right','logo_card'=>0,'customer_layout'=>'premium'];
        $this->put(route('restaurants.builder.update',$r->slug),$settings)->assertSessionHasNoErrors();
        $this->putJson(route('restaurants.builder.update',$r->slug),array_replace($settings,['customer_layout'=>'invalid']))->assertUnprocessable();
        foreach (['visual','clean','premium'] as $layout) {
            $this->put(route('restaurants.builder.update',$r->slug),array_replace($settings,['customer_layout'=>$layout]))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('qr_theme_settings',['restaurant_id'=>$r->id,'customer_layout'=>$layout]);
            foreach ([$a, $b] as $token) {
                $this->get(route('customer.table.browse',$token))->assertOk()->assertSee('data-customer-layout="'.$layout.'"',false)->assertSee('dq-dish-media',false);
            }
            $this->get(route('customer.menu',$r->slug))->assertOk()->assertSee('data-customer-layout="'.$layout.'"',false)->assertSee('dq-dish-media',false);
            $this->get(route('restaurants.design-preview',$r->slug))->assertOk()->assertSee('data-customer-layout="'.$layout.'"',false)->assertSee('dq-dish-media',false);
        }
        $c=$create(3);
        $this->assertDatabaseCount('qr_theme_settings',1);
        $this->assertDatabaseHas('qr_theme_settings',['restaurant_id'=>$r->id,'customer_layout'=>'premium']);
        $this->assertDatabaseHas('qr_theme_settings',['restaurant_id'=>$r->id,'logo_alignment'=>'right','logo_card'=>0]);
        foreach ([$a,$b,$c] as $i=>$token) {
            $this->get(route('customer.table.menu',$token))->assertOk()->assertSee('Dining '.($i+1))->assertSee('logo_alignment')->assertSee('right')->assertSee('#123abc')->assertSee(route('customer.table.browse',$token))->assertSee(route('customer.table.bill',$token));
            $this->get(route('customer.table.browse',$token))->assertOk()->assertSee('Shared Burger')->assertSee('#123abc')->assertSee('customer_layout')->assertSee('premium')->assertSee('dq-app-cart',false)->assertDontSee('dq-customer-navigation',false)->assertSee('dq-smart-cart',false);
            $this->get(route('customer.table.browse',['token'=>$token,'step'=>'cart']))->assertOk()->assertSee('dq-app-bill-link',false)->assertSee('dq-cart-page',false);
            $this->get(route('customer.table.bill',$token))->assertOk()->assertSee('#123abc');
        }
        $this->get(route('customer.menu',$r->slug))->assertOk()->assertSee('Shared Burger')->assertSee('#123abc');
        $this->assertSame($a,$r->tables()->where('code','T1')->firstOrFail()->qrToken->token);
        $this->assertSame($b,$r->tables()->where('code','T2')->firstOrFail()->qrToken->token);
    }

    public function test_remove_media_persists_and_deletes_saved_files(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $user = User::factory()->create();
        $r = QrRestaurant::create(['name'=>'Media','slug'=>'media-test','is_active'=>true]);
        DB::table('qr_restaurant_users')->insert(['restaurant_id'=>$r->id,'user_id'=>$user->id,'role'=>'owner','is_active'=>true]);
        $path = 'dineqr/themes/'.$r->id.'/old.png';
        \Illuminate\Support\Facades\Storage::disk('public')->put($path,'example');
        $r->themeSetting()->create(['menu_icon_path'=>$path,'background_image'=>$path]);
        $colors=array_fill_keys(['primary_color','secondary_color','background_color','text_color','header_bg_color','header_text_color','category_bg_color','category_text_color','heading_color','button_bg_color','button_text_color','price_color','muted_text_color'],'#123abc');
        $settings=$colors+['font_family'=>'system','font_size_base'=>16,'font_weight'=>400,'heading_font_size'=>24,'description_font_size'=>14,'logo_size'=>60,'layout_mode'=>'full','left_width'=>50,'background_opacity'=>1,'logo_alignment'=>'center','logo_card'=>0,'remove_menu_icon'=>1,'remove_background'=>1];
        $this->actingAs($user)->put(route('restaurants.builder.update',$r->slug),$settings)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('qr_theme_settings',['restaurant_id'=>$r->id,'menu_icon_path'=>null,'background_image'=>null]);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($path);
    }
}
