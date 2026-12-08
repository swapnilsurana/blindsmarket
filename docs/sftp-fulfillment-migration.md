# Decora SFTP Fulfillment Migration, Checkout, Pricing & Admin Updates

## 1. Summary of Changes

### Dependencies (`composer.json` / `composer.lock`)
- **Installed:** `league/flysystem-sftp-v3` (`^3.36`, resolved to `3.36.0` along with `phpseclib/phpseclib` `3.0.59` and `paragonie/random_compat` `v9.99.100`) to enable Laravel's `sftp` Flysystem driver.
- **Removed:** `league/flysystem-ftp` (`3.31.0`) after migrating all `ftp_decora` usage.

### Modified Files

#### SFTP Migration, Checkout Flow & Config-Cache Fixes
- [config/filesystems.php](file:/blindsmarket/config/filesystems.php)
  - Removed the `ftp_decora` disk and FTP-only keys (`passive`, `ssl`).
  - Configured the `sftp_decora` disk using `'driver' => 'sftp'`, `'timeout' => 30`, `'throw' => true`, and environment variables:
    - `SFTP_DECORA_HOST`
    - `SFTP_DECORA_PORT` (default `22`)
    - `SFTP_DECORA_USERNAME`
    - `SFTP_DECORA_PASSWORD` (nullable when using key auth)
    - `SFTP_DECORA_PRIVATE_KEY` (`privateKey`, path or key content, nullable)
    - `SFTP_DECORA_PASSPHRASE` (`passphrase`, nullable)
    - `SFTP_DECORA_HOST_FINGERPRINT` (`hostFingerprint`, nullable)
    - `SFTP_DECORA_ROOT` (default `'/EDIFiles'`, live order upload folder)
    - `SFTP_DECORA_ACK_ROOT` (default `'/orderAcknowledgements'`, live order acknowledgement download folder, configured on the `sftp_decora_acknowledgements` disk)
- [config/services.php](file:/blindsmarket/config/services.php)
  - Added `'stripe' => ['key' => env('STRIPE_KEY'), 'secret' => env('STRIPE_SECRET')]` so Stripe credentials continue to resolve when `php artisan config:cache` is active.
- [app/Http/Controllers/CheckoutController.php](file:/blindsmarket/app/Http/Controllers/CheckoutController.php)
  - Replaced `env('STRIPE_SECRET')` with `config('services.stripe.secret')`.
  - Wrapped user lookup/creation, offer & total calculation, `CustomerAddress::create()`, `Order::create()`, `OrderItem::create()`, cart cleanup, `CartSession` recovery update, and `coupon_usages` recording inside `DB::transaction(...)`.
  - Removed `Order::max('id') + 1` prediction; persisted `Order` first and updated `order_number` to `'ORD-' . $order->id`.
  - Extracted `buildOrderXml()` to generate `EDI-EASY02-{$order->id}.xml` from the committed `$order->id`, `$order->order_number`, and `$order->created_at`, keeping `FileTransfName_`, `PurchaseOrderNumber_`, `PurchaseOrderReference_`, `CustomerOrderReference_`, local storage (`order_xml/YYYY/MM/EDI-EASY02-{$order->id}.xml`), and Filament order XML links consistent.
  - Replaced synchronous `Storage::disk('ftp_decora')->put(...)` with `SendOrderXmlToDecora::dispatch($order->id, $localPath, $fileName)->afterCommit()` and tracked initial Decora SFTP status (`decora_status = 'queued'`, `decora_xml_file`) on the `Order`.
  - Fixed guest/new-user cart and `CartSession` cleanup so rows matched by both `user_id` and guest `session_id` are deleted/marked recovered even after `Auth::login(...)`.
  - Added `isFirstOrder()` via `OfferService` and passed `$request->email` and `$userId` into `resolveOffers()`.
  - Replaced `substr($zipcode, 0, 3)` / `substr($zipcode, 3)` with `splitUkPostcode()` for proper outward/inward UK postcode splitting.
  - Guarded confirmation emails in `sendCheckoutEmails()` so `Mail::to($request->email)` only runs when an email is present, wrapped mail sending in `try/catch`, and used VAT-inclusive fallback pricing when `custom_price` is null.
  - Returned JSON (`success`, `order_id`, `order_number`, `redirect_url`) when `$request->expectsJson()` is true while keeping redirect support for standard form requests; passed `subtotalAfterDiscount` to the checkout view.
