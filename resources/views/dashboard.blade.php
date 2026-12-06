<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>BuildLedger Pro — Real Estate & Construction Financial ERP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/erp.css') }}" rel="stylesheet">
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="erp-shell">
    <!-- Deep Navy Sidebar -->
    <aside class="erp-sidebar" id="erpSidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">
                <i class="bi bi-building-fill-gear"></i>
            </div>
            <div>
                <div class="brand-title">BuildLedger Pro</div>
                <div class="brand-subtitle">Construction Financial ERP</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="sidebar-section-label">Financial Modules</div>
            <button class="erp-nav-link active" data-section="overview">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Overview Dashboard</span>
            </button>
            <button class="erp-nav-link" data-section="receivables">
                <i class="bi bi-arrow-down-left-circle-fill"></i>
                <span>Receivables Ledger</span>
            </button>
            <button class="erp-nav-link" data-section="expenses">
                <i class="bi bi-arrow-up-right-circle-fill"></i>
                <span>Expenses Ledger</span>
            </button>
            <button class="erp-nav-link" data-section="projects">
                <i class="bi bi-buildings-fill"></i>
                <span>Projects Manager</span>
            </button>

            <div class="sidebar-section-label mt-3">Quick Actions</div>
            <button class="erp-nav-link" id="sidebarAddReceivable">
                <i class="bi bi-plus-circle text-info"></i>
                <span>Record Receivable</span>
            </button>
            <button class="erp-nav-link" id="sidebarAddExpense">
                <i class="bi bi-dash-circle text-danger"></i>
                <span>Record Expense</span>
            </button>
            <button class="erp-nav-link" id="sidebarAddProject">
                <i class="bi bi-folder-plus text-warning"></i>
                <span>New Construction Site</span>
            </button>
        </nav>

        <!-- Mini Vault Snapshot in Sidebar -->
        <div class="sidebar-vault-mini">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="label">Vault Snapshot</span>
                <span class="badge bg-info bg-opacity-25 text-info" style="font-size: 0.65rem;">LIVE PKR</span>
            </div>
            <div class="mb-2">
                <div class="label">Cash in Hand</div>
                <div class="value tabular-nums text-warning" id="sidebarNetCash">Rs. 0</div>
            </div>
            <div>
                <div class="label">Bank Balance</div>
                <div class="value tabular-nums text-info" id="sidebarNetBank">Rs. 0</div>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="erp-main">
        <!-- Sticky Executive Top Bar -->
        <header class="erp-topbar">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" id="mobileMenuBtn" aria-label="Toggle Menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div>
                        <h5 class="mb-0 fw-bold" id="topbarTitle">Overview Dashboard</h5>
                        <div class="text-muted small" id="topbarScopeLabel">Consolidated Portfolio · All Construction Sites</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <!-- Global Project Filter Dropdown -->
                    <div class="project-selector-wrap">
                        <i class="bi bi-funnel-fill text-primary me-1"></i>
                        <select id="globalProjectFilter" class="form-select form-select-sm" aria-label="Global Project Filter">
                            <option value="all">All Projects (Consolidated Portfolio)</option>
                        </select>
                    </div>

                    <!-- Global Date Range Filter -->
                    <div class="d-none d-xl-flex align-items-center gap-1 bg-light border rounded-3 px-2 py-1">
                        <i class="bi bi-calendar3 text-muted small"></i>
                        <input type="date" id="globalStartDate" class="form-control form-control-sm border-0 bg-transparent p-0" style="width: 118px;" title="Start Date">
                        <span class="text-muted small">–</span>
                        <input type="date" id="globalEndDate" class="form-control form-control-sm border-0 bg-transparent p-0" style="width: 118px;" title="End Date">
                        <button class="btn btn-link btn-sm text-muted p-0 ms-1" id="clearGlobalDates" title="Clear Date Filter">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </div>

                    <!-- Quick Entry Buttons -->
                    <button class="btn btn-cyan btn-sm px-3" id="topbarAddReceivable">
                        <i class="bi bi-plus-lg me-1"></i>Receivable
                    </button>
                    <button class="btn btn-navy btn-sm px-3" id="topbarAddExpense">
                        <i class="bi bi-plus-lg me-1"></i>Expense
                    </button>
                </div>
            </div>
        </header>

        <!-- Dynamic Section Content -->
        <main class="erp-content">
            <!-- Print Statement Header -->
            <div class="print-header mb-4 pb-2 border-bottom">
                <div class="d-flex justify-content-between align-items-end">
                    <div>
                        <h3 class="fw-bold mb-0">BuildLedger Pro — Financial Statement</h3>
                        <div class="text-muted small" id="printScopeText">Consolidated Portfolio</div>
                    </div>
                    <div class="text-end small text-muted" id="printTimestamp"></div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 1: EXECUTIVE OVERVIEW DASHBOARD                   -->
            <!-- ========================================================= -->
            <section id="section-overview" class="erp-section active">
                <!-- KPI Row -->
                <div class="row g-3 mb-4">
                    <!-- Total Receivables -->
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="erp-card kpi-card kpi-receivables">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="kpi-label">Total Receivables</div>
                                    <div class="kpi-value tabular-nums mt-1 text-success" id="kpiReceivablesTotal">Rs. 0</div>
                                </div>
                                <div class="kpi-icon" style="background: var(--emerald-soft); color: var(--emerald);">
                                    <i class="bi bi-cash-coin"></i>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-3">
                                <span class="sub-pill cash-pill tabular-nums" title="Physical Cash Received">
                                    <i class="bi bi-wallet2"></i> Cash: <span id="kpiReceivablesCash">Rs. 0</span>
                                </span>
                                <span class="sub-pill bank-pill tabular-nums" title="Bank / Online Received">
                                    <i class="bi bi-bank"></i> Bank: <span id="kpiReceivablesBank">Rs. 0</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Expenses -->
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="erp-card kpi-card kpi-expenses">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="kpi-label">Total Expenses</div>
                                    <div class="kpi-value tabular-nums mt-1 text-danger" id="kpiExpensesTotal">Rs. 0</div>
                                </div>
                                <div class="kpi-icon" style="background: var(--rose-soft); color: var(--rose);">
                                    <i class="bi bi-receipt-cutoff"></i>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-3">
                                <span class="sub-pill cash-pill tabular-nums" title="Physical Cash Spent">
                                    <i class="bi bi-wallet2"></i> Cash: <span id="kpiExpensesCash">Rs. 0</span>
                                </span>
                                <span class="sub-pill bank-pill tabular-nums" title="Bank / Cheque Spent">
                                    <i class="bi bi-bank"></i> Bank: <span id="kpiExpensesBank">Rs. 0</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Net Cash Flow / Liquidity -->
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="erp-card kpi-card kpi-liquidity">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="kpi-label">Net Cash Flow Balance</div>
                                    <div class="kpi-value tabular-nums mt-1" id="kpiNetLiquidity">Rs. 0</div>
                                </div>
                                <div class="kpi-icon" style="background: var(--accent-cyan-soft); color: var(--accent-cyan);">
                                    <i class="bi bi-graph-up-arrow"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-3 pt-1">
                                <span class="sub-pill" id="kpiActiveProjectsBadge">
                                    <i class="bi bi-buildings"></i> <span id="kpiActiveProjectsCount">0</span> Active Projects
                                </span>
                                <span class="small fw-semibold text-muted tabular-nums" id="kpiTxnCount">0 txns</span>
                            </div>
                        </div>
                    </div>

                    <!-- Cash vs Bank Vault Balance -->
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="erp-card kpi-card kpi-vault">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="kpi-label">Cash vs. Bank Vaults</div>
                                <i class="bi bi-safe2-fill text-primary fs-5"></i>
                            </div>
                            <div class="d-flex flex-column gap-2 mt-2">
                                <div class="vault-split-row">
                                    <span class="fw-semibold text-secondary">
                                        <i class="bi bi-wallet2 text-warning me-1"></i>Cash
                                    </span>
                                    <span class="fw-bold tabular-nums" id="kpiNetCashBalance">Rs. 0</span>
                                </div>
                                <div class="vault-split-row">
                                    <span class="fw-semibold text-secondary">
                                        <i class="bi bi-bank text-info me-1"></i>Bank
                                    </span>
                                    <span class="fw-bold tabular-nums" id="kpiNetBankBalance">Rs. 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 1 -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-lg-7">
                        <div class="erp-card p-3 p-md-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">Cash vs. Bank Inflow &amp; Outflow Comparison</h6>
                                    <small class="text-muted">Strict vault tracking across physical cash &amp; bank channels (PKR)</small>
                                </div>
                                <span class="badge bg-light text-dark border">Vault Analytics</span>
                            </div>
                            <div class="chart-container-lg">
                                <canvas id="cashBankChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-5">
                        <div class="erp-card p-3 p-md-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">Category-Wise Receivables</h6>
                                    <small class="text-muted">Incoming funds breakdown by source</small>
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success">Inflow</span>
                            </div>
                            <div class="chart-container-lg">
                                <canvas id="receivablesCategoryChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row 2 + Project Portfolio Breakdown -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-lg-5">
                        <div class="erp-card p-3 p-md-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">Category-Wise Construction Expenses</h6>
                                    <small class="text-muted">Outgoing site &amp; material cost distribution</small>
                                </div>
                                <span class="badge bg-danger bg-opacity-10 text-danger">Outflow</span>
                            </div>
                            <div class="chart-container-md">
                                <canvas id="expensesCategoryChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-7">
                        <div class="erp-card p-3 p-md-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">Portfolio Project Financial Health</h6>
                                    <small class="text-muted">Budget utilization, inflows, outflows &amp; net site position</small>
                                </div>
                                <button class="btn btn-outline-primary btn-sm no-print" onclick="ERP.switchSection('projects')">
                                    Manage Sites <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table erp-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Project Site</th>
                                            <th>Status</th>
                                            <th class="text-end">Receivables</th>
                                            <th class="text-end">Expenses</th>
                                            <th class="text-end">Net Balance</th>
                                            <th style="min-width: 115px;">Budget Used</th>
                                        </tr>
                                    </thead>
                                    <tbody id="overviewProjectTableBody">
                                        <tr><td colspan="6" class="text-center text-muted py-4">Loading portfolio...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Feed -->
                <div class="erp-card p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold mb-0">Recent Cash &amp; Bank Transactions</h6>
                            <small class="text-muted">Latest recorded inflows and construction disbursements</small>
                        </div>
                        <div class="d-flex gap-2 no-print">
                            <button class="btn btn-outline-success btn-sm" onclick="ERP.switchSection('receivables')">Receivables Ledger</button>
                            <button class="btn btn-outline-danger btn-sm" onclick="ERP.switchSection('expenses')">Expenses Ledger</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table erp-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Project</th>
                                    <th>Client / Vendor</th>
                                    <th>Category</th>
                                    <th>Mode</th>
                                    <th class="text-end">Amount (PKR)</th>
                                </tr>
                            </thead>
                            <tbody id="recentTransactionsBody">
                                <tr><td colspan="7" class="text-center text-muted py-4">Loading transactions...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ========================================================= -->
            <!-- SECTION 2: RECEIVABLES LEDGER                             -->
            <!-- ========================================================= -->
            <section id="section-receivables" class="erp-section">
                <!-- Filtered Summary Strip -->
                <div class="ledger-summary-strip mb-3">
                    <div class="row g-3 align-items-center">
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Filtered Entries</div>
                            <div class="strip-val tabular-nums" id="recStripCount">0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Cash Receivables</div>
                            <div class="strip-val tabular-nums text-warning" id="recStripCash">Rs. 0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Bank Receivables</div>
                            <div class="strip-val tabular-nums text-info" id="recStripBank">Rs. 0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Grand Total (PKR)</div>
                            <div class="strip-val tabular-nums text-success" id="recStripGrand">Rs. 0</div>
                        </div>
                    </div>
                </div>

                <!-- Filters & Actions -->
                <div class="erp-card p-3 mb-3 no-print">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Search Client / Unit / Ref</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" id="recSearch" class="form-control" placeholder="Name, Flat A-402, Cheque...">
                            </div>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                            <select id="recCategoryFilter" class="form-select form-select-sm">
                                <option value="all">All Categories</option>
                                @foreach($receivableCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Payment Mode</label>
                            <select id="recModeFilter" class="form-select form-select-sm">
                                <option value="all">All Modes</option>
                                <option value="cash">Physical Cash</option>
                                <option value="bank">Bank / Online</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                            <input type="date" id="recStartDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                            <input type="date" id="recEndDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-1 d-grid">
                            <button class="btn btn-outline-secondary btn-sm" id="recResetFilters" title="Reset Filters">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-success btn-sm" id="exportReceivablesCsv">
                                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV / Excel
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                                <i class="bi bi-printer me-1"></i>Print Ledger
                            </button>
                        </div>
                        <button class="btn btn-cyan btn-sm px-3" id="btnAddReceivable">
                            <i class="bi bi-plus-lg me-1"></i>Add Receivable
                        </button>
                    </div>
                </div>

                <!-- Receivables Data Table -->
                <div class="erp-card overflow-hidden">
                    <div class="table-responsive">
                        <table class="table erp-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Project</th>
                                    <th>Client / Investor</th>
                                    <th>Unit / Plot</th>
                                    <th>Category</th>
                                    <th>Mode</th>
                                    <th>Bank / Cheque Ref</th>
                                    <th class="text-end">Amount (PKR)</th>
                                    <th class="text-end no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="receivablesTableBody">
                                <tr><td colspan="9" class="text-center text-muted py-5">Loading receivables ledger...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ========================================================= -->
            <!-- SECTION 3: EXPENSES LEDGER                                -->
            <!-- ========================================================= -->
            <section id="section-expenses" class="erp-section">
                <!-- Filtered Summary Strip -->
                <div class="ledger-summary-strip mb-3">
                    <div class="row g-3 align-items-center">
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Filtered Entries</div>
                            <div class="strip-val tabular-nums" id="expStripCount">0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Cash Expenses</div>
                            <div class="strip-val tabular-nums text-warning" id="expStripCash">Rs. 0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Bank Expenses</div>
                            <div class="strip-val tabular-nums text-info" id="expStripBank">Rs. 0</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="strip-label">Grand Total (PKR)</div>
                            <div class="strip-val tabular-nums text-danger" id="expStripGrand">Rs. 0</div>
                        </div>
                    </div>
                </div>

                <!-- Filters & Actions -->
                <div class="erp-card p-3 mb-3 no-print">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-semibold text-muted mb-1">Search Vendor / Voucher</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" id="expSearch" class="form-control" placeholder="Supplier, Contractor, VCH...">
                            </div>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                            <select id="expCategoryFilter" class="form-select form-select-sm">
                                <option value="all">All Categories</option>
                                @foreach($expenseCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">Payment Mode</label>
                            <select id="expModeFilter" class="form-select form-select-sm">
                                <option value="all">All Modes</option>
                                <option value="cash">Physical Cash</option>
                                <option value="bank">Bank / Online</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                            <input type="date" id="expStartDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                            <input type="date" id="expEndDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 col-md-1 d-grid">
                            <button class="btn btn-outline-secondary btn-sm" id="expResetFilters" title="Reset Filters">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-success btn-sm" id="exportExpensesCsv">
                                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV / Excel
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                                <i class="bi bi-printer me-1"></i>Print Ledger
                            </button>
                        </div>
                        <button class="btn btn-navy btn-sm px-3" id="btnAddExpense">
                            <i class="bi bi-plus-lg me-1"></i>Add Expense
                        </button>
                    </div>
                </div>

                <!-- Expenses Data Table -->
                <div class="erp-card overflow-hidden">
                    <div class="table-responsive">
                        <table class="table erp-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Project</th>
                                    <th>Vendor / Contractor</th>
                                    <th>Category</th>
                                    <th>Mode</th>
                                    <th>Voucher / Bill No.</th>
                                    <th class="text-end">Amount (PKR)</th>
                                    <th class="text-end no-print">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="expensesTableBody">
                                <tr><td colspan="8" class="text-center text-muted py-5">Loading expenses ledger...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ========================================================= -->
            <!-- SECTION 4: PROJECTS MANAGER                               -->
            <!-- ========================================================= -->
            <section id="section-projects" class="erp-section">
                <div class="erp-card p-3 mb-3 no-print">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-4">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                                <input type="text" id="projSearch" class="form-control" placeholder="Search project name or location...">
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <select id="projStatusFilter" class="form-select form-select-sm">
                                <option value="all">All Project Statuses</option>
                                @foreach($projectStatuses as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-5 text-end">
                            <button class="btn btn-cyan btn-sm px-3" id="btnAddProject">
                                <i class="bi bi-plus-lg me-1"></i>New Project
                            </button>
                        </div>
                    </div>
                </div>

                <div class="row g-3" id="projectsCardGrid">
                    <div class="col-12 text-center text-muted py-5">Loading construction projects...</div>
                </div>
            </section>
        </main>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: ADD / EDIT RECEIVABLE                              -->
<!-- ========================================================= -->
<div class="modal fade" id="receivableModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="receivableModalTitle">
                    <i class="bi bi-arrow-down-left-circle me-2 text-info"></i>Record Receivable
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="receivableForm">
                <input type="hidden" id="recId">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Project Site <span class="text-danger">*</span></label>
                            <select id="recProjectId" class="form-select" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Transaction Date <span class="text-danger">*</span></label>
                            <input type="date" id="recDate" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Client / Investor Name <span class="text-danger">*</span></label>
                            <input type="text" id="recPayerName" class="form-control" placeholder="e.g., Tariq Mahmood" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Unit / Plot Reference</label>
                            <input type="text" id="recUnitRef" class="form-control" placeholder="e.g., Flat A-402 or Plot 14-B">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Receivable Category <span class="text-danger">*</span></label>
                            <select id="recCategory" class="form-select" required>
                                @foreach($receivableCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Amount (PKR) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">Rs.</span>
                                <input type="number" step="0.01" min="1" id="recAmount" class="form-control tabular-nums" placeholder="e.g., 1250000" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Payment Mode <span class="text-danger">*</span></label>
                            <select id="recPaymentMode" class="form-select" required>
                                <option value="bank">Bank Account / Online Transfer</option>
                                <option value="cash">Physical Cash (Cash in Hand)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" id="recRefLabel">Bank / Cheque Reference</label>
                            <input type="text" id="recRefNo" class="form-control" placeholder="e.g., Meezan Bank - CHQ-884210 / Raast">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Notes / Remarks</label>
                            <textarea id="recNotes" class="form-control" rows="2" placeholder="Optional installment or clearance remarks..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-cyan px-4" id="recSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i>Save Receivable
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: ADD / EDIT EXPENSE                                 -->
<!-- ========================================================= -->
<div class="modal fade" id="expenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="expenseModalTitle">
                    <i class="bi bi-arrow-up-right-circle me-2 text-danger"></i>Record Construction Expense
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="expenseForm">
                <input type="hidden" id="expId">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Project Site <span class="text-danger">*</span></label>
                            <select id="expProjectId" class="form-select" required></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Transaction Date <span class="text-danger">*</span></label>
                            <input type="date" id="expDate" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Vendor / Contractor Name <span class="text-danger">*</span></label>
                            <input type="text" id="expVendorName" class="form-control" placeholder="e.g., Amreli Steels / Haji Labor Team" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Expense Category <span class="text-danger">*</span></label>
                            <select id="expCategory" class="form-select" required>
                                @foreach($expenseCategories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Amount (PKR) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">Rs.</span>
                                <input type="number" step="0.01" min="1" id="expAmount" class="form-control tabular-nums" placeholder="e.g., 450000" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Payment Mode <span class="text-danger">*</span></label>
                            <select id="expPaymentMode" class="form-select" required>
                                <option value="cash">Physical Cash (Site Petty Cash)</option>
                                <option value="bank">Bank Account / Cheque / Online</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Receipt / Voucher No.</label>
                            <input type="text" id="expVoucherNo" class="form-control" placeholder="e.g., VCH-AMH-540 or Bill #112">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Notes / Material Details</label>
                            <textarea id="expNotes" class="form-control" rows="2" placeholder="Quantity, site slab details, bank cheque ref..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy px-4" id="expSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i>Save Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: ADD / EDIT PROJECT                                 -->
<!-- ========================================================= -->
<div class="modal fade" id="projectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="projectModalTitle">
                    <i class="bi bi-buildings me-2 text-info"></i>New Construction Project
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="projectForm">
                <input type="hidden" id="projId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Project Name <span class="text-danger">*</span></label>
                        <input type="text" id="projName" class="form-control" placeholder="e.g., Al-Madina Heights" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Location / Site Address</label>
                        <input type="text" id="projLocation" class="form-control" placeholder="e.g., Bahria Town Phase 7, Rawalpindi">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Estimated Budget (PKR)</label>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">Rs.</span>
                                <input type="number" step="0.01" min="0" id="projBudget" class="form-control tabular-nums" placeholder="0" value="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Start Date</label>
                            <input type="date" id="projStartDate" class="form-control">
                        </div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold small">Current Status <span class="text-danger">*</span></label>
                        <select id="projStatus" class="form-select" required>
                            @foreach($projectStatuses as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-cyan px-4" id="projSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i>Save Project
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL: DELETE CONFIRMATION                                -->
<!-- ========================================================= -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Delete
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="mb-1 fw-semibold" id="deleteConfirmMessage">Are you sure you want to delete this record?</p>
                <p class="small text-muted mb-0" id="deleteConfirmWarning"></p>
            </div>
            <div class="modal-footer justify-content-center border-0 pb-3">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm px-3" id="confirmDeleteBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/erp.js') }}"></script>
</body>
</html>
