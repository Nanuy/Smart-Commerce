<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\Embeddings\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Reviews, semantic search, gift bundles, seller reports and certifications. */
class ProductFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $handle): User
    {
        return User::where('email', "$handle@smartcommerce.test")->first();
    }

    private function product(string $slug): Product
    {
        return Product::where('slug', $slug)->first();
    }

    private function ask(string $message, array $extra = []): array
    {
        return $this->postJson('/chat', ['message' => $message] + $extra)->json();
    }

    // ---------- 1. Reviews ----------

    public function test_buyer_reviews_once_and_only_from_a_completed_order(): void
    {
        $dewi = $this->user('buyer');
        $keripik = $this->product('keripik-kaca-pedas');
        $completed = $dewi->orders()->where('status', 'completed')->first();
        $before = $keripik->rating_count;

        $this->actingAs($dewi)->post(route('reviews.store', [$completed, $keripik]), ['rating' => 4, 'comment' => 'Nice and crunchy'])
            ->assertSessionHas('status');
        $this->assertSame($before + 1, $keripik->fresh()->rating_count);

        // Only once per product.
        $this->actingAs($dewi)->post(route('reviews.store', [$completed, $keripik]), ['rating' => 1])->assertSessionHas('error');
        $this->assertSame(1, ProductReview::where('user_id', $dewi->id)->where('product_id', $keripik->id)->count());

        // Not from an order that is not completed (the Wirawan order is only paid).
        $paid = $dewi->orders()->where('status', 'paid')->first();
        $basket = $paid->items->first()->product;
        $this->actingAs($dewi)->post(route('reviews.store', [$paid, $basket]), ['rating' => 5])->assertSessionHas('error');
        $this->assertSame(0, ProductReview::where('product_id', $basket->id)->count());

        // Not for a product that isn't in the order, and not for someone else's order.
        $this->actingAs($dewi)->post(route('reviews.store', [$completed, $this->product('sambal-cibiuk')]), ['rating' => 5])->assertNotFound();
        $budiOrder = $this->user('budi')->orders()->where('status', 'completed')->first();
        $this->actingAs($dewi)->post(route('reviews.store', [$budiOrder, $budiOrder->items->first()->product]), ['rating' => 5])->assertNotFound();
    }

    public function test_review_validation(): void
    {
        $ayu = $this->user('ayu');
        $order = $ayu->orders()->where('status', 'completed')->with('items.product')->get()
            ->first(fn ($o) => $o->items->contains(fn ($i) => ! ProductReview::where('user_id', $ayu->id)->where('product_id', $i->product_id)->exists()));
        $product = $order->items->first(fn ($i) => ! ProductReview::where('user_id', $ayu->id)->where('product_id', $i->product_id)->exists())->product;

        $this->actingAs($ayu)->post(route('reviews.store', [$order, $product]), ['rating' => 6])->assertSessionHasErrors('rating');
        $this->actingAs($ayu)->post(route('reviews.store', [$order, $product]), ['rating' => 0])->assertSessionHasErrors('rating');
        $this->actingAs($ayu)->post(route('reviews.store', [$order, $product]), ['rating' => 3, 'comment' => str_repeat('a', 501)])->assertSessionHasErrors('comment');
        $this->actingAs($ayu)->post(route('reviews.store', [$order, $product]), ['rating' => 3])->assertSessionHasNoErrors();
    }

    public function test_ratings_show_on_card_and_product_page_and_order_page(): void
    {
        $dodol = $this->product('dodol-garut-original');
        $this->assertSame(2, $dodol->rating_count);
        $this->assertEquals(4.5, $dodol->rating_avg);

        $this->get('/products/dodol-garut-original')->assertOk()
            ->assertSee('Rated 4.5 out of 5', false)->assertSee('Reply from Dapur Siti Garut')->assertSee('Verified purchase');
        $this->get('/')->assertSee('Rated 4.5 out of 5', false);

        $dewi = $this->user('buyer');
        $completed = $dewi->orders()->where('status', 'completed')->first();
        $this->actingAs($dewi)->get("/orders/{$completed->code}")->assertOk()
            ->assertSee('You reviewed this')   // dodol, reviewed in the seed
            ->assertSee('Post review');        // keripik, not yet reviewed
    }

    public function test_seller_replies_once_and_only_to_own_products(): void
    {
        $siti = $this->user('siti');
        $review = ProductReview::whereNull('seller_reply')->whereHas('product', fn ($q) => $q->where('store_id', $siti->store->id))->first();

        $this->actingAs($siti)->get('/seller/reviews')->assertOk()->assertSee($review->product->name);
        $this->actingAs($siti)->post(route('seller.reviews.reply', $review), ['reply' => 'Thank you!'])->assertSessionHas('status');
        $this->assertSame('Thank you!', $review->fresh()->seller_reply);

        $this->actingAs($siti)->post(route('seller.reviews.reply', $review), ['reply' => 'Changed my mind'])->assertSessionHas('error');
        $this->assertSame('Thank you!', $review->fresh()->seller_reply);

        $rinaReview = ProductReview::whereHas('product', fn ($q) => $q->where('store_id', $this->user('rina')->store->id))->first();
        $this->actingAs($siti)->post(route('seller.reviews.reply', $rinaReview), ['reply' => 'Hi'])->assertNotFound();

        $this->assertTrue($review->user->userNotifications()->where('title', 'The seller replied')->exists());
    }

    public function test_chatbot_sorts_by_rating_for_best_rated_and_terbaik(): void
    {
        foreach (['best rated snacks', 'snacks terbaik'] as $message) {
            $r = $this->ask($message);
            $this->assertSame('product_search', $r['intent'], $message);
            $this->assertStringContainsString('best rated first', $r['html'], $message);
            // Keripik Kaca Pedas / Sanjai (5.0) must come before Kerupuk Kulit Sapi (3.0).
            $this->assertLessThan(strpos($r['html'], 'Kerupuk Kulit Sapi'), strpos($r['html'], 'Keripik'), $message);
        }
    }

    // ---------- 2. Semantic search ----------

    public function test_semantic_search_is_the_fallback_after_filter_search(): void
    {
        // Filter search alone finds nothing for these words; the semantic step does.
        $r = $this->ask('sweet treat for grandma');
        $this->assertSame('product_search', $r['intent']);
        $this->assertStringContainsString('look closest to what you described', $r['html']);
        $this->assertStringContainsString('Galamai Payakumbuh', $r['html']);

        $r = $this->ask('wooden home decoration');
        $this->assertStringContainsString('Frangipani Wall Decor', $r['html']);
        $this->assertStringNotContainsString('Sambal Cibiuk', $r['html']);
        $this->assertStringNotContainsString('Showing results for', $r['html'], 'Real words must not be "corrected"');

        $r = $this->ask('kain untuk upacara adat'); // Indonesian, no exact word match
        $this->assertStringContainsString('Endek Bali Scarf', $r['html']);

        // The exact filter search still runs first: these words appear in Galamai's description.
        $r = $this->ask('something chewy with palm sugar');
        $this->assertStringContainsString('Galamai Payakumbuh', $r['html']);
        $this->assertStringNotContainsString('look closest', $r['html']);

        // Unrelated requests do not produce random products.
        $this->assertStringNotContainsString('chat-card', $this->ask('laptop charger')['html']);
    }

    public function test_embeddings_are_stored_and_refreshed(): void
    {
        $p = $this->product('sambal-cibiuk');
        $this->assertSame('local-v1', $p->embedding['model']);
        $this->assertCount(512, $p->embedding['vector']);

        $p->update(['description' => 'A completely new description of this green chilli sambal.']);
        $this->assertNull($p->fresh()->embedding, 'Changing the text must drop the stale vector');

        $this->artisan('products:embed')->expectsOutputToContain('Embedded 1 product(s).')->assertSuccessful();
        $this->assertNotNull($p->fresh()->embedding);
        $this->artisan('products:embed')->expectsOutputToContain('already have current embeddings')->assertSuccessful();
        $this->artisan('products:embed --force')->assertSuccessful();

        $this->assertEqualsWithDelta(1.0, EmbeddingService::cosine([1, 2, 3], [2, 4, 6]), 1e-9);
        $this->assertSame(0.0, EmbeddingService::cosine([1, 0], [1, 0, 0]), 'Mismatched dimensions never match');
    }

    // ---------- 3. Gift bundle ----------

    public function test_gift_bundle_picks_one_store_within_budget_with_different_categories(): void
    {
        $r = $this->ask('gift set from West Sumatra under 200k');
        $this->assertSame('gift_bundle', $r['intent']);
        $this->assertStringContainsString('Add all to cart', $r['html']);
        $this->assertStringContainsString('Rumah Rendang Rina', $r['html']);

        $ids = \App\Models\ChatSession::latest('id')->first()->context['bundle_ids'];
        $products = Product::whereIn('id', $ids)->get();
        $this->assertGreaterThanOrEqual(2, $products->count());
        $this->assertLessThanOrEqual(4, $products->count());
        $this->assertCount(1, $products->pluck('store_id')->unique(), 'One store only');
        $this->assertLessThanOrEqual(200000, $products->sum('price'));
        $this->assertCount($products->count(), $products->pluck('category_id')->unique(), 'Different categories preferred');
        $this->assertStringNotContainsString('Songket', $r['html'], 'Over-budget product excluded');

        $this->assertSame('gift_bundle', $this->ask('paket hadiah dari Bali di bawah 300rb')['intent']);
        // Cheapest West Sumatra pair is 55k.
        $this->assertStringContainsString('put together a gift set of 2 or more products', $this->ask('gift set from West Sumatra under 40k')['html']);
    }

    public function test_add_all_puts_the_whole_bundle_in_the_cart(): void
    {
        // Guests are asked to log in.
        $this->ask('gift set from West Sumatra under 200k');
        $this->assertStringContainsString('log in', $this->ask('Add all to cart')['html']);

        $budi = $this->user('budi');
        $this->actingAs($budi);
        $this->ask('gift set from West Sumatra under 200k');
        $ids = \App\Models\ChatSession::latest('id')->first()->context['bundle_ids'];

        $r = $this->ask('Add all to cart');
        $this->assertSame('cart_action', $r['intent']);
        $this->assertStringContainsString('Added '.count($ids).' products to your cart', $r['html']);
        $this->assertStringContainsString('View my cart', $r['html']);
        $this->assertEqualsCanonicalizing($ids, $budi->fresh()->cart->items()->pluck('product_id')->all());

        // The bundle is used up; a second "add all" does not add it twice.
        $this->assertStringContainsString('no gift set to add', $this->ask('add all')['html']);
    }

    // ---------- 4. Seller reports ----------

    public function test_seller_reports(): void
    {
        $siti = $this->user('siti');
        $this->actingAs($siti)->get('/seller/reports')->assertOk()
            ->assertSee('Revenue per week')->assertSee('Top 5 products by quantity')->assertSee('Dodol Garut Original')
            ->assertSee('DKI Jakarta')->assertSee('Last 30 days');
        $this->actingAs($siti)->get('/seller/reports?days=90')->assertOk()->assertSee('Jawa Timur');
        $this->actingAs($siti)->get('/seller/reports?days=7')->assertOk(); // invalid falls back to 30

        // Unpaid and cancelled orders are not counted.
        $ninety = $this->actingAs($siti)->get('/seller/reports?days=90')->viewData('totals');
        $expected = $siti->store->orders()->whereIn('status', ['paid', 'processing', 'shipped', 'completed'])
            ->where('paid_at', '>=', now()->subDays(90)->startOfDay())->sum('subtotal');
        $this->assertEquals($expected, $ninety['revenue']);

        // Non-sellers are sent to seller onboarding.
        $this->actingAs($this->user('buyer'))->get('/seller/reports')->assertRedirect();
    }

    // ---------- 5. Certifications ----------

    public function test_only_verified_certifications_show_as_badges(): void
    {
        $badges = fn (string $slug) => $this->get("/products/$slug")->viewData('product')->verifiedCertifications->pluck('type')->sort()->values()->all();

        $this->get('/products/dodol-garut-original')->assertSee('Halal MUI')->assertSee('ID32110000123450521')->assertSee('PIRT');
        $this->assertSame(['halal_mui', 'pirt'], $badges('dodol-garut-original'));
        $this->assertSame([], $badges('keripik-sanjai-balado'), 'Pending must not show');
        $this->assertSame([], $badges('keripik-kaca-pedas'), 'Rejected must not show');
        $this->get('/')->assertSee('badge-cert', false);
    }

    public function test_chatbot_answers_halal_from_verified_data_then_faq(): void
    {
        $r = $this->ask('is it halal?', ['product' => 'dodol-garut-original']);
        $this->assertSame('product_question', $r['intent']);
        $this->assertStringContainsString('verified Halal certificate', $r['html']);
        $this->assertStringContainsString('ID32110000123450521', $r['html']);

        // Pending certificate: falls back to the seller's FAQ, clearly labelled as unverified.
        $r = $this->ask('is it halal?', ['product' => 'keripik-sanjai-balado']);
        $this->assertStringContainsString('The seller says', $r['html']);
        $this->assertStringContainsString('no verified Halal MUI certificate', $r['html']);

        // Neither a certificate nor an FAQ.
        $r = $this->ask('is it halal?', ['product' => 'ata-grass-woven-basket']);
        $this->assertStringContainsString('no verified Halal MUI certificate on file', $r['html']);

        $this->assertStringContainsString('MD 224513001234', $this->ask('is it BPOM registered?', ['product' => 'rendang-daging-kering-250g'])['html']);
    }

    public function test_seller_submits_and_admin_verifies_certification(): void
    {
        Storage::fake('local');
        $siti = $this->user('siti');
        $admin = User::where('role', 'admin')->first();
        $p = $this->product('kerupuk-kulit-sapi');
        $form = fn (array $certs) => [
            'name' => $p->name, 'category_id' => $p->category_id, 'description' => $p->description,
            'origin_province' => $p->origin_province, 'origin_city' => $p->origin_city, 'price' => $p->price,
            'stock' => $p->stock, 'weight_grams' => $p->weight_grams, 'certs' => $certs,
        ];

        $this->actingAs($siti)->put("/seller/products/{$p->slug}", $form([
            'halal_mui' => ['number' => 'ID32110000111110001', 'document' => UploadedFile::fake()->create('halal.pdf', 200, 'application/pdf')],
            'pirt' => ['number' => ''], 'bpom' => ['number' => ''],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $cert = $p->certifications()->where('type', 'halal_mui')->first();
        $this->assertSame('pending', $cert->status);
        $this->assertTrue(Storage::disk('local')->exists($cert->document_path));
        $shown = fn () => $this->get('/products/kerupuk-kulit-sapi')->viewData('product')->verifiedCertifications->isNotEmpty();
        $this->assertFalse($shown());

        // Document is private: admin and the owning seller only.
        $this->actingAs($admin)->get(route('admin.certifications.document', $cert))->assertOk();
        $this->actingAs($siti)->get(route('seller.certifications.document', $cert))->assertOk();
        $this->actingAs($this->user('rina'))->get(route('seller.certifications.document', $cert))->assertNotFound();
        $this->actingAs($this->user('buyer'))->get(route('admin.certifications.document', $cert))->assertForbidden();

        $this->actingAs($admin)->get('/admin/certifications')->assertOk()->assertSee('Kerupuk Kulit Sapi');
        $this->actingAs($admin)->post(route('admin.certifications.decide', $cert), ['decision' => 'rejected'])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('admin.certifications.decide', $cert), ['decision' => 'verified'])->assertSessionHas('status');
        $this->assertSame('verified', $cert->fresh()->status);
        $this->assertTrue($shown());
        $this->get('/products/kerupuk-kulit-sapi')->assertSee('ID32110000111110001');

        // Changing the number sends it back for verification; an empty number removes it.
        $this->actingAs($siti)->put("/seller/products/{$p->slug}", $form(['halal_mui' => ['number' => 'ID32110000111110002']]))->assertRedirect();
        $this->assertSame('pending', $cert->fresh()->status);
        $this->actingAs($siti)->put("/seller/products/{$p->slug}", $form(['halal_mui' => ['number' => '']]))->assertRedirect();
        $this->assertNull($cert->fresh());

        // A document without a number is rejected; bad file types too.
        $this->actingAs($siti)->put("/seller/products/{$p->slug}", $form(['pirt' => ['number' => '', 'document' => UploadedFile::fake()->create('p.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('certs.pirt.number');
        $this->actingAs($siti)->put("/seller/products/{$p->slug}", $form(['pirt' => ['number' => '123', 'document' => UploadedFile::fake()->create('p.exe', 10)]]))
            ->assertSessionHasErrors('certs.pirt.document');
    }

    public function test_updating_without_cert_fields_keeps_certifications(): void
    {
        $siti = $this->user('siti');
        $p = $this->product('sambal-cibiuk');
        $this->actingAs($siti)->put("/seller/products/{$p->slug}", [
            'name' => $p->name, 'category_id' => $p->category_id, 'description' => $p->description,
            'origin_province' => $p->origin_province, 'origin_city' => $p->origin_city, 'price' => $p->price,
            'stock' => $p->stock, 'weight_grams' => $p->weight_grams,
        ])->assertRedirect();
        $this->assertSame('verified', $p->certifications()->where('type', 'pirt')->value('status'));
    }

    public function test_new_pages_render(): void
    {
        $this->actingAs($this->user('siti'));
        foreach (['/seller/reviews', '/seller/reviews?filter=unanswered', '/seller/reports', '/seller/reports?days=90', '/seller/products/dodol-garut-original/edit'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs(User::where('role', 'admin')->first());
        foreach (['/admin/certifications', '/admin/certifications?status=verified', '/admin/certifications?status=rejected'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