- [app/Services/OfferService.php](file:/blindsmarket/app/Services/OfferService.php)
  - Added `isFirstOrder(?string $email = null, ?int $userId = null): bool` querying `orders.user_id`, `customer_addresses.email` (via `Order::customerAddress()`), and `users.email` rather than a non-existent `orders.email` column.
- [app/Http/Controllers/CartController.php](file:/blindsmarket/app/Http/Controllers/CartController.php)
  - Delegated `CartController::isFirstOrder()` to `OfferService::isFirstOrder()`.
  - Updated fallback item pricing (`custom_price === null`) to use `CartService::addVat(...)` for consistency with VAT-inclusive product prices.
- [app/Models/Order.php](file:/blindsmarket/app/Models/Order.php)
  - Added `decora_status`, `decora_xml_file`, `decora_sent_at`, and `decora_error` to `$fillable`, cast `decora_sent_at` as `datetime`, and added the `user()` `BelongsTo` relationship.
- [resources/views/layouts/app.blade.php](file:/blindsmarket/resources/views/layouts/app.blade.php)
  - Guarded `document.getElementById('login_redirect')` with `if (redirectInput)` to avoid `TypeError: Cannot read properties of null (reading 'value')` when logged in.
- [resources/views/components/slider.blade.php](file:/blindsmarket/resources/views/components/slider.blade.php)
  - Replaced raw `<?php foreach(...) { ?>` / `<?php $i++; } ?>` tags with Blade `@foreach` and `$loop->first` to resolve the Blade/PHP parser syntax error at line 56.

#### VAT-Inclusive Product Pricing & Frontend Summary Cleanup
- [app/Services/CartService.php](file:/blindsmarket/app/Services/CartService.php)
  - Added `VAT_PERCENT = 20`, `addVat(float $exVatAmount)`, and `includedVat(float $inclVatAmount)`.
  - Updated `calculateTotals()` so cart items are treated as VAT-inclusive (`finalTotal = subtotalAfterDiscount + shippingCharge + priorityFee` without adding a second 20% VAT on top), while still computing `vatAmount = includedVat($finalTotal)` for order accounting.
- [app/Http/Controllers/PageController.php](file:/blindsmarket/app/Http/Controllers/PageController.php)
  - Updated `products()`, `product_detial()`, `filter()`, `getPrice()`, and `getKitprice()` to apply markup + 20% VAT (`CartService::addVat()`) so all product cards, starting prices, configurator quotes, and kit prices include VAT.
- [resources/views/pages/product/product-list.blade.php](file:/blindsmarket/resources/views/pages/product/product-list.blade.php) & [resources/views/pages/product-detial.blade.php](file:/blindsmarket/resources/views/pages/product-detial.blade.php)
  - Formatted product prices to 2 decimals with `incl. VAT` labels (keeping `.p_price` purely numeric for cart submission).
  - Updated `kits_list` and `.pill-option` JS calls to pass `product_id` (and `category_id` for kits) so product-specific markups + VAT apply.
- [resources/views/pages/checkout.blade.php](file:/blindsmarket/resources/views/pages/checkout.blade.php), [resources/views/pages/cart.blade.php](file:/blindsmarket/resources/views/pages/cart.blade.php), and [resources/views/user/orders/show.blade.php](file:/blindsmarket/resources/views/user/orders/show.blade.php)
  - Switched Stripe initialization in `checkout.blade.php` from `env('STRIPE_KEY')` to `config('services.stripe.key')`.
  - Updated checkout `fetch` calls to send `Accept: application/json`, use `async/await` with unified `try/catch`, and avoid falsely alerting `"Payment failed. Please try again."` after Stripe has already charged the card.
  - Updated checkout `Sub Total` to display `$subtotalAfterDiscount` and removed the extra separate VAT row from the checkout, cart, and order-detail summaries (guarding `#vat_amount` in `cart.blade.php` JS).

#### Admin Panel Fixes (Category 500 Errors & Full Order Details)
- [app/Models/Category.php](file:/blindsmarket/app/Models/Category.php)
  - Added cycle protection to `formattedList()` and `collectChildPriceTables()`, and added lightweight SQL-aggregated `getPriceTableSummary()` (properly wrapping the reserved `drop` column across MySQL/SQLite).
