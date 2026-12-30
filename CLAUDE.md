# HardLedger — Architecture & GST Guardrails

**HardLedger** is an offline-first Wholesale & Retail PVC/Hardware Billing, Indian GST, E-Way Bill, Multi-Printer, and Inventory Management System built with Laravel 13.

> Do **not** rename the root project folder (`trade-ledger`) or the MySQL database (`trade_ledger`); local XAMPP and deployment paths depend on them.

---

## 1. Tech Stack & Offline Constraint

- **Backend:** Laravel 13 (`^13.17`), PHP `^8.3`, MySQL 8 (InnoDB) for live/demo runtime (SQLite compatible migrations).
- **Frontend:** Blade templates, Vite (`vite-plugin-laravel`), Tailwind CSS v4 (`@tailwindcss/vite`), Alpine.js (`^3.17.6`), Chart.js (`window.Chart` exposed in `resources/js/app.js`).
- **Barcodes:** `picqer/php-barcode-generator` (`^3.4`) rendering inline offline Code-128 SVG stickers.
- **Strict Offline Rule:** **Zero external CDNs (`http://` or `https://`)** are permitted in application or print views (`print/*.blade.php`, `labels/print.blade.php`, `layouts/app.blade.php`). All JS, CSS, fonts, charts, and barcodes must be bundled locally via `npm run build`.
- **Responsive Layout:** Fixed collapsible desktop sidebar (`lg:fixed lg:inset-y-0 lg:left-0`) + mobile/tablet slide-over drawer (`< lg`), sticky top header with **How It Works** guide (`<x-user-guide-modal />`), circular hover/click user avatar dropdown, and `overflow-x-auto` wrappers around all data tables.

---

## 2. Indian & Tamil Nadu GST Rules

- **Default Home State:** `33` (Tamil Nadu), sourced from `ShopSetting::first()->state_code`.
- **Tax Split (`GstEngineService::calculateInvoiceTotals()`):**
  - **Intra-State (`place_of_supply_code === home_state_code`):** Exact 50/50 split where `sgst = round(total_tax - cgst, 2)` to eliminate 1-paisa rounding drift; `igst = 0.00`.
  - **Inter-State (`!== home_state_code`):** Full `igst`; `cgst = 0.00`, `sgst = 0.00`.
- **Billing Modes:**
  - **Retail:** Respects `products.is_tax_inclusive` (MRP back-calculation when `true`).
  - **Wholesale:** Always **Tax-Exclusive** (`+GST`), both in POS (`PosController`) and Estimate conversion (`InvoiceController::convertEstimate()`).
  - **Freight / Loading:** Passed separately via `apply_freight_gst` flag; when enabled, taxed at the highest item GST rate (composite supply rule) and kept separate from `invoices.taxable_total`.
  - **Frontend Parity:** Alpine.js calculations in `resources/views/pos/create.blade.php` must mirror `GstEngineService` exactly. Unit price input on POS is `readonly` so displayed totals match authoritative server-side pricing.
- **E-Way Bill Compliance (`EWayBillService`):**
  - Triggered when `grand_total >` threshold on `tax_invoice`:
    - Intra-state TN (`33`): `> ₹1,00,000` (or `> ₹50,000` when `shop_settings.eway_intra_use_50k` is `true`).
    - Inter-state (`!== 33`): `> ₹50,000` (`eway_inter_state_limit`).
  - Exports NIC E-Way Bill JSON **v1.0.04** (`buildNicJson()`) where `totalValue + cgstValue + sgstValue + igstValue + otherValue === totInvValue` to the exact paisa.
  - E-Way Bill number validation is strictly `digits:12` (`saveEwayDetails` & `updateEwayBill`).
