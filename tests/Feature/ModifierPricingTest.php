<?php

namespace Tests\Feature;

use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrProduct;
use App\Services\Restaurant\ModifierPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ModifierPricingTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $r = QrRestaurant::create([
            'name' => 'Modifier Test',
            'slug' => 'modifier-'.Str::random(12),
            'is_active' => true,
        ]);

        $category = $r->categories()->create([
            'name' => 'Test food',
            'is_active' => true,
        ]);

        $product = $r->products()->create([
            'qr_menu_category_id' => $category->id,
            'name' => 'Test burger',
            'price' => '25.00',
            'is_active' => true,
        ]);

        $group = DB::table('qr_modifier_groups')
            ->insertGetId([
                'restaurant_id' => $r->id,
                'product_id' => $product->id,
                'name' => 'Size',
                'name_ar' => 'الحجم',
                'min_choices' => 1,
                'max_choices' => 1,
                'is_active' => true,
            ]);

        $small = DB::table('qr_modifier_options')
            ->insertGetId([
                'restaurant_id' => $r->id,
                'group_id' => $group,
                'name' => 'Small',
                'price_cents' => 0,
                'is_active' => true,
            ]);

        $large = DB::table('qr_modifier_options')
            ->insertGetId([
                'restaurant_id' => $r->id,
                'group_id' => $group,
                'name' => 'Large',
                'name_ar' => 'كبير',
                'price_cents' => 1000,
                'is_active' => true,
            ]);

        $extras = DB::table('qr_modifier_groups')
            ->insertGetId([
                'restaurant_id' => $r->id,
                'product_id' => $product->id,
                'name' => 'Extras',
                'min_choices' => 0,
                'max_choices' => 2,
                'is_active' => true,
            ]);

        $cheese = DB::table('qr_modifier_options')
            ->insertGetId([
                'restaurant_id' => $r->id,
                'group_id' => $extras,
                'name' => 'Cheese',
                'price_cents' => 300,
                'is_active' => true,
            ]);

        return compact(
            'r', 'product', 'group',
            'small', 'large', 'cheese'
        );
    }

    private function calculate(array $f, array $ids): array
    {
        return DB::transaction(
            fn () => app(ModifierPricingService::class)
                ->calculate($f['r'], $f['product'], $ids)
        );
    }

    public function test_server_calculates_modifier_prices(): void
    {
        $f = $this->fixture();

        $result = $this->calculate(
            $f, [$f['large'], $f['cheese']]
        );

        $this->assertSame(
            2500, $result['base_price_cents']
        );

        $this->assertSame(
            1300, $result['modifier_total_cents']
        );

        $this->assertSame(
            3800, $result['unit_price_cents']
        );

        $this->assertCount(
            2, $result['modifier_snapshot']
        );
    }

    public function test_required_group_cannot_be_skipped(): void
    {
        $f = $this->fixture();

        $this->expectException(
            ValidationException::class
        );

        $this->calculate($f, []);
    }

    public function test_single_choice_limit(): void
    {
        $f = $this->fixture();

        $this->expectException(
            ValidationException::class
        );

        $this->calculate(
            $f, [$f['small'], $f['large']]
        );
    }

    public function test_duplicate_options_are_rejected(): void
    {
        $f = $this->fixture();

        $this->expectException(
            ValidationException::class
        );

        $this->calculate(
            $f, [$f['large'], $f['large']]
        );
    }

    public function test_disabled_options_are_rejected(): void
    {
        $f = $this->fixture();

        DB::table('qr_modifier_options')
            ->where('id', $f['large'])
            ->update(['is_active' => false]);

        $this->expectException(
            ValidationException::class
        );

        $this->calculate($f, [$f['large']]);
    }

    public function test_foreign_restaurant_option_is_rejected(): void
    {
        $f = $this->fixture();
        $foreign = $this->fixture();

        $this->expectException(
            ValidationException::class
        );

        $this->calculate(
            $f, [$f['small'], $foreign['cheese']]
        );
    }

    public function test_optional_options_can_be_skipped(): void
    {
        $f = $this->fixture();

        $result = $this->calculate(
            $f, [$f['small']]
        );

        $this->assertSame(
            2500, $result['unit_price_cents']
        );

        $this->assertSame(
            0, $result['modifier_total_cents']
        );
    }

    public function test_snapshot_preserves_calculated_values(): void
    {
        $f = $this->fixture();

        $before = $this->calculate(
            $f, [$f['large']]
        );

        DB::table('qr_modifier_options')
            ->where('id', $f['large'])
            ->update([
                'name' => 'Updated size',
                'price_cents' => 2000,
            ]);

        $after = $this->calculate(
            $f, [$f['large']]
        );

        $this->assertSame(
            3500, $before['unit_price_cents']
        );

        $this->assertSame(
            'Large',
            $before['modifier_snapshot'][0]['option_name']
        );

        $this->assertSame(
            4500, $after['unit_price_cents']
        );
    }
}