- [resources/views/filament/categories/price-matrix.blade.php](file:/blindsmarket/resources/views/filament/categories/price-matrix.blade.php)
  - Switched to `getPriceTableSummary(3)` so large categories (Roller ID 52, Skyroof ID 49) render a fast band/system summary, support kit-based (`Code | Price`) tables, and cap inline full-matrix rendering at `<= 250` rows.
- [app/Filament/Resources/Categories/Schemas/CategoryForm.php](file:/blindsmarket/app/Filament/Resources/Categories/Schemas/CategoryForm.php) & [app/Filament/Resources/Categories/CategoryResource.php](file:/blindsmarket/app/Filament/Resources/Categories/CategoryResource.php)
  - Removed the eager nested `Repeater` (`optionTypes` → `values`) that caused memory/timeout 500s on Roller and Skyroof, replaced `MultiSelect` with lazy-searched `Select::make('selected_products')->multiple()` (`dehydrated(false)`), and wired paginated relation managers (`OptionTypesRelationManager` & `PriceTablesRelationManager`).
- [app/Filament/Resources/Orders/Schemas/OrderInfolist.php](file:/blindsmarket/app/Filament/Resources/Orders/Schemas/OrderInfolist.php), [OrderForm.php](file:/blindsmarket/app/Filament/Resources/Orders/Schemas/OrderForm.php), [OrdersTable.php](file:/blindsmarket/app/Filament/Resources/Orders/Tables/OrdersTable.php), [OrderItemsRelationManager.php](file:/blindsmarket/app/Filament/Resources/Orders/RelationManagers/OrderItemsRelationManager.php), [ViewOrder.php](file:/blindsmarket/app/Filament/Resources/Orders/Pages/ViewOrder.php), and [EditOrder.php](file:/blindsmarket/app/Filament/Resources/Orders/Pages/EditOrder.php)
  - Added Customer Name, Email, Phone, Delivery Address, Ordered Blinds & Specifications (product, blind type, fabric code, SKU, qty, prices, dimensions, fitting method, room/location, selected options), Decora SFTP status/timestamp/error/XML download link, and a **Resend XML to Decora** action.
- [resources/views/admin/orders/custom-attributes-table.blade.php](file:/blindsmarket/resources/views/admin/orders/custom-attributes-table.blade.php) — Formatted order item attributes cleanly in `OrderItemsRelationManager`.
- [README.md](file:/blindsmarket/README.md) — Added the **Production Deployment (GoDaddy VPS)** runbook.

### Newly Added Files
- [app/Jobs/SendOrderXmlToDecora.php](file:/blindsmarket/app/Jobs/SendOrderXmlToDecora.php) — Queued job (`$tries = 5`, `$backoff = [10, 60, 300, 900]`) that uploads the local XML to `Storage::disk('sftp_decora')` and updates `orders.decora_status`, `decora_sent_at`, and `decora_error`.
- [database/migrations/2026_12_04_000001_add_decora_fulfillment_columns_to_orders_table.php](file:/blindsmarket/database/migrations/2026_12_04_000001_add_decora_fulfillment_columns_to_orders_table.php) — Adds `decora_status`, `decora_xml_file`, `decora_sent_at`, and `decora_error` to `orders`.
- [app/Filament/Resources/Categories/RelationManagers/OptionTypesRelationManager.php](file:/blindsmarket/app/Filament/Resources/Categories/RelationManagers/OptionTypesRelationManager.php) — Paginated option types management with inline toggles and a searchable `Manage Values` modal.
- [app/Filament/Resources/Categories/RelationManagers/PriceTablesRelationManager.php](file:/blindsmarket/app/Filament/Resources/Categories/RelationManagers/PriceTablesRelationManager.php) — Paginated, searchable, and band-filterable price table viewer.
- [resources/views/admin/orders/order-items-summary.blade.php](file:/blindsmarket/resources/views/admin/orders/order-items-summary.blade.php) — Structured blind, dimension, room/location, and option breakdown rendered in admin order pages.
- [tests/Concerns/CreatesCheckoutSchema.php](file:/blindsmarket/tests/Concerns/CreatesCheckoutSchema.php) — SQLite `:memory:` schema setup helper for isolated checkout, pricing, queue, and Filament tests.
- [tests/Unit/SendOrderXmlToDecoraJobTest.php](file:/blindsmarket/tests/Unit/SendOrderXmlToDecoraJobTest.php) — Unit tests for SFTP upload, missing XML exception, failure/retry behavior, `sftp_decora` config, and Flysystem SFTP adapter instantiation.
- [tests/Feature/CheckoutSftpFulfillmentTest.php](file:/blindsmarket/tests/Feature/CheckoutSftpFulfillmentTest.php) — Feature tests covering transactional persistence, XML ID/reference alignment, UK postcode splitting, guest cart cleanup, `isFirstOrder()`, optional email guard, coupon usage tracking, Stripe config key handling, database queue execution, and SFTP outage resilience.
- [tests/Feature/VatInclusivePricingTest.php](file:/blindsmarket/tests/Feature/VatInclusivePricingTest.php) — Feature tests covering VAT-inclusive `getPrice`, `getKitprice`, `filter`, product detail view, and non-doubled VAT calculations through checkout.
- [tests/Feature/AdminCategoryAndOrderTest.php](file:/blindsmarket/tests/Feature/AdminCategoryAndOrderTest.php) — Feature tests covering large Roller (ID 52) & Skyroof (ID 49) category edit loading/saving and full admin order + Decora SFTP status rendering.
- [docs/sftp-fulfillment-migration.md](file:/blindsmarket/docs/sftp-fulfillment-migration.md) — This migration, architecture, and operations document.