- **Immutable Financial Documents & FY Sequences (`DocumentSequenceService`):**
  - All document numbers are `≤ 16` characters per GST rule 46(b): `PVC/YY-YY/0001` (`tax_invoice`), `EST/YY-YY/0001` (`estimate`), `CN/YY-YY/0001` (`credit_note`), `DN/YY-YY/0001` (`debit_note`).
  - Tax invoices are never mutated or deleted; returns are issued as sequential **Credit Notes** (`CreditNote`) or **Debit Notes** (`PurchaseReturn`).
  - **GST Reports (`ReportService`):**
    - `getGstr1Rows()`: B2B/B2C tax invoices (including taxed freight) plus Credit Notes tagged `CDNR` (B2B) or `CDNUR` (B2C) with negative values.
    - `getGstr2bRows()`: Purchase bills minus Vendor Damage Returns (`DEBIT_NOTE` negative rows).

---

## 3. Fractional & Multi-Unit Quantities

- Quantities and stock balances use **`decimal(10,3)` / `decimal(12,3)`** across `products`, `stock_movements`, `invoice_items`, `purchase_items`, `credit_note_items`, and `purchase_return_items`.
- Products define a `base_unit` (e.g., `Length`, `Piece`, `Kg`), optional `secondary_unit` (e.g., `Bundle`, `Box`, `Bag`), and `conversion_factor` (`decimal(10,3)`).
- Inventory is always tracked and deducted in **`base_unit`**. Print views trim trailing `.000` on whole quantities.

---

## 4. Service-Layer & Concurrency Standards

Keep controllers thin and delegate core accounting, stock, tax, and sequence logic to `app/Services/`:

| Service | Responsibility |
| --- | --- |
| `DocumentSequenceService` | Financial-year (`Apr–Mar`) sequential counters using `insertOrIgnore()` + `lockForUpdate()`. |
| `GstEngineService` | GSTIN regex/state extraction, tax-inclusive/exclusive line math, freight GST, and rounding. |
| `EWayBillService` | Threshold detection and NIC v1.0.04 JSON payload generation. |
| `StockLedgerService` | Transactional immutable `stock_movements` recording with `lockForUpdate()` and `allow_negative_stock` enforcement. |
| `LedgerService` | Customer *Khata* statements and FIFO payment allocation (`doc_type = 'tax_invoice'` only). |
| `SupplierLedgerService` | Supplier payable statements and FIFO payout allocation. |
| `CreditNoteService` | Sales return Credit Notes with returnable qty caps, `round_off`, stock restoration, and `invoice.balance_due` updates. |
| `PurchaseReturnService` | Vendor damage Debit Notes (`accepted_qty` basis, handles 100% damaged lines), stock deduction, and `purchase.balance_due` updates. |
| `ReportService` | Dashboard KPIs, 14-day trend, category breakdown, 6-month cash flow, top debtors, GSTR-1, and GSTR-2B datasets. |
| `PrintService` | Format resolution for `a4`, `a5`, `thermal_80mm`, `thermal_58mm`, and barcode label layouts. |
| `NumberToWordsService` | Indian Rupee/Paise words formatting for A4 invoices and Credit Notes. |

### Mandatory Write-Safety Rules
- **Transactions:** Every write operation (POS billing, Estimate conversion, Credit Note, Purchase stock-in, Vendor Return, Stock Adjustment, Customer/Supplier Payment) must run inside `DB::transaction()`.
- **Deadlock-Safe Locking:** Always pre-lock rows using `lockForUpdate()` ordered by **`id` ASC** (`Product`, `InvoiceItem`, `PurchaseItem`) and sort stock ledger mutations by `product_id` ASC.
- **Negative Stock Toggle:** Enforce `shop_settings.allow_negative_stock` strictly inside `StockLedgerService::record()`. When `false`, block deductions below zero (`ValidationException`). When `true`, allow with `[NEGATIVE STOCK ALLOWED]` in `stock_movements.notes` and `Log::warning()`.
- **Walk-In Credit Guardrail:** In `PosController::store()`, `doc_type === 'tax_invoice'` with `customer_id === null` cannot leave `balance_due > 0`.
- **Returnable Qty Caps:** Aggregate duplicate item IDs inside `CreditNoteService` and `PurchaseReturnService` so concurrent or duplicate-row requests cannot exceed `original_qty - already_returned_qty`.
- **Migrations Compatibility:** Any schema migration affecting enums or column definitions must stay compatible with both **MySQL** and **SQLite**.

