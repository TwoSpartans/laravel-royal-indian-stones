# Sample ordering redesign

Status: waiting for approval. Items marked **(my call)** were chosen by the builder and can be changed.

## Why

Buyers judge stone by handling it. Ordering a sample should be easy, look premium, and end in a paid order the team can dispatch. Today the only way in is a popup on a product page, the cart empties before payment, and live payments are refused by the code.

## Goals

- One journey: Choose, Details, Review and pay, Done.
- A customer can pick several sizes and finishes of the same stone and add them together.
- Every page, panel, message and email uses one set of components.
- Live payment can work in production once live keys are present.

## Not included

- Bulk enquiry popup: keeps its look and behaviour. It shares the sample stylesheet and script today, so it must be separated carefully.
- Restyling the three existing admin setup screens (prices and countries, products, size grades).
- Stock counts. "Unavailable" uses the existing samples on/off switch.
- Deployment.

## Business terms shown to customers

| Term | Text source |
|---|---|
| Standard sample | 10 × 10 cm, USD 100 first, USD 50 each additional (admin settings) |
| Pebbles, cobbles, chips | USD 100 for the first 3 kg, USD 25 per extra kg, up to 20 kg (admin settings) |
| Shipping | Free, to the 28 supported countries (admin settings) |
| Dispatch | "Dispatched in 5–7 working days" (owner, 2026-12-25) |
| Refunds | "Sample orders are non-refundable" (owner, 2026-12-25) |

Dispatch is not arrival. No arrival time is promised anywhere. The no-refund line appears in the introduction, beside the pay button, and in the emails. Prices are always read from settings, never typed into a page.

## Approaches considered

1. **Separate pages per step (chosen by the owner).** Best on phones, normal Back button, each step can be tested alone.
2. One long page. Fewer loads, but long on phones and errors are hard to find.
3. Everything in a popup. Quick from a product page, but cramped and fragile.

## The journey

### 1. Choose: `/samples`
- Short introduction: what a sample is, how it works in three steps, size, cost, shipping, dispatch, refunds.
- Search, plus filters for stone type, colour and finish. Filters live in the address, so Back and sharing work. 24 stones per page.
- Card: large image, name, stone type, finish count, "Choose options". Added stones show "2 in your samples".
- Selected samples: side panel on desktop, bottom bar on phones that opens the full list. Both allow quantity changes and removal.
- Links to this page from the header sample icon, the footer and product pages.

### Option panel (same on `/samples` and product pages)

```
┌────────────────────────────────────┐
│ [large image]   Agra Red Sandstone │
│ Size     (10 × 10 cm) ( size 2 )   │
│ Finish                             │
│   Honed              [−] 1 [+]     │
│   Brushed            [−] 0 [+]     │
│   Flamed             [−] 2 [+]     │
│ Switching size keeps your choices  │
│ 3 samples            adds $200     │
│ [ Add 3 samples ]                  │
└────────────────────────────────────┘
```

- Quantities are kept per size and finish, and one tap adds all of them. All are saved, or none.
- Pebbles, cobbles and chips use the same layout, with size grades and weight in kg.
- The amount shown is the real increase to the order, calculated by the server.
- If options fail to load, the panel shows an error with Retry, and Add is not available. It never keeps the previous stone.
- On success the panel confirms in place, with "Keep choosing" and "Continue". There is no second popup.

### 2. Details: `/samples/details`
- Name, company (optional), email, phone with country code, delivery address, billing address if different, notes (optional).
- Correct phone keyboards and autofill. A message under every invalid field, focus moves to the first one, and a summary is announced to screen readers.
- Entries are kept in the customer's session, so moving between steps loses nothing.

### 3. Review and pay: `/samples/review`
- Samples, contact, delivery and billing, and charges. Each has Edit, which returns here afterwards.
- "Place order and pay" saves the order, then opens Razorpay at `/samples/orders/{reference}/pay`.
- That page also handles a failed, closed or retried payment.

### 4. Done: `/samples/orders/{reference}/confirmation`
- Success message, reference with a copy button, samples, address, total, dispatch time, what happens next, tracking link.
- An unpaid order shows "Payment not completed" with a pay button, never the success design.

### Tracking: `/samples/track`
- Same components, with a progress line from Paid to Delivered and the carrier link. Linked from the footer and all emails.