---

## 2. Why Each Change Was Made

### Replacing FTP with SFTP
- **Security & GDPR/PII Compliance:** Decora EDI XML files (`EDI-EASY02-{id}.xml`) contain customer PII (full name, email, phone number, delivery address, and postcode) plus supplier credentials. Plain FTP (`port 21`, `FTP_DECORA_SSL=false`) transmits both credentials and customer PII in cleartext over the network. SFTP runs over SSH (`port 22`), encrypting authentication and file transfers end-to-end.
- **Firewall & Connection Reliability:** Plain FTP opens separate control and ephemeral passive data ports (`passive = true`), which frequently break behind NAT, cloud egress firewalls, or strict server security groups. SFTP uses a single TCP port (`22`), avoids PASV port-range issues, and supports optional SSH key authentication and host-key fingerprint verification (`SFTP_DECORA_HOST_FINGERPRINT`) to prevent MITM attacks.

### Checkout, Config Cache & Pricing Bug Fixes
1. **`Order::max('id') + 1` Race Condition & Mismatched References:**
   - *Root cause:* `CheckoutController::process()` previously guessed the next order ID with `Order::max('id') + 1` before `Order::create()`, used `'ORD-' . time()` for `Order::$order_number`, and sent `'ORD-' . $lastOrderId` in XML. Concurrent checkouts or deleted rows caused mismatched IDs, wrong filenames (`EDI-EASY02-{id}.xml`), and broken links in Filament (`OrderForm.php`).
   - *Fix:* `Order` is persisted first inside `DB::transaction(...)`, `order_number` is set to `'ORD-' . $order->id`, and the XML is generated strictly from `$order->id` and `$order->order_number`.
2. **Synchronous Upload Before DB Persistence After Stripe Charge:**
   - *Root cause:* Previously, the controller uploaded the XML via FTP *before* calling `Order::create()`. If Decora's server was slow or down after `stripe.confirmCardPayment` had already charged the customer's card, `throw new \Exception('FTP upload failed')` aborted the request before saving the `Order` or `OrderItem` rows — resulting in a charged customer with no order in the database.
   - *Fix:* Order persistence is atomic inside `DB::transaction(...)`. XML is written locally to `public` storage and `SendOrderXmlToDecora` is dispatched with `->afterCommit()` onto the `database` queue with 5 retries and backoff (`[10, 60, 300, 900]` seconds). An SFTP outage now queues/retries the upload without losing the paid order.
3. **Guest / New-User Cart Cleanup After `Auth::login()`:**
   - *Root cause:* `process()` loaded `$cartItems` while the user was a guest (`user_id = null`), then created/logged in the user (`Auth::login($user)`), and later deleted `Cart::where('user_id', auth()->id())`. Because `auth()->check()` had flipped to `true`, the guest cart rows (`user_id = null, session_id = ...`) were never deleted and `CartSession` remained unrecovered.
   - *Fix:* Cart cleanup and `CartSession` recovery match both `$userId` and guest `$sessionIds` (`whereNull('user_id')->whereIn('session_id', $sessionIds)`).
