<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class CartBrandAndGoToCartTest extends TestCase
{
    use CreatesCheckoutSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCheckoutSchema();

        Schema::dropIfExists('brands');
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::dropIfExists('home_sections');
        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        \App\Models\SiteSetting::create([
            'site_name' => 'BlindsMarket',
            'contact_email' => 'info@example.com',
            'contact_phone' => '0123456789',
        ]);
    }

    public function test_product_detail_changes_add_to_cart_button_to_go_to_cart_link_after_adding(): void
    {
        $blade = file_get_contents(resource_path('views/pages/product-detial.blade.php'));

        $this->assertNotFalse($blade);
        $this->assertStringContainsString("addToCartBtn.dataset.addedToCart = 'true';", $blade);
        $this->assertStringContainsString("addToCartBtn.setAttribute('href', '{{ route(\"cart\") }}');", $blade);
        $this->assertStringContainsString("addToCartBtn.innerHTML = '<span>Go to cart</span>';", $blade);
        $this->assertStringContainsString("if (this.dataset.addedToCart === 'true')", $blade);
        $this->assertStringNotContainsString('location.reload();', $blade);
    }

    public function test_cart_page_displays_brand_product_along_with_product_name(): void
    {
        $user = User::create([
            'name' => 'Cart Tester',
            'email' => 'cart-brand@example.com',
            'password' => bcrypt('secret'),
        ]);

        $brand = Brand::create([
            'name' => 'Sunwood',
            'slug' => 'sunwood',
        ]);

        $category = Category::create([
            'name' => 'Wooden Blinds',
            'slug' => 'wooden-blinds',
            'active' => true,
        ]);

        $product = Product::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Ash 35mm',
            'slug' => 'ash-35mm',
            'price' => 100.00,
            'is_active' => true,
        ]);

        Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'custom_price' => 120.00,
            'custom_attributes' => [
                'Width' => 410,
                'Height' => 1210,
                'Unit' => 'mm',
            ],
        ]);

        $response = $this->actingAs($user)->get(route('cart'));
        $response->assertOk();

        $cartView = $response->getContent();

        $this->assertStringContainsString('product-name', $cartView);
        $this->assertStringContainsString('Ash 35mm', $cartView);
        $this->assertStringContainsString('brand-product', $cartView);
        $this->assertStringContainsString('Sunwood', $cartView);
    }
}
