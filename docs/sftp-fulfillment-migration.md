# Decora SFTP Fulfillment Migration & Checkout Flow Fixes

## 1. Summary of Changes

### Dependencies (`composer.json` / `composer.lock`)
- **Installed:** `league/flysystem-sftp-v3` (`^3.36`, resolved to `3.36.0` along with `phpseclib/phpseclib` `3.0.59` and `paragonie/random_compat` `v9.99.100`) to enable Laravel's `sftp` Flysystem driver.
- **Removed:** `league/flysystem-ftp` (`3.31.0`) after migrating all `ftp_decora` usage.

### Modified Files
- [config/filesystems.php](file:///Users/swapnilsurana/work/sam/blindsmarket/config/filesystems.php)
  - Removed the `ftp_decora` disk and FTP-only keys (`passive`, `ssl`).
  - Configured the `sftp_decora` disk using `'driver' => 'sftp'`, `'timeout' => 30`, `'throw' => true`, and environment variables:
    - `SFTP_DECORA_HOST`
    - `SFTP_DECORA_PORT` (default `22`)
    - `SFTP_DECORA_USERNAME`
    - `SFTP_DECORA_PASSWORD` (nullable when using key auth)
    - `SFTP_DECORA_PRIVATE_KEY` (`privateKey`, path or key content, nullable)
    - `SFTP_DECORA_PASSPHRASE` (`passphrase`, nullable)
    - `SFTP_DECORA_HOST_FINGERPRINT` (`hostFingerprint`, nullable)
    - `SFTP_DECORA_ROOT` (default `'/'`)
- [app/Http/Controllers/CheckoutController.php](file:///Users/swapnilsurana/work/sam/blindsmarket/app/Http/Controllers/CheckoutController.php)
  - Wrapped user lookup/creation, offer & total calculation, `CustomerAddress::create()`, `Order::create()`, `OrderItem::create()`, cart cleanup, `CartSession` recovery update, and `coupon_usages` recording inside `DB::transaction(...)`.
  - Removed `Order::max('id') + 1` prediction; persisted `Order` first and updated `order_number` to `'ORD-' . $order->id`.
  - Extracted `buildOrderXml()` to generate `EDI-EASY02-{$order->id}.xml` from the committed `$order->id`, `$order->order_number`, and `$order->created_at`, keeping `FileTransfName_`, `PurchaseOrderNumber_`, `PurchaseOrderReference_`, `CustomerOrderReference_`, local storage (`order_xml/YYYY/MM/EDI-EASY02-{$order->id}.xml`), and [OrderForm.php](file:///Users/swapnilsurana/work/sam/blindsmarket/app/Filament/Resources/Orders/Schemas/OrderForm.php) consistent.
  - Replaced synchronous `Storage::disk('ftp_decora')->put(...)` with `SendOrderXmlToDecora::dispatch($order->id, $localPath, $fileName)->afterCommit()`.
  - Fixed guest/new-user cart and `CartSession` cleanup so rows matched by both `user_id` and guest `session_id` are deleted/marked recovered even after `Auth::login(...)`.
  - Added `isFirstOrder()` via `OfferService` and passed `$request->email` and `$userId` into `resolveOffers()`.
  - Replaced naive `substr($zipcode, 0, 3)` / `substr($zipcode, 3)` with `splitUkPostcode()` for proper outward/inward UK postcode splitting.
  - Guarded confirmation emails in `sendCheckoutEmails()` so `Mail::to($request->email)` only runs when an email is present, and wrapped mail sending in `try/catch` with error logging.
  - Returned JSON (`success`, `order_id`, `order_number`, `redirect_url`) when `$request->expectsJson()` is true while keeping redirect support for standard form requests.
- [app/Services/OfferService.php](file:///Users/swapnilsurana/work/sam/blindsmarket/app/Services/OfferService.php)
  - Added `isFirstOrder(?string $email = null, ?int $userId = null): bool` querying `orders.user_id`, `customer_addresses.email` (via `Order::customerAddress()`), and `users.email` rather than a non-existent `orders.email` column.
- [app/Http/Controllers/CartController.php](file:///Users/swapnilsurana/work/sam/blindsmarket/app/Http/Controllers/CartController.php)
  - Delegated `CartController::isFirstOrder()` to `OfferService::isFirstOrder()`.
- [app/Models/Order.php](file:///Users/swapnilsurana/work/sam/blindsmarket/app/Models/Order.php)
  - Added the `user()` `BelongsTo` relationship.
- [resources/views/pages/checkout.blade.php](file:///Users/swapnilsurana/work/sam/blindsmarket/resources/views/pages/checkout.blade.php)
  - Updated `fetch` calls for `/checkout/create-intent` and `checkout.process` to send `Accept: application/json` and use `async/await` with unified `try/catch`.
  - Separated pre-payment errors from post-payment `checkout.process` errors so the UI does not falsely alert `"Payment failed. Please try again."` after Stripe has already charged the card (instead displaying the Stripe `paymentIntent.id` reference and advising the user to contact support).

### Newly Added Files
- [app/Jobs/SendOrderXmlToDecora.php](file:///Users/swapnilsurana/work/sam/blindsmarket/app/Jobs/SendOrderXmlToDecora.php) — Queued job (`$tries = 5`, `$backoff = [10, 60, 300, 900]`) that reads the generated XML from `Storage::disk('public')`, uploads it to `Storage::disk('sftp_decora')`, logs outcomes, and throws on failure to trigger queue retries.
- [tests/Concerns/CreatesCheckoutSchema.php](file:///Users/swapnilsurana/work/sam/blindsmarket/tests/Concerns/CreatesCheckoutSchema.php) — SQLite `:memory:` schema setup helper for isolated checkout & queue tests.
- [tests/Unit/SendOrderXmlToDecoraJobTest.php](file:///Users/swapnilsurana/work/sam/blindsmarket/tests/Unit/SendOrderXmlToDecoraJobTest.php) — Unit tests for SFTP upload, missing XML error handling, failure/retry behavior, `sftp_decora` config structure, and Flysystem SFTP adapter instantiation.
- [tests/Feature/CheckoutSftpFulfillmentTest.php](file:///Users/swapnilsurana/work/sam/blindsmarket/tests/Feature/CheckoutSftpFulfillmentTest.php) — Feature tests covering transactional persistence before XML generation, ID/reference alignment, UK postcode splitting, guest/new-user cart cleanup, joining offer resolution for guests and returning customers, optional email guard, coupon usage tracking, database queue execution, and SFTP outage resilience.
- [docs/sftp-fulfillment-migration.md](file:///Users/swapnilsurana/work/sam/blindsmarket/docs/sftp-fulfillment-migration.md) — This migration and operations document.

---

## 2. Why Each Change Was Made

### Replacing FTP with SFTP
- **Security & GDPR/PII Compliance:** Decora EDI XML files (`EDI-EASY02-{id}.xml`) contain customer PII (full name, email, phone number, delivery address, and postcode) plus supplier credentials. Plain FTP (`port 21`, `FTP_DECORA_SSL=false`) transmits both credentials and customer PII in cleartext over the network. SFTP runs over SSH (`port 22`), encrypting authentication and file transfers end-to-end.
- **Firewall & Connection Reliability:** Plain FTP opens separate control and ephemeral passive data ports (`passive = true`), which frequently break behind NAT, cloud egress firewalls, or strict server security groups. SFTP uses a single TCP port (`22`), avoids PASV port-range issues, and supports optional SSH key authentication and host-key fingerprint verification (`SFTP_DECORA_HOST_FINGERPRINT`) to prevent MITM attacks.

### Checkout & Order-Flow Bug Fixes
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
7. **Misleading Frontend Error Message After Payment:**
   - *Root cause:* `checkout.blade.php` did not send `Accept: application/json`, did not return the inner `fetch` promise cleanly, and alerted `"Payment failed. Please try again."` whenever `checkout.process` errored after Stripe had already charged the card.
   - *Fix:* Updated `checkout.blade.php` to request JSON, follow `redirect_url`, and distinguish pre-payment errors from post-payment order-recording errors.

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
    Controller->>Queue: Dispatch SendOrderXmlToDecora->afterCommit()
    Controller->>Customer: Send welcome & confirmation emails (if email present)
    Controller-->>Browser: 200 JSON { success: true, redirect_url }
    Browser-->>Customer: Redirect to /checkout/success
    Queue->>Job: Worker picks up job
    Job->>Storage: Read EDI-EASY02-{id}.xml
    Job->>Decora: SFTP put EDI-EASY02-{id}.xml (retries up to 5x on failure)
```

---

## 4. Deployment & Operations Checklist

### 1. Environment Variables (`.env`)
Configure the following in production `.env`:

```dotenv
QUEUE_CONNECTION=database

SFTP_DECORA_HOST=sftp.decora.co.uk
SFTP_DECORA_PORT=22
SFTP_DECORA_USERNAME=EASY02
SFTP_DECORA_PASSWORD="your-sftp-password"
SFTP_DECORA_ROOT=/

# Optional (only needed for SSH key auth or strict host key verification)
SFTP_DECORA_PRIVATE_KEY=
SFTP_DECORA_PASSPHRASE=
SFTP_DECORA_HOST_FINGERPRINT=
```

> [!NOTE]
> `SFTP_DECORA_PASSIVE` and `SFTP_DECORA_SSL` are **not** used by SFTP (they are FTP-only options) and can be removed from `.env` along with the legacy `FTP_DECORA_*` variables once cutover is verified.

### 2. SSH Key & Host Fingerprint Setup (Recommended)
- If Decora uses password-only auth, `SFTP_DECORA_HOST`, `SFTP_DECORA_PORT=22`, `SFTP_DECORA_USERNAME`, `SFTP_DECORA_PASSWORD`, and `SFTP_DECORA_ROOT=/` are sufficient.
- If migrating to SSH key auth, store the private key outside the web root (e.g., `storage/keys/decora_id_ed25519` with `chmod 600`) and set `SFTP_DECORA_PRIVATE_KEY=/path/to/key` (plus `SFTP_DECORA_PASSPHRASE` if encrypted).
- Optionally obtain Decora's SSH host key fingerprint (`ssh-keyscan -p 22 sftp.decora.co.uk`) and set `SFTP_DECORA_HOST_FINGERPRINT` to prevent host-impersonation attacks.

### 3. Composer & Config Deployment
Run on the server during deployment:
```bash
composer install --no-dev --optimize-autoloader
php artisan config:clear
php artisan config:cache
```

### 4. Queue Worker (`database` driver)
Because `SendOrderXmlToDecora` runs asynchronously on Laravel's `database` queue (`jobs` / `failed_jobs` tables), **a persistent queue worker must be running in production**, for example via Supervisor:
```ini
[program:blindsmarket-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/blindsmarket/artisan queue:work database --sleep=3 --tries=5 --max-time=3600
autostart=true
autorestart=true
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/blindsmarket/storage/logs/worker.log
```
Verify failed jobs periodically with `php artisan queue:failed` and retry with `php artisan queue:retry all` if an extended Decora SFTP outage exhausts all 5 attempts.

---

## 5. Verification Results

Executed after the final edit using PHP `8.4.28` and Composer `2.11.3`:

1. **Targeted SFTP & Checkout Test Suites:**
   - Command: `php artisan test tests/Unit/SendOrderXmlToDecoraJobTest.php tests/Feature/CheckoutSftpFulfillmentTest.php`
   - Result: **12 passed (77 assertions)** in `4.82s` (`0` failed):
     - `Tests\Unit\SendOrderXmlToDecoraJobTest` (5 passed): SFTP upload to `sftp_decora`, missing local XML exception, SFTP failure throwing for retry with `$tries = 5` / `$backoff = [10, 60, 300, 900]`, `filesystems.disks.sftp_decora` config verification, and `League\Flysystem\PhpseclibV3\SftpAdapter` instantiation.
     - `Tests\Feature\CheckoutSftpFulfillmentTest` (7 passed): `Order` persistence before XML generation & matching IDs/references, new guest checkout cart cleanup & login, joining offer resolution (`isFirstOrder`) for guests and returning customers, optional email guard, database queue upload & SFTP outage order preservation, `checkout.blade.php` JSON/post-payment error handling, and coupon usage recording inside `DB::transaction`.
2. **Full Test Suite:**
   - Command: `php artisan test`
   - Result: **13 passed (79 assertions)**, **1 pre-existing failure** (`Tests\Feature\ExampleTest` hitting `GET /` on in-memory SQLite where `brands` table does not exist because `ExampleTest` does not run migrations/seeders).