4. **Missing `isFirstOrder()` and Non-Existent `orders.email` Column:**
   - *Root cause:* `CheckoutController::resolveOffers()` called `$this->isFirstOrder(...)`, which did not exist on `CheckoutController` (causing a fatal `Call to undefined method` whenever a `joining` offer was evaluated). Meanwhile, `CartController::isFirstOrder()` queried `orders.email`, a column that does not exist on the `orders` table.
   - *Fix:* Implemented `OfferService::isFirstOrder()` checking `orders.user_id` and `customer_addresses.email` / `users.email`, shared across both `CheckoutController` and `CartController`.
5. **Broken UK Postcode Splitting:**
   - *Root cause:* `substr($zipcode, 0, 3)` and `substr($zipcode, 3)` split postcodes incorrectly (e.g., `SW1A 1AA` became `SW1` and `A 1AA`).
   - *Fix:* `splitUkPostcode()` strips whitespace, uppercases, and splits before the final 3-character inward code (`SW1A` / `1AA`, `M1` / `1AE`).
6. **Unguarded Optional Email:**
   - *Root cause:* `email` is validated as `nullable|email`, yet `Mail::to($request->email)->send(...)` ran unconditionally.
   - *Fix:* Emails are only sent when `$request->filled('email')` and are wrapped in error logging so mail issues cannot fail a paid checkout.
7. **Stripe `IntegrationError` Under `config:cache` & Misleading Checkout JS Error:**
   - *Root cause:* `checkout.blade.php` and `CheckoutController.php` called `env('STRIPE_KEY')` and `env('STRIPE_SECRET')` directly, which return `null` once `php artisan config:cache` is active—causing `Stripe("")` to fail on load and fall back to a plain `GET /checkout?_token=...` form submit. Additionally, `checkout.blade.php` previously alerted `"Payment failed. Please try again."` even when `checkout.process` errored after Stripe charged the card.
   - *Fix:* Moved Stripe keys into `config/services.php` (`config('services.stripe.key')` / `config('services.stripe.secret')`), sent `Accept: application/json`, handled JSON redirects cleanly, and separated pre-payment vs. post-payment error messages.
8. **VAT-Inclusive Product Pricing Without Double-VAT at Checkout:**
   - *Root cause:* Product pages displayed ex-VAT prices (`start_from`, `getPrice`, `getKitprice`, `filter`) and added 20% VAT only at cart/checkout.
   - *Fix:* Applied 20% VAT (`CartService::addVat()`) at all product pricing endpoints and product pages with `incl. VAT` labels, updated `CartService::calculateTotals()` so it does not charge a second 20% VAT on VAT-inclusive prices, and removed the extra VAT line from the checkout/cart/order-detail summaries.

### Admin Category & Order Fixes
1. **Roller (ID 52) & Skyroof (ID 49) Category Edit 500 Errors:**
   - *Root cause:* `CategoryForm` rendered an unbounded `price-matrix` view (hydrating every `PriceTable` row and assuming non-null `width`/`drop`) plus an eager nested `Repeater` (`optionTypes` → `values`) for hundreds of option values on initial mount, exhausting PHP memory/timeout on the largest categories.
   - *Fix:* Replaced inline bulk rendering with SQL-aggregated price band summaries (plus kit-table support and a `<= 250` row cap) and moved option types and price tables into paginated Filament relation managers (`OptionTypesRelationManager` and `PriceTablesRelationManager`).
2. **Incomplete Order View & Missing Decora Fulfillment Visibility:**
   - *Root cause:* `OrderInfolist` only rendered totals, payment status, and Stripe ID; `OrderForm` collapsed shipping and lacked Decora upload status; `OrderItemsRelationManager` omitted blind type, fabric code, and clear room/dimension/option formatting.
   - *Fix:* Persisted `decora_status`, `decora_xml_file`, `decora_sent_at`, and `decora_error` on `orders`, surfaced full customer/address/blind/option/Decora sections in `OrderInfolist` and `OrderForm`, updated `OrdersTable`, and added a **Resend XML to Decora** action.

---

## 3. Updated End-to-End Order Flow