Old addresses `/samples/cart` and `/samples/checkout` redirect to the new pages.

## Rules

**Selection stays until payment succeeds.** If the customer changes samples or address after placing an unpaid order, the same order and reference are updated under a lock, and the change is written to its history. A paid, refunded or cancelled order is never changed.

**A payment for an older total is never lost.** If a payment arrives whose amount no longer matches, the order history says so for the admin to resolve. Today it is silently ignored.

**No duplicates.** The button locks after one press. The checkout token stays unique, and if two requests arrive together the second gets the first order instead of an error.

**Items that become unavailable** stay visible with a reason and a Remove button, and block Continue until removed.

**The server checks everything:** availability, size, finish, quantity, weight, country, price and total.

**Live payment.** Remove the block that refuses live charges in production. Keep the block that refuses live keys anywhere else. Customers never see configuration messages; they see "Payment is temporarily unavailable" with contact details.

## Size choice

Slab and tile samples have one size today. Each size gets its own dimensions, first price and additional price.

- Every size is offered on every standard stone, in all of that stone's finishes **(my call)**. A stone with its own dimensions set in admin offers only that one **(my call)**.
- Each size is priced as its own group: first price once, then the additional price **(my call)**. It follows how differently priced samples already work.
- 10 × 10 cm at the current price is the first size. Others are added in a new "Sample sizes" admin screen, built with the new admin design. No size or price is invented.
- With one size active, the size row shows it as plain text.

## Database changes (need approval, all additions)

1. New table `sample_sizes`: dimensions, first price, additional price, position, available.
2. `sample_cart_items.sample_size_id`, optional. Existing cart rows count as 10 × 10 cm.
3. `sample_settings.dispatch_time` and `sample_settings.refund_note`, optional text editable in admin.
4. Content edit: FAQ "Do you arrange for samples?" changes to: "Yes. You can order samples online. A standard sample is 10 × 10 cm and costs USD 100, with each additional sample at USD 50. Shipping is free to the countries listed at checkout. Samples are dispatched in 5–7 working days and are non-refundable."

Existing orders are untouched. Order items already store their size as text.

## Emails

HTML with a plain-text version, using the brand colours and tone.

| Email | To | When |
|---|---|---|
| Order received | Customer | Once, when the order is first placed |
| Payment received | Customer and admin | Once, when payment is verified (exists today) |
| Shipped | Customer | Once, when the admin first marks it Shipped, with tracking if entered |

A mail failure never blocks an order. The admin order page says that marking Shipped sends an email. Bulk actions cannot mark orders Shipped, so they send nothing.

## Design system

Existing brand tokens only: accent `#bd4c2c`, paper `#f4f1ec`, line `#e4ddd4`, Mulish headings, Source Sans 3 text, 6 px button and 12 px card corners.

Components: page header, step indicator, stone card, option panel, quantity control, button (primary, secondary, text), field, alert (info, success, error), selected-samples panel, price summary, address block, status line, empty state, loading placeholder.

- Tap targets at least 44 px, visible focus, labels on every control, reduced motion respected.
- On phones the main button sits in a fixed bottom bar, and the WhatsApp button moves above it on sample pages.
- Stone photos are 800 px wide, so cards and panels never show them larger than that.

## Speed

- Stop running the 50-query sample defaults check on every page. Run it only when settings are missing.
- Create a cart record only when the first sample is added.
- Load all options for a page of stones together. Target: no per-stone queries on `/samples`.
- Use the site's existing AVIF and WebP images, lazy-loaded below the first row.

## Testing

- Keep the current 39 tests, changing only those whose behaviour this design changes.
- New tests: several sizes and finishes in one add, all-or-nothing add, tampered size or price, unpaid order updated in place, payment for an older total, simultaneous submissions, unavailable items, each email sent once, redirects, query count on `/samples`.
- Browser run at 360, 390, 768, 1024, 1440 and 1920 px: overflow, tap size, keyboard-only use, screenshots of every step and state, side-by-side comparison.
- A full Razorpay test payment on phone, tablet and desktop sizes. Needs the owner's test keys.

## Build order

1. Database additions, sizes, pricing and the speed fixes.
2. Components, Choose page and option panel.
3. Details, Review, payment and Done.
4. Tracking, emails and admin additions.
5. Remove old views, styles and scripts; full test run and screenshots.