---

## 5. Models Inventory (`app/Models/`)

`Category`, `CreditNote`, `CreditNoteItem`, `Customer`, `DemoFeedback`, `IndianState`, `Invoice`, `InvoiceItem`, `Payment`, `Product`, `ProductPriceHistory`, `Purchase`, `PurchaseItem`, `PurchaseReturn`, `PurchaseReturnItem`, `ShopSetting`, `StockMovement`, `Supplier`, `SupplierPayment`, `User`.

- Ensure `User` keeps `'role'` in `#[Fillable]`.
- Maintain explicit `decimal:2` (currency/GST), `decimal:3` (qty/stock/conversion), `boolean`, `date`, `datetime`, and `array` casts.

---

## 6. RBAC, Routes & Demo Mode

### Gates (`app/Providers/AppServiceProvider.php`)
All owner gates check `$user->role === 'owner'`:
- `is-owner`
- `view-cost-and-profit`
- `manage-purchases`
- `manage-credit-notes`
- `manage-reports`
- `manage-settings`

- **Staff Restrictions (`403`):** Staff cannot access `purchases.*`, `purchase-returns.*`, `suppliers.*`, `credit-notes.*`, `reports.*`, `settings.*`, `products.create/store/edit/update/destroy`, `categories.store/update/destroy`, or `stock-ledger.adjust` via UI links or direct URLs.
- **Owner-Only Sidebar Order (`layouts/app.blade.php`):** `Purchases & Stock-In` → `Debit Notes (Vendor Returns)` → `Suppliers` → `GST Reports & Exports` → `Shop & Printer Settings`. Customer Credit Notes live inside `Sales, Estimates & CN`.
- **Demo Mode (`config/app.php`):**
  - `DEMO_MODE` (`config('app.demo_mode')`): Controls the top-header **Setup & Feedback Checklist** button, one-time dismissible spotlight callout, `<x-demo-checklist-widget />` slide-over drawer, and `POST /demo-feedback` (`404` when disabled).
  - `DEMO_ADMIN_KEY` (`config('app.demo_admin_key')`, default `hardledger2026`): Protects `/demo-feedback` (`demo-feedback.index`) and `/demo-feedback/export` (`demo-feedback.export`) via constant-time `hash_equals()` and `session(['demo_admin_unlocked' => true])`. Returns **`abort(404)`** when unauthenticated/wrong key. The **Client Feedback** link is intentionally omitted from visible sidebars.
- **AI Copilot Widget (`<x-ai-assistant-widget />`):** Owner-only (`@can('is-owner')`), `print:hidden`, draggable via Pointer Events, currently a Phase 2 Preview UI ready for a `fetch('/ai/chat')` backend hookup.

---

## 7. Seeders & Mandatory Verification Commands

- `DatabaseSeeder` runs: `IndianStateSeeder`, `ShopSettingSeeder` (`HardLedger Demo Store`), `UserSeeder`, `CategorySeeder`, `ProductSeeder`, and `DemoTransactionSeeder` (idempotent 10-day dataset using real Services).
- Always verify changes with:

```powershell
php artisan optimize:clear
php artisan view:cache; php artisan view:clear
php artisan route:list --except-vendor
npm run build
php artisan test
php artisan migrate:fresh --seed
```

> **Local PHP Note:** If `pdo_sqlite` is not enabled in the local Windows `php.ini`, run `php artisan test` against MySQL (`DB_CONNECTION=mysql`, `DB_DATABASE=trade_ledger`) and follow with `php artisan migrate:fresh --seed` to leave the demo database clean.