```mermaid
sequenceDiagram
    actor Customer
    participant Browser as checkout.blade.php
    participant Stripe as Stripe API
    participant Controller as CheckoutController
    participant DB as MySQL (DB::transaction)
    participant Storage as Public Disk (storage/app/public)
    participant Queue as Database Queue (jobs table)
    participant Job as SendOrderXmlToDecora
    participant Decora as Decora SFTP Server

    Customer->>Browser: Submit checkout form
    Browser->>Controller: POST /checkout/create-intent (Accept: application/json)
    Controller->>Stripe: PaymentIntent::create()
    Stripe-->>Browser: clientSecret
    Browser->>Stripe: stripe.confirmCardPayment()
    Stripe-->>Browser: paymentIntent (charged)
    Browser->>Controller: POST /checkout/process (Accept: application/json)
    Controller->>DB: Begin DB::transaction
    DB->>DB: Lookup/create User, CustomerAddress
    DB->>DB: Create Order (order_number = ORD-{id}) & OrderItems
    DB->>DB: Delete Cart rows (user_id + session_id), mark CartSession recovered
    DB->>DB: Insert coupon_usages & increment used_count
    DB-->>Controller: Commit transaction
    Controller->>Controller: Auth::login(new/existing user)
    Controller->>Storage: Save order_xml/YYYY/MM/EDI-EASY02-{id}.xml (+ backup)
    Controller->>DB: Set decora_status = queued, decora_xml_file
    Controller->>Queue: Dispatch SendOrderXmlToDecora->afterCommit()
    Controller->>Customer: Send welcome & confirmation emails (if email present)
    Controller-->>Browser: 200 JSON { success: true, redirect_url }
    Browser-->>Customer: Redirect to /checkout/success
    Queue->>Job: Worker picks up job
    Job->>Storage: Read EDI-EASY02-{id}.xml
    Job->>Decora: SFTP put EDI-EASY02-{id}.xml (retries up to 5x on failure)
    Job->>DB: Update decora_status = sent (or retrying / failed + decora_error)
```

---

## 4. Deployment & Operations Checklist (GoDaddy VPS)

### 1. Environment Variables (`.env`)
Configure the following in production `.env`:

```dotenv
QUEUE_CONNECTION=database

STRIPE_KEY=pk_...
STRIPE_SECRET=sk_...

SFTP_DECORA_HOST=sftp.decora.co.uk
SFTP_DECORA_PORT=22
SFTP_DECORA_USERNAME=EASY02
SFTP_DECORA_PASSWORD="your-sftp-password"
# Live Decora folders (/EDIFiles for order uploads, /orderAcknowledgements for downloads); use /EDIFiles_test only during testing
SFTP_DECORA_ROOT=/EDIFiles
SFTP_DECORA_ACK_ROOT=/orderAcknowledgements

# Optional (only needed for SSH key auth or strict host key verification)
SFTP_DECORA_PRIVATE_KEY=
SFTP_DECORA_PASSPHRASE=
SFTP_DECORA_HOST_FINGERPRINT=
```

> [!NOTE]
> `SFTP_DECORA_PASSIVE` and `SFTP_DECORA_SSL` are **not** used by SFTP (they are FTP-only options) and can be removed from `.env` along with the legacy `FTP_DECORA_*` variables once cutover is verified.

### 2. SSH Key & Host Fingerprint Setup (Recommended)
- If Decora uses password-only auth, `SFTP_DECORA_HOST`, `SFTP_DECORA_PORT=22`, `SFTP_DECORA_USERNAME`, `SFTP_DECORA_PASSWORD`, `SFTP_DECORA_ROOT=/EDIFiles`, and `SFTP_DECORA_ACK_ROOT=/orderAcknowledgements` are sufficient.
- If migrating to SSH key auth, store the private key outside the web root (e.g., `storage/keys/decora_id_ed25519` with `chmod 600`) and set `SFTP_DECORA_PRIVATE_KEY=/path/to/key` (plus `SFTP_DECORA_PASSPHRASE` if encrypted).
- Optionally obtain Decora's SSH host key fingerprint (`ssh-keyscan -p 22 sftp.decora.co.uk`) and set `SFTP_DECORA_HOST_FINGERPRINT` to prevent host-impersonation attacks.

### 3. Production Deployment Commands
Run on the GoDaddy VPS inside the project root after pushing from local:

```bash
php artisan down
git pull origin main
mkdir -p storage/framework/views storage/framework/cache/data storage/framework/sessions storage/logs bootstrap/cache
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```

