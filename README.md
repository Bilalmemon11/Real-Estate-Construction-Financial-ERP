# BuildLedger Pro — Real Estate & Construction Financial ERP

A lightweight, executive-grade **Real Estate & Construction Expenses and Receivables Management ERP** built with **Laravel 11**, **SQLite**, **Bootstrap 5.3**, **Vanilla JavaScript (ES6+)**, and **Chart.js 4**.

Designed for builders, developers, and real estate firms managing multiple active construction sites simultaneously in **PKR (Rs.)**, with strict **Physical Cash vs. Bank Account** vault separation, real-time analytics, CSV/Excel exports, automated nightly SQLite backups, and a one-click silent Windows desktop launcher.

---

## Key Features

### 1. Multi-Project Management (`projects`)
- Track multiple construction sites concurrently (e.g., *Al-Madina Heights*, *Gulshan Villas Phase II*, *Royal Plaza*).
- Store project name, location, estimated budget (PKR), start date, and lifecycle status (`Planning`, `In Progress`, `Finishing`, `Completed`).
- **Global Project Filter** in the top navigation bar dynamically updates all dashboard KPIs, charts, and ledger tables via Fetch API without full page reloads.
- Real-time budget utilization progress bar and per-site net financial position.

### 2. Strict Cash vs. Bank Vault Tracking
- Every incoming receivable and outgoing construction expense is tagged as either:
  - **Physical Cash** (Cash in Hand / Site Petty Cash)
  - **Bank Account / Online Transfer** (Meezan Bank, HBL, Raast, IBFT, Cheque, Pay Order)
- Live calculation of:
  - **Net Cash in Hand** (`Cash Receivables - Cash Expenses`)
  - **Net Bank Balance** (`Bank Receivables - Bank Expenses`)
  - **Combined Net Liquidity** (`Total Receivables - Total Expenses`)

### 3. Receivables Management (`receivables`)
- Category tagging: *Booking Advance*, *Down Payment*, *Monthly/Quarterly Installment*, *Possession Payment*, *Plot/Flat Transfer Fee*, *Investor Capital*.
- Captures client/investor name, unit/plot reference (e.g., `Flat A-402`), payment mode, bank/cheque reference, amount (PKR), transaction date, and remarks.
- Searchable and filterable by project, category, payment mode, and date range.

### 4. Construction Expenses Management (`expenses`)
- Category tagging: *Cement & Steel*, *Bricks, Sand & Crush*, *Labor & Contractors*, *Electrical & Plumbing*, *Tiles, Paint & Finishing*, *Map Approvals & Legal*, *Machinery, Transport & Fuel*, *Site Office & Misc*.
- Captures vendor/contractor name, payment mode, receipt/voucher number, amount (PKR), transaction date, and notes.

### 5. Executive Dashboard, Charts & Exports
- **Deep Navy (`#0A1128`) & Cyan (`#00A3FF`)** responsive UI with live sidebar vault snapshot.
- **Interactive Chart.js 4 Visualizations**:
  - Cash vs. Bank Inflow, Outflow & Net Balance Comparison (Bar Chart)
  - Category-Wise Receivables Breakdown (Doughnut Chart)
  - Category-Wise Construction Expenses Breakdown (Horizontal Bar Chart)
- **One-Click CSV / Excel Export** (UTF-8 BOM formatted with filtered totals) and **Print-Ready Ledger** views.

### 6. Automatic Nightly SQLite Database Backups
- Built-in Laravel Artisan command (`php artisan db:backup`) uses SQLite's lock-safe `VACUUM INTO` to create timestamped snapshots in `storage/app/backups/`.
- Scheduled via Laravel's native scheduler (`routes/console.php`) to run every night at **11:55 PM (`Asia/Karachi`)**, retaining the latest **30 daily backups** automatically.
- Startup safety check (`--if-missing-today`) guarantees a daily backup even if the laptop is powered off at night.

### 7. Desktop App Mode Launcher & Auto-Stop (`Do-not-delete/`)
- Includes `start.vbs`, `start.bat`, `stop.bat`, `backup-silent.vbs`, custom `buildledger.ico`, and `install-client-desktop-shortcut.bat`.
- Double-clicking the Desktop icon opens BuildLedger Pro in a clean **Microsoft Edge / Google Chrome App Window** (no URL bar or browser tabs) silently with zero terminal windows.
- Closing the application window (`X`) **automatically stops** the local Laravel server.
- Running `install-client-desktop-shortcut.bat` once on the client's laptop creates the Desktop icon and registers the **11:55 PM daily Windows Task Scheduler backup**.

