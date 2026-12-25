# Sample Ordering Redesign Implementation Plan

> **For agentic workers:** execute task by task with superpowers:executing-plans. The owner approved building directly from the spec, in one session.

**Goal:** Replace the sample popup, cart, checkout, payment, confirmation, tracking and emails with one consistent journey.

**Architecture:** Server-rendered Blade pages per step. Panels that change without a page load are rendered by the server and swapped in by one small script, so markup exists once. Existing services keep pricing and payment rules.

**Tech Stack:** Laravel, Blade, plain CSS and JavaScript in `public/assets`, Razorpay, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-25-sample-ordering-redesign-design.md`

## Global Constraints

- No new dependencies. No prices, sizes, arrival times or policies that the owner did not give.
- Dispatch text "5–7 working days". Refund text "Sample orders are non-refundable."
- The default size stays 10 × 10 cm, priced in sample settings. Extra sizes live in `sample_sizes`.
- The owner's sizes 30 × 30, 30 × 60, 60 × 60, 60 × 90 and 90 × 90 cm have no price yet, so they are saved switched off.
- Tap targets 44 px or more. No sideways scrolling at 360, 390, 768, 1024, 1440 and 1920 px.
- The bulk enquiry popup keeps its look and behaviour.

## Review Focus

- A customer pays an old Razorpay window after changing the order: the payment is recorded for the admin and the customer is told not to pay again.
- Two identical submissions arrive together: one order, no error page.
- A stone or size is switched off while it is in someone's selection: it stays visible with a reason and blocks checkout.
- The customer opens the site after paying in another tab: only the samples that were bought leave the selection.
- A country without postal codes (United Arab Emirates, Qatar): the order can still be placed.

## Tasks

### 1. Sizes, prices and speed
Files: migrations, `SampleSize`, `SampleSetting`, `SampleCartItem`, `SampleDefaults`, `SampleConfiguration`, `SamplePricing`, `SampleCartService`, `StoreSampleCartItemRequest`, `SampleCartController`.
- `SampleConfiguration::forProduct()` adds `sizes: list<{id: ?int, dimensions: string, first: float, additional: float}>`.
- `SampleCartService::addMany(Request, array{product_id, items: list}): Collection` saves all lines or none; `preview()` returns the added amount; `find()` never creates a cart.
- `SamplePricing::quote()` adds `unavailable: list<{id, name, image, slug, detail, reason}>`.
- Tests: many sizes and finishes in one add, all-or-nothing, switched-off size refused, size priced as its own group, browsing creates no cart, unavailable items reported.

### 2. Choose page and option panel
Files: `SampleCatalogue`, `SamplePageController`, `samples/index`, `samples/partials/*`, `components/samples/*`, `samples.css`, `samples.js`, `partials/bulk-inquiry`, `inquiry.css`, `inquiry.js`, header, footer, product page.
- `GET /samples` with `q`, `type`, `colour`, `finish`, `page`. 24 stones a page.
- Tests: search and filters, stones without samples hidden, query count does not grow with the number of stones.

### 3. Details, review, payment, done
Files: `SampleDetails`, `SampleDetailsRequest`, `SampleCheckoutController`, `SampleCheckout`, `RazorpayGateway`, views.
- `GET|POST /samples/details`, `GET|POST /samples/review`. Old `/samples/cart` and `/samples/checkout` redirect.
- Tests: details kept, one message per field, unpaid order updated in place, paid order never changed, payment for an older total recorded, live keys refused outside production.

### 4. Tracking, emails, admin
Files: `SampleOrderMailer`, `SampleOrderReceived`, `SampleOrderPaid`, `SampleOrderShipped`, `mail/samples/*`, `samples/track`, `admin/samples/sizes`, `SampleSizeController`, settings form, order page help text.
- Tests: each email sent once, mail failure does not block, size cannot be switched on without prices.

### 5. Clean-up and proof
- Remove old views, styles and scripts. Full suite, Pint, browser run at six widths, screenshots, side-by-side comparison.