> [!IMPORTANT]
> - `mkdir -p storage/framework/views ...` ensures `realpath(storage_path('framework/views'))` does not return `false` (`Please provide a valid cache path.`). Ensure `storage/` and `bootstrap/cache/` are writable by the web server user.
> - Do **not** run `php artisan route:cache` until the pre-existing duplicate `cart` and `cart.add` route names in [routes/web.php](file:/blindsmarket/routes/web.php) are deduplicated; `optimize:clear` ensures Laravel loads `routes/web.php` directly.
> - `php artisan migrate --force` applies [2026_12_04_000001_add_decora_fulfillment_columns_to_orders_table.php](file:/blindsmarket/database/migrations/2026_12_04_000001_add_decora_fulfillment_columns_to_orders_table.php).

### 4. Queue Worker (`database` driver)
Because `SendOrderXmlToDecora` runs asynchronously on Laravel's `database` queue (`jobs` / `failed_jobs` tables), **a persistent queue worker must be running in production**, for example via Supervisor:
```ini
[program:blindsmarket-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/production/artisan queue:work database --sleep=3 --tries=5 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/production/storage/logs/worker.log
```
Or, if using cPanel/WHM without Supervisor, run a 1-minute cron job:
```bash
* * * * * flock -n /tmp/blindsmarket-queue.lock php /path/to/production/artisan queue:work database --stop-when-empty --tries=5 >> /path/to/production/storage/logs/worker.log 2>&1
```
Smoke-test SFTP connectivity and inspect failed jobs with:
```bash
php artisan tinker --execute="dump(Storage::disk('sftp_decora')->files('/'));"
php artisan queue:failed
```

### 5. Server PHP Security Advisory (`CVE-2026-109618` & `CVE-2026-109619`)
Update PHP directly on the GoDaddy VPS via OS/cPanel package management to a patched release (**PHP 8.2.35+**, **8.3.36+**, **8.4.27+**, or **8.5.12+**), then restart PHP-FPM/Apache and run `php artisan queue:restart`.

---

## 5. Verification Results

Executed using PHP `8.4.28` and Composer `2.11.3`:

1. **Targeted SFTP, Checkout, VAT & Filament Admin Test Suites:**
   - Command: `php artisan test --do-not-cache-result tests/Unit/SendOrderXmlToDecoraJobTest.php tests/Feature/CheckoutSftpFulfillmentTest.php tests/Feature/VatInclusivePricingTest.php tests/Feature/AdminCategoryAndOrderTest.php`
   - Result: **19 passed (141 assertions)** in `3.67s` (`0` failed):
     - `Tests\Unit\SendOrderXmlToDecoraJobTest` (5 passed): SFTP upload to `sftp_decora`, missing local XML exception, SFTP failure throwing for retry with `$tries = 5` / `$backoff = [10, 60, 300, 900]`, `filesystems.disks.sftp_decora` config verification, and `League\Flysystem\PhpseclibV3\SftpAdapter` instantiation.
     - `Tests\Feature\CheckoutSftpFulfillmentTest` (7 passed): `Order` persistence before XML generation & matching IDs/references, new guest checkout cart cleanup & login, joining offer resolution (`isFirstOrder`) for guests and returning customers, optional email guard, database queue upload & SFTP outage order preservation, `checkout.blade.php` JSON/Stripe config/post-payment error handling, and coupon usage recording inside `DB::transaction`.
     - `Tests\Feature\VatInclusivePricingTest` (5 passed): `getPrice` exact & next-size markup + 20% VAT, `getKitprice` markup + 20% VAT, `filter` VAT-inclusive `start_from` + `incl. VAT` label, `product-detial.blade.php` `incl. VAT` labels, non-doubled VAT in `CartService::calculateTotals()` and `CheckoutController::process()`, and removal of the extra VAT row from `checkout.blade.php` and `cart.blade.php`.
     - `Tests\Feature\AdminCategoryAndOrderTest` (2 passed): Roller (ID 52) & Skyroof (ID 49) edit pages loading cleanly with large price tables/option values and saving markup via Livewire `EditCategory`, plus admin order view/edit rendering customer, delivery address, blinds/dimensions/room/options, and Decora SFTP status transitions (`sent` / `failed`).
2. **PHP Syntax & Blade Checks:**
   - `php -l` passed across all modified and newly created PHP files.
   - Blade compilation + `php -l` passed on [resources/views/components/slider.blade.php](file:/blindsmarket/resources/views/components/slider.blade.php).