---

## Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.2+, Laravel 11.x (MVC, Resource Controllers, Form Request Validation, Eloquent ORM) |
| **Database** | SQLite (`database/database.sqlite`, `foreign_key_constraints = true`) |
| **Frontend** | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, Vanilla JavaScript (ES6+ Fetch API), Chart.js 4 |
| **Testing** | PHPUnit 10.5 (In-memory SQLite feature test suite) |

---

## Database Schema

- **`projects`**: `id`, `name`, `location`, `estimated_budget`, `start_date`, `status`, `timestamps`
- **`receivables`**: `id`, `project_id` (FK -> `projects.id`, cascade delete), `payer_name`, `unit_reference`, `category`, `payment_mode` (`cash` | `bank`), `reference_no`, `amount`, `transaction_date`, `notes`, `timestamps`
- **`expenses`**: `id`, `project_id` (FK -> `projects.id`, cascade delete), `vendor_name`, `category`, `payment_mode` (`cash` | `bank`), `voucher_no`, `amount`, `transaction_date`, `notes`, `timestamps`

---

## API & Web Endpoints

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/` | Single-page Executive Dashboard (`dashboard.blade.php`) |
| `GET` | `/api/dashboard-summary` | Aggregated KPIs, vault balances, category groupings (`?project_id=&start_date=&end_date=`) |
| `GET/POST/PUT/DELETE` | `/api/projects` | Full CRUD for construction sites with financial rollups |
| `GET/POST/PUT/DELETE` | `/api/receivables` | Filterable CRUD for client/investor inflows |
| `GET/POST/PUT/DELETE` | `/api/expenses` | Filterable CRUD for construction outflows |
| `GET` | `/export/csv` | Downloadable CSV report (`?type=receivables\|expenses&project_id=...`) |

---

## Installation & Setup

### Prerequisites
- PHP 8.2+ with `pdo_sqlite` extension enabled (e.g., XAMPP)
- Composer 2.x

### Quick Start
```bash
# 1. Clone the repository
git clone https://github.com/Bilalmemon11/Real-Estate-Construction-Financial-ERP.git
cd Real-Estate-Construction-Financial-ERP

# 2. Install PHP dependencies
composer install

# 3. Environment setup
cp .env.example .env
php artisan key:generate

# 4. Create the SQLite database file
# On Windows PowerShell:
New-Item -ItemType File -Path database\database.sqlite -Force
# On macOS / Linux:
# touch database/database.sqlite

# 5. Run migrations (add --seed for 3 sample PKR projects & 24 transactions)
php artisan migrate
# Or with demo data:
# php artisan migrate --seed

# 6. Start the local server
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser.

---

## Client Laptop Deployment (Windows)

1. Clone or copy the project folder onto the client's Windows laptop (with XAMPP/PHP installed) and complete the 1-time setup (`composer install`, `.env`, `php artisan key:generate`, `database/database.sqlite`, `php artisan migrate`).
2. Open the **`Do-not-delete`** folder and double-click **`install-client-desktop-shortcut.bat`** once.
3. This automatically:
   - Creates the **BuildLedger Pro** custom icon shortcut on the Desktop.
   - Registers the **BuildLedger Pro Nightly Backup** task in Windows Task Scheduler (`11:55 PM` daily via `backup-silent.vbs`).
4. Double-clicking **BuildLedger Pro** on the Desktop opens the app in a clean standalone Desktop App window (no address bar/tabs), runs a daily backup safety check on launch, and **automatically stops the local server + creates a fresh post-session SQLite backup when the user closes (`X`) the window**.

### Manual Backup & Scheduler Commands
```bash
# Run an immediate SQLite backup
php artisan db:backup

# View scheduled tasks
php artisan schedule:list

# Run the Laravel scheduler worker manually
php artisan schedule:work
```

---

## Running Tests

```bash
php artisan test
```

All tests run against an isolated `:memory:` SQLite database configured in `phpunit.xml` and never modify `database/database.sqlite`.

---

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
