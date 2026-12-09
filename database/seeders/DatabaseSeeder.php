<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Store;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo data. Every account uses the password "password".
 *
 *   admin@smartcommerce.test   administrator
 *   siti@smartcommerce.test    seller, approved store in Garut (Jawa Barat)
 *   made@smartcommerce.test    seller, approved store in Gianyar (Bali)
 *   rina@smartcommerce.test    seller, approved store in Bukittinggi (Sumatera Barat)
 *   andi@smartcommerce.test    seller, store waiting for admin approval
 *   buyer@smartcommerce.test   buyer with an address and some orders
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Platform Admin', 'email' => 'admin@smartcommerce.test', 'password' => 'password', 'role' => 'admin']);

        $cats = collect([
            ['Snacks', 'snack,snacks,camilan,cemilan,keripik,kerupuk,chips,crackers,makanan ringan'],
            ['Cakes & Sweets', 'cake,cakes,kue,dodol,sweet,sweets,manis,dessert,bolu'],
            ['Coffee & Tea', 'coffee,kopi,tea,teh,drink,minuman,beans'],
            ['Spices & Sambal', 'spice,spices,bumbu,sambal,rempah,chili,cabai,seasoning'],
            ['Batik & Textiles', 'batik,kain,fabric,textile,tenun,songket,shirt,kemeja,scarf,syal'],
            ['Handicrafts', 'craft,crafts,kerajinan,handmade,anyaman,souvenir,decor,dekorasi,wood,kayu,basket'],
        ])->mapWithKeys(fn ($c) => [$c[0] => Category::create([
            'name' => $c[0], 'slug' => Str::slug($c[0]), 'keywords' => $c[1],
        ])]);

        $siti = $this->seller('Siti Rahmawati', 'siti', 'Dapur Siti Garut', 'Jawa Barat', 'Garut',
            'Home kitchen making Garut specialities since 2015, using recipes from my grandmother.');
        $made = $this->seller('Made Wirawan', 'made', 'Wirawan Craft Bali', 'Bali', 'Gianyar',
            'Family workshop of woodcarvers and weavers in Gianyar.');
        $rina = $this->seller('Rina Marlina', 'rina', 'Rumah Rendang Rina', 'Sumatera Barat', 'Bukittinggi',
            'Minang kitchen producing dry rendang and traditional snacks.');
        $andi = $this->seller('Andi Saputra', 'andi', 'Kopi Toraja Andi', 'Sulawesi Selatan', 'Tana Toraja',
            'Small coffee farm cooperative in Toraja highlands.', 'pending');

        $products = [
            [$siti, 'Snacks', 'Dodol Garut Original', 'Soft sticky rice and palm sugar sweet, wrapped individually.', 'Dodol has been made in Garut since the 1920s; ours is stirred by hand for 6 hours.', 'Jawa Barat', 'Garut', 28000, 40, 'Cakes & Sweets'],
            [$siti, 'Snacks', 'Keripik Kaca Pedas', 'Thin, glassy cassava crackers with spicy seasoning.', null, 'Jawa Barat', 'Garut', 15000, 60],
            [$siti, 'Snacks', 'Opak Ketan Bakar', 'Grilled sticky rice crackers, lightly salted.', null, 'Jawa Barat', 'Garut', 18000, 0],
            [$siti, 'Spices & Sambal', 'Sambal Cibiuk', 'Fresh green-chilli sambal from the village of Cibiuk.', 'Cibiuk sambal is a Garut heritage recipe using green tomatoes and leunca.', 'Jawa Barat', 'Garut', 32000, 25],
            [$siti, 'Snacks', 'Kerupuk Kulit Sapi', 'Crunchy beef-skin crackers, a Sundanese favourite.', null, 'Jawa Barat', 'Tasikmalaya', 35000, 12],
            [$made, 'Handicrafts', 'Ata Grass Woven Basket', 'Round basket hand-woven from ata grass, 20 cm.', 'Ata weaving comes from Tenganan village; each basket takes 3 days.', 'Bali', 'Karangasem', 145000, 8],
            [$made, 'Handicrafts', 'Hand-carved Frangipani Wall Decor', 'Suar wood carving, natural finish, 30 x 30 cm.', null, 'Bali', 'Gianyar', 210000, 5],
            [$made, 'Batik & Textiles', 'Endek Bali Scarf', 'Ikat-woven endek scarf, cotton, 180 x 50 cm.', 'Endek is the traditional ikat cloth of Bali, worn at ceremonies.', 'Bali', 'Klungkung', 175000, 10],
            [$made, 'Coffee & Tea', 'Kintamani Arabica Beans 200g', 'Single-origin arabica with citrus notes, medium roast.', null, 'Bali', 'Bangli', 95000, 20],
            [$rina, 'Spices & Sambal', 'Rendang Daging Kering 250g', 'Dry beef rendang, cooked 8 hours, keeps 3 months.', 'Rendang is the signature dish of the Minangkabau people.', 'Sumatera Barat', 'Bukittinggi', 120000, 15],
            [$rina, 'Snacks', 'Keripik Sanjai Balado', 'Cassava chips coated in sweet-spicy balado chilli.', 'Sanjai is a village in Bukittinggi famous for these chips.', 'Sumatera Barat', 'Bukittinggi', 25000, 50],
            [$rina, 'Cakes & Sweets', 'Galamai Payakumbuh', 'Chewy palm-sugar and coconut sweet, Minang style.', null, 'Sumatera Barat', 'Payakumbuh', 30000, 18],
            [$rina, 'Batik & Textiles', 'Songket Pandai Sikek Runner', 'Hand-woven songket table runner with gold thread.', null, 'Sumatera Barat', 'Tanah Datar', 350000, 3],
            [$andi, 'Coffee & Tea', 'Toraja Sapan Coffee 250g', 'Highland arabica, earthy and full-bodied.', null, 'Sulawesi Selatan', 'Tana Toraja', 110000, 30],
        ];

        foreach ($products as $p) {
            [$store, $cat, $name, $desc, $story, $prov, $city, $price, $stock] = $p;
            $category = $cats[$p[9] ?? $cat];
            $product = $store->products()->create([
                'category_id' => $category->id, 'name' => $name, 'slug' => Str::slug($name),
                'description' => $desc, 'local_story' => $story, 'origin_province' => $prov,
                'origin_city' => $city, 'price' => $price, 'stock' => $stock, 'sold_count' => random_int(0, 120),
            ]);
            if ($category->name === 'Snacks' || $category->name === 'Cakes & Sweets') {
                $product->faqs()->createMany([
                    ['question' => 'Is it halal?', 'answer' => 'Yes, made in a halal home kitchen with halal ingredients.'],
                    ['question' => 'How long does it keep?', 'answer' => 'About 2 months unopened, stored in a cool dry place.'],
                ]);
            }
        }

        Faq::insert(collect([
            ['How long does delivery take?', 'Sellers ship within 2 working days after payment. Delivery usually takes 2-5 days within Java and 4-8 days to other islands.', 'delivery,shipping,kirim,pengiriman,how long,berapa lama,arrive,sampai'],
            ['How is shipping cost calculated?', 'Each store ships separately. Shipping is Rp10.000 when the store is in the same province as you, and Rp20.000 otherwise.', 'shipping cost,ongkir,ongkos kirim,fee,biaya'],
            ['Which payment methods are available?', 'This prototype uses a simulated payment step. You can choose bank transfer, e-wallet or QRIS; no real money is charged.', 'pay,payment,bayar,pembayaran,transfer,qris,ewallet'],
            ['Can I cancel my order?', 'Yes, until the seller starts packing it. Open the order and choose Cancel order. Your stock reservation is released straight away.', 'cancel,batal,batalkan,refund'],
            ['How do I become a seller?', 'Open "Sell on Smart Commerce" from your account menu and fill in your store details. An admin checks that you are a local producer, usually within one working day.', 'sell,seller,jual,penjual,open store,buka toko'],
        ])->map(fn ($f) => ['question' => $f[0], 'answer' => $f[1], 'keywords' => $f[2], 'created_at' => now(), 'updated_at' => now()])->all());

        $buyer = User::create(['name' => 'Dewi Lestari', 'email' => 'buyer@smartcommerce.test', 'password' => 'password', 'phone' => '081234567890']);
        $address = $buyer->addresses()->create([
            'label' => 'Home', 'recipient_name' => 'Dewi Lestari', 'phone' => '081234567890',
            'street' => 'Jl. Merdeka No. 12', 'city' => 'Bandung', 'province' => 'Jawa Barat',
            'postal_code' => '40111', 'is_default' => true,
        ]);

        // A few orders so every screen has something to show.
        $checkouts = app(CheckoutService::class);
        $orders = app(OrderService::class);
        $cart = $buyer->cartOrCreate();

        $add = function (string $slug, int $qty) use ($cart) {
            $product = \App\Models\Product::where('slug', $slug)->first();
            $cart->items()->create(['product_id' => $product->id, 'quantity' => $qty, 'price_when_added' => $product->price]);
        };

        $add('dodol-garut-original', 2);
        $add('ata-grass-woven-basket', 1);
        $checkout = $checkouts->placeOrder($buyer->fresh(), $address);
        $checkouts->pay($checkout, 'qris');
        $first = $checkout->orders()->whereHas('store', fn ($q) => $q->where('name', 'Dapur Siti Garut'))->first();
        $orders->advance($first, 'processing');
        $orders->advance($first->fresh(), 'shipped', 'JNE0012345678');

        $add('rendang-daging-kering-250g', 1);
        $checkouts->placeOrder($buyer->fresh(), $address); // left unpaid on purpose

        // An older, completed Garut order, so the demo buyer can leave reviews.
        $add('dodol-garut-original', 1);
        $add('keripik-kaca-pedas', 2);
        $past = $checkouts->placeOrder($buyer->fresh(), $address);
        $checkouts->pay($past, 'ewallet');
        $pastOrder = $past->orders()->first();
        $orders->advance($pastOrder, 'processing');
        $orders->advance($pastOrder->fresh(), 'shipped', 'JNE0011122233');
        $orders->advance($pastOrder->fresh(), 'completed');
        $when = now()->subDays(20);
        $pastOrder->forceFill(['created_at' => $when, 'paid_at' => $when, 'processing_at' => $when, 'shipped_at' => $when->copy()->addDay(), 'completed_at' => $when->copy()->addDays(3)])->saveQuietly();

        $this->seedSalesHistory($checkouts, $orders);
        $this->seedReviews();
        $this->seedCertifications();

        // Cart for the demo: items from two stores.
        $add('keripik-sanjai-balado', 3);
        $add('sambal-cibiuk', 1);

        // Embeddings for the chatbot's semantic search (offline "local" driver by default).
        try {
            app(\App\Services\Embeddings\EmbeddingService::class)->embedMissing();
        } catch (\Throwable $e) {
            $this->command?->warn('Skipped product embeddings: '.$e->getMessage().' Run php artisan products:embed later.');
        }
    }

    /** Completed orders from buyers in several provinces, spread over the last ~10 weeks, for seller reports. */
    private function seedSalesHistory(CheckoutService $checkouts, OrderService $orders): void
    {
        $buyers = [
            ['Budi Santoso', 'budi', 'DKI Jakarta', 'Jakarta Selatan', '12190'],
            ['Ayu Pratiwi', 'ayu', 'Jawa Timur', 'Surabaya', '60231'],
            ['Kadek Ari', 'kadek', 'Bali', 'Denpasar', '80113'],
        ];
        $baskets = [
            ['dodol-garut-original' => 3, 'keripik-kaca-pedas' => 2],
            ['sambal-cibiuk' => 2, 'kerupuk-kulit-sapi' => 1],
            ['dodol-garut-original' => 1, 'sambal-cibiuk' => 1],
            ['keripik-sanjai-balado' => 4, 'galamai-payakumbuh' => 2],
            ['rendang-daging-kering-250g' => 2],
            ['endek-bali-scarf' => 1, 'kintamani-arabica-beans-200g' => 2],
        ];
        $daysAgo = [3, 9, 16, 24, 33, 41, 52, 60, 71];

        $i = 0;
        foreach ($buyers as [$name, $email, $province, $city, $postal]) {
            $user = User::create(['name' => $name, 'email' => "$email@smartcommerce.test", 'password' => 'password']);
            $address = $user->addresses()->create([
                'label' => 'Home', 'recipient_name' => $name, 'phone' => '0812000000'.$i, 'street' => 'Jl. Contoh No. '.($i + 1),
                'city' => $city, 'province' => $province, 'postal_code' => $postal, 'is_default' => true,
            ]);
            foreach ([0, 1, 2] as $n) {
                $basket = $baskets[($i + $n) % count($baskets)];
                $cart = $user->fresh()->cartOrCreate();
                foreach ($basket as $slug => $qty) {
                    $p = \App\Models\Product::where('slug', $slug)->first();
                    $cart->items()->create(['product_id' => $p->id, 'quantity' => $qty, 'price_when_added' => $p->price]);
                }
                $checkout = $checkouts->placeOrder($user->fresh(), $address);
                $checkouts->pay($checkout, 'transfer');
                $when = now()->subDays($daysAgo[($i * 3 + $n) % count($daysAgo)]);
                foreach ($checkout->orders as $order) {
                    $orders->advance($order->fresh(), 'processing');
                    $orders->advance($order->fresh(), 'shipped', 'JNE00'.random_int(10000000, 99999999));
                    $orders->advance($order->fresh(), 'completed');
                    $order->forceFill(['created_at' => $when, 'paid_at' => $when, 'processing_at' => $when->copy()->addHours(5),
                        'shipped_at' => $when->copy()->addDay(), 'completed_at' => $when->copy()->addDays(4)])->saveQuietly();
                }
            }
            $i++;
        }
    }

    private function seedReviews(): void
    {
        $review = function (string $email, string $slug, int $rating, ?string $comment, ?string $reply = null) {
            $user = User::where('email', "$email@smartcommerce.test")->first();
            $product = \App\Models\Product::where('slug', $slug)->first();
            $order = $user->orders()->where('status', 'completed')
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))->first();
            if (! $order || \App\Models\ProductReview::where('user_id', $user->id)->where('product_id', $product->id)->exists()) {
                return;
            }
            \App\Models\ProductReview::create([
                'product_id' => $product->id, 'user_id' => $user->id, 'order_id' => $order->id,
                'rating' => $rating, 'comment' => $comment,
                'seller_reply' => $reply, 'replied_at' => $reply ? now() : null,
            ]);
        };

        $review('buyer', 'dodol-garut-original', 5, 'Soft and not too sweet, exactly like the dodol I had in Garut as a kid.', 'Hatur nuhun, Bu Dewi! Glad it brought back memories.');
        $review('budi', 'dodol-garut-original', 4, 'Tasty. Packaging could be sturdier for shipping to Jakarta.');
        $review('budi', 'keripik-kaca-pedas', 5, 'Very crunchy and properly spicy.');
        $review('ayu', 'sambal-cibiuk', 5, 'Fresh and sour-spicy, great with fried tofu.', 'Thank you! Keep it in the fridge after opening.');
        $review('ayu', 'kerupuk-kulit-sapi', 3, null);
        $review('kadek', 'keripik-sanjai-balado', 5, 'The balado coating is addictive.');
        $review('kadek', 'galamai-payakumbuh', 4, 'Chewy and rich, a bit sweet for me.');
        $review('budi', 'rendang-daging-kering-250g', 5, 'Dry rendang that really keeps. Will order again for Lebaran.');
    }

    private function seedCertifications(): void
    {
        $admin = User::where('role', 'admin')->first();
        $cert = function (string $slug, string $type, string $number, string $status) use ($admin) {
            \App\Models\Product::where('slug', $slug)->first()->certifications()->create([
                'type' => $type, 'number' => $number, 'status' => $status,
                'verified_by' => $status === 'pending' ? null : $admin->id,
                'verified_at' => $status === 'verified' ? now() : null,
                'rejection_reason' => $status === 'rejected' ? 'Number not found in the BPOM registry.' : null,
            ]);
        };

        $cert('dodol-garut-original', 'halal_mui', 'ID32110000123450521', 'verified');
        $cert('dodol-garut-original', 'pirt', '2063205010123-25', 'verified');
        $cert('sambal-cibiuk', 'pirt', '2063205010456-26', 'verified');
        $cert('rendang-daging-kering-250g', 'halal_mui', 'ID13110000567890322', 'verified');
        $cert('rendang-daging-kering-250g', 'bpom', 'MD 224513001234', 'verified');
        $cert('keripik-sanjai-balado', 'halal_mui', 'ID13110000998870423', 'pending');
        $cert('keripik-kaca-pedas', 'bpom', 'MD 000000000000', 'rejected');
    }

    private function seller(string $name, string $email, string $store, string $prov, string $city, string $bio, string $status = 'approved'): Store
    {
        $user = User::create(['name' => $name, 'email' => "$email@smartcommerce.test", 'password' => 'password']);

        return $user->store()->create([
            'name' => $store, 'slug' => Str::slug($store), 'province' => $prov, 'city' => $city,
            'bio' => $bio, 'status' => $status, 'approved_at' => $status === 'approved' ? now() : null,
        ]);
    }
}
