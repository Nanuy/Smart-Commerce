<?php

namespace Tests\Feature;

use App\Models\Checkout;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end checks of the core rules: guest access, multi-seller checkout,
 * stock reservation, order lifecycle, seller verification and the chatbot.
 */
class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function buyer(): User
    {
        return User::where('email', 'buyer@smartcommerce.test')->first();
    }

    public function test_guests_can_browse_and_chat_but_not_use_the_cart(): void
    {
        $this->get('/')->assertOk()->assertSee('Dodol Garut Original');
        $this->get('/products/dodol-garut-original')->assertOk()->assertSee('Garut, Jawa Barat');
        $this->postJson('/chat', ['message' => 'snacks from West Java'])->assertOk()->assertJson(['intent' => 'product_search']);
        $this->get('/cart')->assertRedirect('/login');
    }

    public function test_every_page_renders_for_each_role(): void
    {
        $buyer = $this->buyer();
        foreach (['/', '/cart', '/checkout', '/orders', '/orders?tab=shipped', '/notifications', '/stores/dapur-siti-garut'] as $url) {
            $this->actingAs($buyer)->get($url)->assertOk();
        }
        $order = $buyer->orders()->first();
        $this->actingAs($buyer)->get("/orders/{$order->code}")->assertOk();

        $seller = User::where('email', 'siti@smartcommerce.test')->first();
        foreach (['/seller', '/seller/products', '/seller/products/new', '/seller/orders', '/seller/orders?tab=shipped'] as $url) {
            $this->actingAs($seller)->get($url)->assertOk();
        }

        $admin = User::where('email', 'admin@smartcommerce.test')->first();
        foreach (['/admin', '/admin/sellers', '/admin/users', '/admin/products', '/admin/faqs'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($buyer)->get('/admin')->assertForbidden();
    }

    public function test_checkout_splits_orders_per_store_and_reserves_stock(): void
    {
        $buyer = $this->buyer();
        $sambal = Product::where('slug', 'sambal-cibiuk')->first();
        $stockBefore = $sambal->stock;

        // Seeded cart: Sanjai (Sumatera Barat store) + Sambal (Jawa Barat store)
        $this->actingAs($buyer)->post('/checkout', ['address_id' => $buyer->addresses->first()->id])->assertRedirect();

        $checkout = Checkout::latest('id')->first();
        $this->assertCount(2, $checkout->orders);
        $this->assertSame($stockBefore - 1, $sambal->fresh()->stock);
        // Buyer lives in Jawa Barat: Rp10.000 from the Garut store, Rp20.000 from Bukittinggi.
        $this->assertSame(30000, $checkout->shipping_total);
        $this->assertSame(0, $buyer->cart->items()->count());

        $this->actingAs($buyer)->post("/checkout/{$checkout->code}/pay", ['method' => 'qris', 'outcome' => 'success'])
            ->assertRedirect("/checkout/{$checkout->code}/done");
        $this->assertTrue($checkout->orders()->get()->every(fn ($o) => $o->status === 'paid'));
    }

    public function test_cancelling_releases_stock_and_buyer_cannot_cancel_after_packing(): void
    {
        $buyer = $this->buyer();
        $unpaid = $buyer->orders()->where('status', 'unpaid')->first();
        $product = $unpaid->items->first()->product;
        $stock = $product->stock;

        $this->actingAs($buyer)->post("/orders/{$unpaid->code}/cancel", ['reason' => 'Changed my mind'])->assertRedirect();
        $this->assertSame('cancelled', $unpaid->fresh()->status);
        $this->assertSame($stock + $unpaid->items->first()->quantity, $product->fresh()->stock);

        $shipped = $buyer->orders()->where('status', 'shipped')->first();
        $this->actingAs($buyer)->post("/orders/{$shipped->code}/cancel", ['reason' => 'x']);
        $this->assertSame('shipped', $shipped->fresh()->status);
    }

    public function test_seller_lifecycle_requires_tracking_and_buyer_completes(): void
    {
        $buyer = $this->buyer();
        $order = Order::where('status', 'paid')->first();
        $seller = $order->store->owner;

        $this->actingAs($seller)->post("/seller/orders/{$order->code}/advance")->assertRedirect();
        $this->assertSame('processing', $order->fresh()->status);

        $this->actingAs($seller)->post("/seller/orders/{$order->code}/advance")->assertSessionHasErrors('tracking_number');
        $this->actingAs($seller)->post("/seller/orders/{$order->code}/advance", ['tracking_number' => 'JNT123'])->assertRedirect();
        $this->assertSame('shipped', $order->fresh()->status);

        $this->actingAs($buyer)->post("/orders/{$order->code}/received")->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_sellers_cannot_touch_other_stores(): void
    {
        $siti = User::where('email', 'siti@smartcommerce.test')->first();
        $basket = Product::where('slug', 'ata-grass-woven-basket')->first();
        $this->actingAs($siti)->get("/seller/products/{$basket->slug}/edit")->assertNotFound();
    }

    public function test_pending_store_is_gated_until_admin_approves(): void
    {
        $andi = User::where('email', 'andi@smartcommerce.test')->first();
        $this->actingAs($andi)->get('/seller')->assertRedirect('/sell/status');
        $this->get('/')->assertDontSee('Toraja Sapan Coffee');

        $admin = User::where('email', 'admin@smartcommerce.test')->first();
        $this->actingAs($admin)->post('/admin/sellers/'.$andi->store->slug.'/decide', ['decision' => 'rejected'])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post('/admin/sellers/'.$andi->store->slug.'/decide', ['decision' => 'approved'])->assertRedirect();

        $this->actingAs($andi->fresh())->get('/seller')->assertOk();
        $this->get('/')->assertSee('Toraja Sapan Coffee');
    }

    public function test_new_user_can_open_a_store(): void
    {
        $this->post('/register', ['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'password123', 'password_confirmation' => 'password123', 'intent' => 'sell'])
            ->assertRedirect('/sell');
        $this->post('/sell', [
            'name' => 'Batik Budi', 'province' => 'DI Yogyakarta', 'city' => 'Bantul',
            'bio' => 'Hand-drawn batik tulis from our family workshop in Bantul.', 'phone' => '081298765432', 'confirm_local' => '1',
        ])->assertRedirect('/sell/status');
        $this->assertSame('pending', Store::where('name', 'Batik Budi')->value('status'));
    }

    public function test_deleting_is_replaced_by_archiving(): void
    {
        $siti = User::where('email', 'siti@smartcommerce.test')->first();
        $dodol = Product::where('slug', 'dodol-garut-original')->first();
        $this->actingAs($siti)->patch("/seller/products/{$dodol->slug}/status", ['status' => 'archived'])->assertRedirect();
        $this->get('/products/dodol-garut-original')->assertNotFound();
        // The completed/shipped order still shows the product name.
        $this->actingAs($this->buyer())->get('/orders')->assertSee('Dodol Garut Original');
    }

    public function test_chatbot_routes_intents_and_never_dead_ends(): void
    {
        $ask = fn ($m, $extra = []) => $this->postJson('/chat', ['message' => $m] + $extra)->json();

        $this->assertSame('greeting', $ask('hello')['intent']);
        $this->assertSame('faq', $ask('how long is delivery?')['intent']);
        $this->assertSame('order_status', $ask('where is my order')['intent']);

        $r = $ask('coffee from Toraja'); // Toraja store is still pending
        $this->assertSame('product_search', $r['intent']);
        $this->assertStringContainsString('Kintamani', $r['html']);

        $r = $ask('rendang', ['product' => 'rendang-daging-kering-250g']);
        $this->assertSame('product_search', $r['intent']);

        $r = $ask('is it in stock?', ['product' => 'sambal-cibiuk']);
        $this->assertSame('product_question', $r['intent']);
        $this->assertStringContainsString('in stock', $r['html']);

        $this->assertStringNotContainsString('Opak Ketan', $ask('snacks from Garut')['html'], 'Sold-out products must not be recommended');
    }

    public function test_chatbot_tolerates_typos(): void
    {
        $ask = fn ($m) => $this->postJson('/chat', ['message' => $m])->json();

        $r = $ask('snaks from garutt');
        $this->assertSame('product_search', $r['intent']);
        $this->assertStringContainsString('Keripik Kaca', $r['html']);
        $this->assertStringContainsString('Showing results for', $r['html']);

        $this->assertStringContainsString('Rendang', $ask('rendnag')['html']);
        $this->assertStringContainsString('Kintamani', $ask('cofee from bali')['html']);
        $this->assertSame('faq', $ask('how lnog is delivry?')['intent']);
        $this->assertSame('order_status', $ask('wher is my ordr')['intent']);
    }

    public function test_chat_cards_ask_for_quantity_and_cart_accepts_it(): void
    {
        $html = $this->postJson('/chat', ['message' => 'snacks from Garut'])->json('html');
        $this->assertStringContainsString('data-qty-prompt', $html);

        $product = \App\Models\Product::where('slug', 'keripik-kaca-pedas')->first();
        $this->actingAs($this->buyer())->postJson("/cart/{$product->slug}", ['quantity' => 3])
            ->assertOk()->assertJson(['ok' => true, 'message' => '3 × Keripik Kaca Pedas added to your cart.']);
        $this->assertSame(3, $this->buyer()->cartOrCreate()->items()->where('product_id', $product->id)->value('quantity'));
    }

    public function test_uploaded_product_photo_is_reachable(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $product = \App\Models\Product::where('slug', 'sambal-cibiuk')->first();
        $this->actingAs($product->store->owner)->put("/seller/products/{$product->slug}", [
            'name' => $product->name, 'category_id' => $product->category_id, 'description' => $product->description.' Extra words here.',
            'origin_province' => $product->origin_province, 'origin_city' => $product->origin_city, 'price' => $product->price,
            'stock' => $product->stock, 'weight_grams' => $product->weight_grams,
            'image' => \Illuminate\Http\UploadedFile::fake()->image('photo.jpg', 400, 400),
        ])->assertRedirect();

        $path = $product->fresh()->image_path;
        $this->assertNotNull($path);
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('public')->exists($path));
        $this->get(route('media.show', ['path' => $path]))->assertOk();
        $this->get('/products/sambal-cibiuk')->assertSee(basename($path));
    }
}
