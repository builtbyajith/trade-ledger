# HardLedger — Offline-First Wholesale & Retail PVC & Hardware GST ERP

**HardLedger** is a production-grade **Wholesale & Retail Billing, Indian GST Accounting, E-Way Bill, Multi-Printer, and Inventory Management System** built on **Laravel 13**, **PHP 8.3+**, **MySQL 8 (InnoDB)**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, and **Chart.js**.

Designed for Indian PVC, plumbing, sanitaryware, electrical, and general hardware businesses running on local Windows environments (XAMPP / Laragon) with **100% offline asset bundling** and zero mandatory internet dependency for daily counter billing.

---

## Core Modules & Features

### 1. Executive Dashboard & Analytics
- Real-time KPI cards tracking **Today's Sales** (Retail vs. Wholesale), **Monthly Revenue** (net of Credit Notes), **Pending Khata Receivables**, **Vendor Payables**, **Net Monthly GST Liability** (Output GST minus Purchase ITC), and **Today's Gross Profit**.
- Offline **Chart.js** visualizations: **14-Day Retail vs. Wholesale Sales Trend**, **Revenue by Category**, and **6-Month Cash Flow (Invoiced vs. Collected)**.
- Actionable watchlists for **Top 5 Pending Khata Debtors**, **Low & Negative Stock Alerts**, and **Pending E-Way Bills**.

### 2. Fast Counter POS & Document Workflows
- **Dual Pricing Modes:** Instant switch between **Retail** (Tax-Inclusive MRP) and **Wholesale** (Tax-Exclusive `+ GST`), with multi-bill **Hold-Cart Tabs** (`Bill 1`–`Bill 3`) persisted in `localStorage`.
- **Fractional & Multi-Unit Quantities (`decimal(10,3)`):** Supports selling by base units (`Piece`, `Feet`, `Meter`, `Kg`, `Liter`) or bulk secondary units (`Bundle`, `Length`, `Box`, `Coil`, `Bag`) with automatic stock conversion.
- **Estimates / Delivery Challans (`EST/26-27/...`):** Issue non-GST challans to contractors/plumbers and convert them into sequential GST Tax Invoices (`PVC/26-27/...`) with one click.
- **Walk-In & Stock Guardrails:** Enforces configurable `allow_negative_stock` rules, prevents unpaid credit balances on walk-in customers, and includes a quick `+ New Customer` modal right on the POS screen.

### 3. Indian & Tamil Nadu GST Engine + E-Way Bill Compliance
- **Automated State Tax Splits:** Validates 15-digit buyer GSTINs, extracts the 2-digit State Code (`33` = Tamil Nadu), and automatically applies **Intra-State (`CGST + SGST`)** or **Inter-State (`IGST`)** with paisa-accurate rounding and composite-supply freight GST.
- **E-Way Bill Compliance (NIC JSON v1.0.04):** Automatically flags invoices exceeding **₹1,00,000** (Tamil Nadu intra-state, configurable to ₹50,000) or **₹50,000** (inter-state), captures Part-B transport details (Vehicle No, Transporter ID, Distance), and exports valid NIC offline `.json` files for direct upload to the E-Way Bill Portal.
- **CA-Ready GST Exports:** Monthly **GSTR-1** sales & CDNR/CDNUR credit note CSV export and **GSTR-2B** Purchase ITC register (including vendor Debit Note reversals).

### 4. Inventory, Purchases, Returns & Khata Ledgers
- **Immutable Stock Ledger:** Every sale, purchase, customer return, vendor damage return, and warehouse adjustment is logged chronologically with running `balance_after`.
- **Sales Returns (`CN/26-27/...`) & Vendor Damage Returns (`DN/26-27/...`):** Reverses stock, GST liability/ITC, and party balances while enforcing strict remaining-returnable quantity caps.
- **Purchase Entry & Inline Margin Pricing:** Tracks supplier bills, unloaded damaged quantities, batch purchase cost history, and inline Wholesale/Retail selling price updates.
- **Customer & Supplier *Khata* Ledgers:** Tracks partial and lump-sum payments (`Cash`, `UPI`, `NEFT/RTGS`, `Cheque`) with printable A4 party statements.

### 5. Adaptive Multi-Printer & Offline Barcode Engine
- Dynamically adapts print output per billing mode (`A4 GST Invoice`, `A5 Half-Page Invoice`, `80mm Thermal Roll`, `58mm Thermal Roll`).
- Generates 100% offline **Code-128 SVG Barcode & MRP Price Labels** (`50x25mm`, `38x25mm 2-up`, and A4 sticker sheets) via `picqer/php-barcode-generator`.

### 6. Role-Based Access, Built-In User Guide & Demo Mode
- **Owner vs. Staff Roles:** Restricts purchase cost prices, profit margins, purchases, vendor debit notes, credit notes, GST reports, and settings to `owner` accounts.
- **Built-In Interactive Manual & Floating AI Copilot UI:** Includes a 6-tab **How It Works** user guide modal and a draggable **AI Copilot** chat widget ready for future LLM tool-calling integration.
- **Demo Mode (`DEMO_MODE=true`):** Enables a header **Setup & Feedback Checklist** drawer for prospective clients and a secret-key-protected admin viewer (`/demo-feedback?key=...`).

---

## Tech Stack
- **Backend:** PHP 8.3+, Laravel 13, MySQL 8 (InnoDB with `DB::transaction()` and deadlock-safe `lockForUpdate()`)
- **Frontend:** Blade, Vite, Tailwind CSS v4, Alpine.js, Chart.js (100% bundled offline)
- **Barcodes:** `picqer/php-barcode-generator`

---

## Local & Demo Server Installation

```bash
# 1. Clone the repository
git clone https://github.com
cd trade-ledger

# 2. Install PHP & Node dependencies
composer install
npm install

# 3. Configure environment
cp .env.example .env
php artisan key:generate
```

Update your `.env` file with your MySQL credentials and app mode:
```env
APP_NAME="HardLedger"
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=trade_ledger
DB_USERNAME=root
DB_PASSWORD=

# Set DEMO_MODE=false when installing on a client's final local shop PC
DEMO_MODE=true
DEMO_ADMIN_KEY=hardledger2026
```

Run migrations, seed realistic demo data, and build offline assets:
```bash
php artisan migrate:fresh --seed
npm run build
```

---

## Verification & Testing

```bash
# Compile & verify all Blade templates
php artisan view:cache && php artisan view:clear

# Run the feature & concurrency audit test suite against MySQL
php artisan test

# Create a timestamped local SQL backup
php artisan app:backup-database
```
