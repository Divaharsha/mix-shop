# Mathi Health Mix — E-commerce (Laravel 12 + Vue 3)

Bilingual (English / தமிழ்) shop for Mathi self-help-group health mixes, with customer and admin dashboards.
Payment: Cash on Delivery, plus UPI through Razorpay (or a manual scan-&-pay fallback), chosen in `.env`.

## Setup

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate   # skip if .env exists
php artisan migrate:fresh --seed
php artisan storage:link
npm run build            # or `npm run dev` while developing
php artisan serve        # http://127.0.0.1:8000
php artisan test         # feature test suite
```

> **Windows/XAMPP tip:** XAMPP's `php.ini` has Xdebug in `debug` mode with `start_with_request=yes`, which adds
> ~0.6 s to every request under `php artisan serve`. For a fast local server run, from the `public` folder:
> `php -d xdebug.mode=off -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`
> (or set `xdebug.mode=off` in `C:\xampp\php\php.ini`).

### Product images
Branded packshots for every seeded product live in `public/images/products/{slug}.jpg`, and the home-banner
cut-outs in `public/images/hero/`. The seeder only assigns a packshot when a product has no image, so a real
photo uploaded in Admin → Products always wins.

### Product QR codes (pack stickers)
- Every product gets a permanent, unique code (`products.qr_token`) when it is created. Its QR encodes
  `APP_URL/q/{code}`, which redirects to the product's current page (or the shop if it is hidden/deleted),
  so printed stickers keep working even after a rename.
- Admin → Products → edit: preview, copy/test link, **Download PNG**, **Download SVG** (for print shops) and
  **Print stickers** (A4 sheet, 4.5 × 6 cm labels). The QR icon in the product list downloads the PNG directly.
- **Set `APP_URL` to the live domain before printing** — the QR uses it regardless of where the admin is browsing.

### Home banner photo
The slogan slide shows a photo of Nammalvar from Wikimedia Commons
(`public/images/hero/nammalvar.jpg`, by Voiceoftamil, CC BY-SA 3.0 — the licence requires the credit shown on the banner).
Upload your own photo in Admin → Settings → Home banner photo to replace it (the credit is then hidden).

### Database
`.env` uses **SQLite** (`database/database.sqlite`) by default. To use MySQL, create a DB `mathi_shop`,
set `DB_CONNECTION=mysql` plus credentials in `.env`, then run `php artisan migrate:fresh --seed`.

## Demo accounts (seeded, non-production only)

| Role     | Login (email or mobile)           | Password       |
|----------|-----------------------------------|----------------|
| Admin    | admin@mathi.test / 9876500001     | `Admin@123`    |
| Customer | customer@mathi.test / 9876500002  | `Customer@123` |
| Customer | karthik@mathi.test / 9876500003   | `Customer@123` |

Change the admin password before going live.

## Architecture

**Backend (`app/`)**
- `Http/Requests` — all validation (FormRequests, shared `IndianContactRules`, bilingual messages in `lang/en|ta`).
- `Http/Resources` — API output; `Policies` — order/address ownership; `Enums` — `OrderStatus` state machine, roles, payment.
- `Services` — `CartService`, `OrderService` (transactional checkout, atomic stock), `ReviewService` (verified-buyer reviews),
  `SettingService`, `Admin/*`.
- `Payments` — `PaymentGateway` interface + `PaymentGatewayManager`; `CashOnDeliveryGateway`, `RazorpayUpiGateway` (online UPI, webhook-confirmed, API refunds), `ManualUpiGateway` (scan & pay, admin-verified). `Payments/Razorpay/RazorpayClient` wraps the REST API and signature checks.
- `Models/Concerns/HasTranslations` — `{"en","ta"}` JSON columns.

**Frontend (`resources/js/`)** — Vue 3 SPA: `pages/{shop,account,admin}`, reusable `components/ui`, Pinia stores,
`api/ApiResource.js` base class, `composables/useForm` (client + server validation), vue-i18n (`i18n/en.js`, `i18n/ta.js`).

## UPI payments

The UPI option at checkout is controlled by `.env` (not by an admin switch):

| `UPI_DRIVER` | What shoppers see |
|---|---|
| `auto` (default) | Razorpay UPI when `RAZORPAY_KEY_ID` + `RAZORPAY_KEY_SECRET` are set, otherwise **"UPI coming soon"** |
| `razorpay` | Razorpay UPI (shows "coming soon" until the keys are set) |
| `manual` | Scan the store QR and upload a screenshot; admin verifies (see below) |
| `off` | "UPI coming soon" — Cash on Delivery only |

After changing `.env` in production run `php artisan config:cache`. **Admin → Settings → UPI payments** shows the
mode in use (never the keys).

### Razorpay (recommended)
1. In the Razorpay Dashboard create API keys (start with **Test mode**) and set them in `.env`:
   ```
   UPI_DRIVER=auto
   RAZORPAY_KEY_ID=rzp_test_xxxxxxxx
   RAZORPAY_KEY_SECRET=xxxxxxxx
   RAZORPAY_WEBHOOK_SECRET=choose-a-long-random-string
   ```
2. **Webhooks** → add `https://YOUR-DOMAIN/api/webhooks/razorpay` with the same secret and the events
   `payment.captured`, `order.paid`, `payment.failed`, `refund.failed`.
3. Run the scheduler (it cancels unpaid orders after `PAYMENT_TIMEOUT_MINUTES`, default 30, and returns the stock):
   `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` (or `php artisan schedule:work`).
4. Before launch, switch to the **live** keys. The key secret and webhook secret stay on the server; the browser only
   ever receives the key id.

How it works: placing a UPI order creates a Razorpay order for the exact total (stock is held). Razorpay Checkout opens
(UPI only; set `RAZORPAY_UPI_ONLY=false` to also allow cards and net banking). On success the server checks the
payment signature and marks the order **Paid** and **Confirmed**. The webhook confirms it again if the shopper closes the
browser. If the shopper abandons payment, they can **Pay now** from the order page until it expires.

Refunds: when a paid order is cancelled (by the customer or the admin), the full amount is refunded automatically through
the Razorpay Refunds API. If that fails (or Razorpay reports `refund.failed`), the order shows **Refund via Razorpay** for
the admin to retry. Money captured for an order that had already expired is refunded automatically too.

### Cash on Delivery only in the local area
In **Admin → Settings → COD delivery area**, list where the shop can collect cash itself: 6-digit pincodes, a pincode start followed by `*` (`626*`), or district / city names, separated by commas. For any other address, checkout hides COD and the server refuses it, so couriered orders are paid by UPI. Leave it empty to offer COD everywhere. Switch on UPI (`UPI_DRIVER=manual` or Razorpay) before limiting COD, or customers outside the area cannot order.

### Manual scan & pay (`UPI_DRIVER=manual`)
Shoppers scan the store QR (amount already filled in) or tap *Pay with a UPI app* on a phone, then upload the payment
screenshot (and optionally the 12-digit UTR) before placing the order.

1. **Admin → Settings → UPI scan & pay**: enter the store UPI ID (e.g. `name@okaxis`) and the name shown to payers.
   Optionally upload the store's own QR from its bank / GPay / PhonePe Business app.
2. New UPI orders wait with payment status **Verifying**; **Orders → UPI to verify** lists them.
3. Open the order, compare the screenshot and UTR with the bank statement, then **Accept payment** (order confirmed),
   **Reject** (reason required; order cancelled, stock returned) or **Mark as refunded**.

A UTR can pay for only one order, and a re-used screenshot is flagged. Screenshots are stored privately in
`storage/app/private/payment-proofs`. Back that folder up, and use a persistent disk on hosts like Render.

## Policy pages
`/policies/shipping`, `/policies/refund`, `/policies/terms`, `/policies/privacy` (short links: `/shipping-policy`,
`/refund-policy`, `/terms`, `/privacy-policy`) and `/contact` are linked in the footer and at checkout.
Policy text is English only and lives in `resources/js/content/policies.js`. Fees, COD/UPI options and contact
details come from the live settings. Fill in **Admin → Settings → Business details** (legal name, FSSAI licence no.,
GSTIN, grievance officer): payment providers and the Consumer Protection (E-Commerce) Rules expect them. Have the
text reviewed by your CA/advisor and update `UPDATED` in that file when you change it.

## Product data notes (confirm with client)
- Pongal mix pack weight not given on the sheet → seeded as "1 Pack" ₹80.
- Sunflower oil has no price → seeded inactive (hidden) until priced in Admin → Products.
- Kanji and chapati "How to use" texts are placeholders; "Traditional Rice Mix" name was hard to read.
- Online prices from the sheet were used. Product images are rendered pack mock-ups — replace with real photos via Admin → Products.
#   m i x - s h o p  
 #   m a t h i - n a t u r a l s  
 