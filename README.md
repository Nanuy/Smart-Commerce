# Smart Commerce

AI chatbot-integrated marketplace for local Indonesian products (CPP400/CPP401 project, Imam Arifa Yunato).
Laravel 13 + Blade templates, plain CSS and vanilla JavaScript. No npm build step needed.

## Run it locally

Requires PHP 8.3+ and Composer.

```bash
composer install
cp .env.example .env          # skip if .env already exists
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link      # for product photo uploads
php artisan serve
```

Open http://127.0.0.1:8000. Every demo account uses the password `password`:

| Email | Role |
|---|---|
| buyer@smartcommerce.test | Buyer with an address, cart and orders |
| siti@smartcommerce.test | Seller (Dapur Siti Garut, Jawa Barat) |
| made@smartcommerce.test | Seller (Wirawan Craft Bali) |
| rina@smartcommerce.test | Seller (Rumah Rendang Rina, Sumatera Barat) |
| andi@smartcommerce.test | Store waiting for admin approval |
| admin@smartcommerce.test | Administrator |

### Using MySQL (NFR-05)

In `.env` set `DB_CONNECTION=mysql` and fill `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, then run `php artisan migrate:fresh --seed`.

### Chatbot NLP driver (NFR-07)

- `NLP_DRIVER=rules` (default) - offline keyword parser, English and Bahasa Indonesia.
- `NLP_DRIVER=anthropic` plus `ANTHROPIC_API_KEY=...` - an AI model turns each message into structured filters. Any error or timeout falls back to the rule parser. Product names, prices and stock always come from the database, never from the AI.

### Scheduled jobs

`php artisan schedule:work` runs:
- `checkouts:expire` every 5 minutes - cancels unpaid checkouts after 60 minutes and releases stock.
- `orders:auto-complete` daily - completes orders shipped more than 7 days ago.

### Tests

```bash
php artisan test
```

Covers guest access, every page per role, multi-store checkout and stock reservation, cancellation, the seller order lifecycle, seller verification, archiving instead of deleting, and chatbot intent routing.

## Where things are

| Area | Files |
|---|---|
| Database schema (revised ERD) | `database/migrations/2026_11_08_000100_create_marketplace_tables.php` |
| Demo data | `database/seeders/DatabaseSeeder.php` |
| Order lifecycle rules | `app/Services/OrderService.php`, `app/Models/Order.php` |
| Checkout, stock reservation, payment | `app/Services/CheckoutService.php` |
| Cart grouping and warnings | `app/Services/CartService.php` |
| Shipping fee (flat, simulated) | `app/Services/ShippingCalculator.php` |
| Chatbot pipeline | `app/Services/Chatbot/` (`ChatbotService`, `RuleBasedParser`, `AnthropicParser`) |
| Routes | `routes/web.php` |
| Controllers | `app/Http/Controllers/` (buyer), `Seller/`, `Admin/` |
| Views (HTML) | `resources/views/` |
| Styles | `public/css/app.css` |
| Scripts (chat, cart, menus) | `public/js/app.js` |
