/**
 * BuildLedger Pro — Real Estate & Construction Financial ERP
 * Vanilla JS ES6+ Client (Fetch API + Chart.js 4 + Bootstrap 5.3)
 */

const ERP = (() => {
    const state = {
        activeSection: 'overview',
        projectId: 'all',
        startDate: '',
        endDate: '',
        projects: [],
        receivables: [],
        expenses: [],
        charts: {
            cashBank: null,
            receivablesCategory: null,
            expensesCategory: null,
        },
        pendingDelete: null,
    };

    const STATUS_LABELS = {
        planning: 'Planning',
        in_progress: 'In Progress',
        finishing: 'Finishing',
        completed: 'Completed',
    };

    const SECTION_TITLES = {
        overview: 'Overview Dashboard',
        receivables: 'Receivables Ledger',
        expenses: 'Expenses Ledger',
        projects: 'Projects Manager',
    };

    const PALETTE = [
        '#00A3FF',
        '#10B981',
        '#6366F1',
        '#F59E0B',
        '#EC4899',
        '#14B8A6',
        '#8B5CF6',
        '#F97316',
        '#0EA5E9',
        '#EF4444',
    ];

    // Bootstrap modal instances
    let receivableModal, expenseModal, projectModal, deleteModal;

    // ---------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------
    function formatPKR(value) {
        const num = Number(value || 0);
        const sign = num < 0 ? '-' : '';
        return `${sign}Rs. ${Math.round(Math.abs(num)).toLocaleString('en-US')}`;
    }

    function formatCompactPKR(value) {
        const num = Number(value || 0);
        const abs = Math.abs(num);
        const sign = num < 0 ? '-' : '';
        if (abs >= 1e7) return `${sign}Rs. ${(abs / 1e7).toFixed(2)} Cr`;
        if (abs >= 1e5) return `${sign}Rs. ${(abs / 1e5).toFixed(1)} Lac`;
        return `${sign}Rs. ${Math.round(abs).toLocaleString('en-US')}`;
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function todayISO() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    function modeBadge(mode) {
        if (mode === 'cash') {
            return `<span class="mode-badge mode-cash"><i class="bi bi-wallet2"></i> Cash</span>`;
        }
        return `<span class="mode-badge mode-bank"><i class="bi bi-bank"></i> Bank</span>`;
    }

    function statusBadge(status) {
        const label = STATUS_LABELS[status] || status;
        return `<span class="status-badge status-${escapeHtml(status)}">${escapeHtml(label)}</span>`;
    }

    function debounce(fn, delay = 260) {
        let timer;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => fn(...args), delay);
        };
    }

    function showToast(message, variant = 'success') {
        const container = document.getElementById('toastContainer');
        const bgMap = {
            success: 'text-bg-success',
            danger: 'text-bg-danger',
            info: 'text-bg-primary',
            warning: 'text-bg-warning',
        };
        const iconMap = {
            success: 'bi-check-circle-fill',
            danger: 'bi-exclamation-octagon-fill',
            info: 'bi-info-circle-fill',
            warning: 'bi-exclamation-triangle-fill',
        };

        const el = document.createElement('div');
        el.className = `toast align-items-center ${bgMap[variant] || 'text-bg-dark'} border-0 shadow`;
        el.role = 'alert';
        el.innerHTML = `
            <div class="d-flex">
                <div class="toast-body fw-medium">
                    <i class="bi ${iconMap[variant] || 'bi-info-circle'} me-2"></i>${escapeHtml(message)}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        container.appendChild(el);
        const toast = new bootstrap.Toast(el, { delay: 3200 });
        toast.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    }

    async function apiRequest(url, options = {}) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const headers = {
            Accept: 'application/json',
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
            ...(options.headers || {}),
        };

        const response = await fetch(url, { ...options, headers });
        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            let msg = payload.message || `Request failed (${response.status})`;
            if (payload.errors) {
                const firstKey = Object.keys(payload.errors)[0];
                if (firstKey && payload.errors[firstKey]?.[0]) {
                    msg = payload.errors[firstKey][0];
                }
            }
            throw new Error(msg);
        }
        return payload;
    }

    function updateScopeText() {
        const selected = state.projects.find((p) => String(p.id) === String(state.projectId));
        const siteLabel = selected
            ? `${selected.name}${selected.location ? ' · ' + selected.location : ''}`
            : 'Consolidated Portfolio · All Construction Sites';

        let datePart = '';
        if (state.startDate && state.endDate) {
            datePart = ` (${state.startDate} to ${state.endDate})`;
        } else if (state.startDate) {
            datePart = ` (From ${state.startDate})`;
        } else if (state.endDate) {
            datePart = ` (Up to ${state.endDate})`;
        }

        document.getElementById('topbarScopeLabel').textContent = siteLabel + datePart;
        document.getElementById('printScopeText').textContent = siteLabel + datePart;
        document.getElementById('printTimestamp').textContent = `Generated: ${new Date().toLocaleString()}`;
    }

    // ---------------------------------------------------------
    // Navigation
    // ---------------------------------------------------------
    function switchSection(section) {
        state.activeSection = section;
        document.querySelectorAll('.erp-section').forEach((sec) => {
            sec.classList.toggle('active', sec.id === `section-${section}`);
        });
        document.querySelectorAll('.erp-nav-link[data-section]').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.section === section);
        });
        document.getElementById('topbarTitle').textContent = SECTION_TITLES[section] || 'BuildLedger Pro';

        // Close mobile sidebar if open
        document.getElementById('erpSidebar').classList.remove('open');
        document.getElementById('sidebarBackdrop').classList.remove('show');

        if (section === 'overview') loadDashboardSummary();
        if (section === 'receivables') loadReceivables();
        if (section === 'expenses') loadExpenses();
        if (section === 'projects') loadProjects();
    }

    function focusProject(projectId) {
        state.projectId = String(projectId);
        document.getElementById('globalProjectFilter').value = state.projectId;
        updateScopeText();
        switchSection('overview');
        showToast('Filtered dashboard to selected project.', 'info');
    }

    // ---------------------------------------------------------
    // Data Loaders
    // ---------------------------------------------------------
    async function loadProjectsDropdown() {
        const res = await apiRequest('/api/projects');
        state.projects = res.data || [];

        const globalSelect = document.getElementById('globalProjectFilter');
        const currentVal = state.projectId;

        globalSelect.innerHTML = `<option value="all">All Projects (Consolidated Portfolio)</option>` +
            state.projects
                .map((p) => `<option value="${p.id}">${escapeHtml(p.name)}</option>`)
                .join('');

        // Keep selection if still exists
        if (currentVal !== 'all' && !state.projects.some((p) => String(p.id) === String(currentVal))) {
            state.projectId = 'all';
        }
        globalSelect.value = state.projectId;

        // Populate modal selects
        const optionsHtml = state.projects.length
            ? state.projects.map((p) => `<option value="${p.id}">${escapeHtml(p.name)}</option>`).join('')
            : `<option value="">No projects available — create one first</option>`;

        document.getElementById('recProjectId').innerHTML = optionsHtml;
        document.getElementById('expProjectId').innerHTML = optionsHtml;

        updateScopeText();
    }

    async function loadDashboardSummary() {
        const params = new URLSearchParams();
        if (state.projectId !== 'all') params.set('project_id', state.projectId);
        if (state.startDate) params.set('start_date', state.startDate);
        if (state.endDate) params.set('end_date', state.endDate);

        try {
            const data = await apiRequest(`/api/dashboard-summary?${params.toString()}`);
            renderKPIs(data);
            renderCharts(data);
            renderOverviewProjects(data.projects?.breakdown || []);
            renderRecentTransactions(data.recent_transactions || []);
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    async function loadReceivables() {
        const params = new URLSearchParams();
        if (state.projectId !== 'all') params.set('project_id', state.projectId);

        const search = document.getElementById('recSearch').value.trim();
        const category = document.getElementById('recCategoryFilter').value;
        const mode = document.getElementById('recModeFilter').value;
        const startDate = document.getElementById('recStartDate').value || state.startDate;
        const endDate = document.getElementById('recEndDate').value || state.endDate;

        if (search) params.set('search', search);
        if (category && category !== 'all') params.set('category', category);
        if (mode && mode !== 'all') params.set('payment_mode', mode);
        if (startDate) params.set('start_date', startDate);
        if (endDate) params.set('end_date', endDate);

        try {
            const res = await apiRequest(`/api/receivables?${params.toString()}`);
            state.receivables = res.data || [];
            renderReceivablesTable(state.receivables, res.summary || {});
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    async function loadExpenses() {
        const params = new URLSearchParams();
        if (state.projectId !== 'all') params.set('project_id', state.projectId);

        const search = document.getElementById('expSearch').value.trim();
        const category = document.getElementById('expCategoryFilter').value;
        const mode = document.getElementById('expModeFilter').value;
        const startDate = document.getElementById('expStartDate').value || state.startDate;
        const endDate = document.getElementById('expEndDate').value || state.endDate;

        if (search) params.set('search', search);
        if (category && category !== 'all') params.set('category', category);
        if (mode && mode !== 'all') params.set('payment_mode', mode);
        if (startDate) params.set('start_date', startDate);
        if (endDate) params.set('end_date', endDate);

        try {
            const res = await apiRequest(`/api/expenses?${params.toString()}`);
            state.expenses = res.data || [];
            renderExpensesTable(state.expenses, res.summary || {});
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    async function loadProjects() {
        const params = new URLSearchParams();
        const search = document.getElementById('projSearch').value.trim();
        const status = document.getElementById('projStatusFilter').value;
        if (search) params.set('search', search);
        if (status && status !== 'all') params.set('status', status);

        try {
            const res = await apiRequest(`/api/projects?${params.toString()}`);
            renderProjectsGrid(res.data || []);
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    async function refreshAll() {
        await loadProjectsDropdown();
        await loadDashboardSummary();
        if (state.activeSection === 'receivables') await loadReceivables();
        if (state.activeSection === 'expenses') await loadExpenses();
        if (state.activeSection === 'projects') await loadProjects();
    }

    // ---------------------------------------------------------
    // Renderers
    // ---------------------------------------------------------
    function renderKPIs(data) {
        const rec = data.receivables || {};
        const exp = data.expenses || {};
        const bal = data.balances || {};
        const proj = data.projects || {};

        document.getElementById('kpiReceivablesTotal').textContent = formatPKR(rec.grand_total);
        document.getElementById('kpiReceivablesCash').textContent = formatPKR(rec.cash_total);
        document.getElementById('kpiReceivablesBank').textContent = formatPKR(rec.bank_total);

        document.getElementById('kpiExpensesTotal').textContent = formatPKR(exp.grand_total);
        document.getElementById('kpiExpensesCash').textContent = formatPKR(exp.cash_total);
        document.getElementById('kpiExpensesBank').textContent = formatPKR(exp.bank_total);

        const netEl = document.getElementById('kpiNetLiquidity');
        netEl.textContent = formatPKR(bal.net_liquidity);
        netEl.classList.toggle('text-success', bal.net_liquidity >= 0);
        netEl.classList.toggle('text-danger', bal.net_liquidity < 0);

        document.getElementById('kpiActiveProjectsCount').textContent = proj.active_count ?? 0;
        document.getElementById('kpiTxnCount').textContent = `${(rec.count || 0) + (exp.count || 0)} txns`;

        const cashBalEl = document.getElementById('kpiNetCashBalance');
        cashBalEl.textContent = formatPKR(bal.net_cash_balance);
        cashBalEl.className = `fw-bold tabular-nums small ${bal.net_cash_balance >= 0 ? 'text-success' : 'text-danger'}`;

        const bankBalEl = document.getElementById('kpiNetBankBalance');
        bankBalEl.textContent = formatPKR(bal.net_bank_balance);
        bankBalEl.className = `fw-bold tabular-nums small ${bal.net_bank_balance >= 0 ? 'text-success' : 'text-danger'}`;

        // Sidebar mini vault
        document.getElementById('sidebarNetCash').textContent = formatPKR(bal.net_cash_balance);
        document.getElementById('sidebarNetBank').textContent = formatPKR(bal.net_bank_balance);
    }

    function renderCharts(data) {
        const rec = data.receivables || {};
        const exp = data.expenses || {};
        const bal = data.balances || {};

        // 1. Cash vs Bank Comparison Bar Chart
        const cbCtx = document.getElementById('cashBankChart').getContext('2d');
        if (state.charts.cashBank) state.charts.cashBank.destroy();

        state.charts.cashBank = new Chart(cbCtx, {
            type: 'bar',
            data: {
                labels: ['Physical Cash Vault', 'Bank Account / Online'],
                datasets: [
                    {
                        label: 'Receivables (Inflow)',
                        data: [rec.cash_total || 0, rec.bank_total || 0],
                        backgroundColor: '#10B981',
                        borderRadius: 7,
                        maxBarThickness: 54,
                    },
                    {
                        label: 'Expenses (Outflow)',
                        data: [exp.cash_total || 0, exp.bank_total || 0],
                        backgroundColor: '#F43F5E',
                        borderRadius: 7,
                        maxBarThickness: 54,
                    },
                    {
                        label: 'Net Balance',
                        data: [bal.net_cash_balance || 0, bal.net_bank_balance || 0],
                        backgroundColor: '#00A3FF',
                        borderRadius: 7,
                        maxBarThickness: 54,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { usePointStyle: true, boxWidth: 8, font: { weight: '600' } },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ` ${ctx.dataset.label}: ${formatPKR(ctx.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    y: {
                        grid: { color: '#F1F5F9' },
                        ticks: {
                            callback: (val) => formatCompactPKR(val),
                            font: { size: 11 },
                        },
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { weight: '600' } },
                    },
                },
            },
        });

        // 2. Category-Wise Receivables Doughnut Chart
        const recCats = data.receivables_by_category || [];
        const rcCtx = document.getElementById('receivablesCategoryChart').getContext('2d');
        if (state.charts.receivablesCategory) state.charts.receivablesCategory.destroy();

        state.charts.receivablesCategory = new Chart(rcCtx, {
            type: 'doughnut',
            data: {
                labels: recCats.length ? recCats.map((c) => c.category) : ['No Receivables Data'],
                datasets: [
                    {
                        data: recCats.length ? recCats.map((c) => c.total) : [1],
                        backgroundColor: recCats.length ? PALETTE : ['#E2E8F0'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, boxWidth: 8, padding: 12, font: { size: 11 } },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => recCats.length
                                ? ` ${ctx.label}: ${formatPKR(ctx.parsed)}`
                                : ' No data recorded',
                        },
                    },
                },
            },
        });

        // 3. Category-Wise Expenses Horizontal Bar Chart
        const expCats = data.expenses_by_category || [];
        const ecCtx = document.getElementById('expensesCategoryChart').getContext('2d');
        if (state.charts.expensesCategory) state.charts.expensesCategory.destroy();

        state.charts.expensesCategory = new Chart(ecCtx, {
            type: 'bar',
            data: {
                labels: expCats.length ? expCats.map((c) => c.category) : ['No Expense Data'],
                datasets: [
                    {
                        label: 'Expense Total (PKR)',
                        data: expCats.length ? expCats.map((c) => c.total) : [0],
                        backgroundColor: expCats.length
                            ? expCats.map((_, idx) => PALETTE[(idx + 2) % PALETTE.length])
                            : ['#E2E8F0'],
                        borderRadius: 6,
                        barThickness: 20,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ` ${formatPKR(ctx.parsed.x)}`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { color: '#F1F5F9' },
                        ticks: {
                            callback: (val) => formatCompactPKR(val),
                            font: { size: 11 },
                        },
                    },
                    y: {
                        grid: { display: false },
                        ticks: { font: { size: 11, weight: '600' } },
                    },
                },
            },
        });
    }

    function renderOverviewProjects(list) {
        const tbody = document.getElementById('overviewProjectTableBody');
        if (!list.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">No projects found.</td></tr>`;
            return;
        }

        tbody.innerHTML = list
            .map((p) => {
                const pct = Math.min(100, Number(p.budget_utilization || 0));
                const barClass = pct > 90 ? 'bg-danger' : pct > 65 ? 'bg-warning' : 'bg-info';
                const netClass = p.net_balance >= 0 ? 'text-success' : 'text-danger';

                return `
                    <tr>
                        <td>
                            <div class="fw-bold text-dark">${escapeHtml(p.name)}</div>
                            <div class="small text-muted">${escapeHtml(p.location || '—')}</div>
                        </td>
                        <td>${statusBadge(p.status)}</td>
                        <td class="text-end tabular-nums fw-semibold text-success">${formatPKR(p.receivables_total)}</td>
                        <td class="text-end tabular-nums fw-semibold text-danger">${formatPKR(p.expenses_total)}</td>
                        <td class="text-end tabular-nums fw-bold ${netClass}">${formatPKR(p.net_balance)}</td>
                        <td>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">${p.budget_utilization}%</span>
                                <span class="text-muted tabular-nums">${formatCompactPKR(p.estimated_budget)}</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar ${barClass}" style="width: ${pct}%"></div>
                            </div>
                        </td>
                    </tr>
                `;
            })
            .join('');
    }

    function renderRecentTransactions(items) {
        const tbody = document.getElementById('recentTransactionsBody');
        if (!items.length) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-4">No transactions recorded in this scope.</td></tr>`;
            return;
        }

        tbody.innerHTML = items
            .map((t) => {
                const isRec = t.type === 'receivable';
                const typeBadge = isRec
                    ? `<span class="badge bg-success bg-opacity-10 text-success"><i class="bi bi-arrow-down-left me-1"></i>Receivable</span>`
                    : `<span class="badge bg-danger bg-opacity-10 text-danger"><i class="bi bi-arrow-up-right me-1"></i>Expense</span>`;
                const amtClass = isRec ? 'text-success' : 'text-danger';
                const prefix = isRec ? '+' : '-';

                return `
                    <tr>
                        <td class="tabular-nums text-muted small">${escapeHtml(t.transaction_date)}</td>
                        <td>${typeBadge}</td>
                        <td class="fw-semibold">${escapeHtml(t.project_name)}</td>
                        <td>
                            <div class="fw-semibold">${escapeHtml(t.party_name)}</div>
                            ${t.sub_label ? `<div class="small text-muted">${escapeHtml(t.sub_label)}</div>` : ''}
                        </td>
                        <td><span class="category-chip">${escapeHtml(t.category)}</span></td>
                        <td>${modeBadge(t.payment_mode)}</td>
                        <td class="text-end tabular-nums fw-bold ${amtClass}">${prefix}${formatPKR(t.amount)}</td>
                    </tr>
                `;
            })
            .join('');
    }

    function renderReceivablesTable(items, summary) {
        document.getElementById('recStripCount').textContent = summary.count ?? items.length;
        document.getElementById('recStripCash').textContent = formatPKR(summary.cash_total);
        document.getElementById('recStripBank').textContent = formatPKR(summary.bank_total);
        document.getElementById('recStripGrand').textContent = formatPKR(summary.grand_total);

        const tbody = document.getElementById('receivablesTableBody');
        if (!items.length) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-5">No receivables match your current filters.</td></tr>`;
            return;
        }

        tbody.innerHTML = items
            .map((r) => `
                <tr>
                    <td class="tabular-nums text-muted small">${escapeHtml(r.transaction_date)}</td>
                    <td class="fw-semibold">${escapeHtml(r.project?.name || '—')}</td>
                    <td>
                        <div class="fw-semibold text-dark">${escapeHtml(r.payer_name)}</div>
                        ${r.notes ? `<div class="small text-muted text-truncate" style="max-width: 220px;" title="${escapeHtml(r.notes)}">${escapeHtml(r.notes)}</div>` : ''}
                    </td>
                    <td><span class="badge bg-light text-dark border">${escapeHtml(r.unit_reference || '—')}</span></td>
                    <td><span class="category-chip">${escapeHtml(r.category)}</span></td>
                    <td>${modeBadge(r.payment_mode)}</td>
                    <td class="small text-muted">${escapeHtml(r.reference_no || '—')}</td>
                    <td class="text-end tabular-nums fw-bold text-success">${formatPKR(r.amount)}</td>
                    <td class="text-end no-print text-nowrap">
                        <button class="btn btn-outline-primary btn-sm me-1" onclick="ERP.openEditReceivable(${r.id})" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-outline-danger btn-sm" onclick="ERP.promptDelete('receivable', ${r.id})" title="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `)
            .join('');
    }

    function renderExpensesTable(items, summary) {
        document.getElementById('expStripCount').textContent = summary.count ?? items.length;
        document.getElementById('expStripCash').textContent = formatPKR(summary.cash_total);
        document.getElementById('expStripBank').textContent = formatPKR(summary.bank_total);
        document.getElementById('expStripGrand').textContent = formatPKR(summary.grand_total);

        const tbody = document.getElementById('expensesTableBody');
        if (!items.length) {
            tbody.innerHTML = `<tr><td colspan="8" class="text-center text-muted py-5">No expenses match your current filters.</td></tr>`;
            return;
        }

        tbody.innerHTML = items
            .map((e) => `
                <tr>
                    <td class="tabular-nums text-muted small">${escapeHtml(e.transaction_date)}</td>
                    <td class="fw-semibold">${escapeHtml(e.project?.name || '—')}</td>
                    <td>
                        <div class="fw-semibold text-dark">${escapeHtml(e.vendor_name)}</div>
                        ${e.notes ? `<div class="small text-muted text-truncate" style="max-width: 240px;" title="${escapeHtml(e.notes)}">${escapeHtml(e.notes)}</div>` : ''}
                    </td>
                    <td><span class="category-chip">${escapeHtml(e.category)}</span></td>
                    <td>${modeBadge(e.payment_mode)}</td>
                    <td class="small text-muted">${escapeHtml(e.voucher_no || '—')}</td>
                    <td class="text-end tabular-nums fw-bold text-danger">${formatPKR(e.amount)}</td>
                    <td class="text-end no-print text-nowrap">
                        <button class="btn btn-outline-primary btn-sm me-1" onclick="ERP.openEditExpense(${e.id})" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-outline-danger btn-sm" onclick="ERP.promptDelete('expense', ${e.id})" title="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `)
            .join('');
    }

    function renderProjectsGrid(projects) {
        const grid = document.getElementById('projectsCardGrid');
        if (!projects.length) {
            grid.innerHTML = `
                <div class="col-12">
                    <div class="erp-card p-5 text-center">
                        <i class="bi bi-buildings display-5 text-muted"></i>
                        <h6 class="mt-3 fw-bold">No Construction Projects Found</h6>
                        <p class="text-muted small mb-3">Create your first real estate site to start tracking cash, bank, receivables, and expenses.</p>
                        <button class="btn btn-cyan btn-sm" onclick="ERP.openCreateProject()">
                            <i class="bi bi-plus-lg me-1"></i>New Project
                        </button>
                    </div>
                </div>
            `;
            return;
        }

        grid.innerHTML = projects
            .map((p) => {
                const pct = Math.min(100, Number(p.budget_utilization || 0));
                const barClass = pct > 90 ? 'bg-danger' : pct > 65 ? 'bg-warning' : 'bg-info';
                const netClass = p.net_balance >= 0 ? 'text-success' : 'text-danger';

                return `
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="erp-card p-4 h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <h6 class="fw-bold mb-1 text-dark">${escapeHtml(p.name)}</h6>
                                    <div class="small text-muted">
                                        <i class="bi bi-geo-alt me-1"></i>${escapeHtml(p.location || 'Location not specified')}
                                    </div>
                                </div>
                                ${statusBadge(p.status)}
                            </div>

                            <div class="small text-muted mb-3">
                                <i class="bi bi-calendar-event me-1"></i>Start: <span class="fw-semibold text-dark">${escapeHtml(p.start_date || 'TBD')}</span>
                                · Budget: <span class="fw-semibold text-dark tabular-nums">${formatPKR(p.estimated_budget)}</span>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <div class="p-2 rounded-3 bg-light border">
                                        <div class="small text-muted" style="font-size: 0.7rem;">RECEIVABLES (${p.receivables_count})</div>
                                        <div class="fw-bold tabular-nums text-success small">${formatPKR(p.receivables_sum)}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-3 bg-light border">
                                        <div class="small text-muted" style="font-size: 0.7rem;">EXPENSES (${p.expenses_count})</div>
                                        <div class="fw-bold tabular-nums text-danger small">${formatPKR(p.expenses_sum)}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted">Budget Utilization</span>
                                    <span class="fw-bold tabular-nums">${p.budget_utilization}%</span>
                                </div>
                                <div class="progress" style="height: 7px;">
                                    <div class="progress-bar ${barClass}" style="width: ${pct}%"></div>
                                </div>
                            </div>

                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small text-muted" style="font-size: 0.7rem;">NET BALANCE</div>
                                    <div class="fw-bold tabular-nums ${netClass}">${formatPKR(p.net_balance)}</div>
                                </div>
                                <div class="d-flex gap-1 no-print">
                                    <button class="btn btn-outline-info btn-sm" onclick="ERP.focusProject(${p.id})" title="Filter Dashboard by this Project">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm" onclick="ERP.openEditProject(${p.id})" title="Edit Project">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-outline-danger btn-sm" onclick="ERP.promptDelete('project', ${p.id})" title="Delete Project">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            })
            .join('');
    }

    // ---------------------------------------------------------
    // Modals: Open & Submit Handlers
    // ---------------------------------------------------------
    function openCreateReceivable() {
        document.getElementById('receivableForm').reset();
        document.getElementById('recId').value = '';
        document.getElementById('recDate').value = todayISO();
        if (state.projectId !== 'all') {
            document.getElementById('recProjectId').value = state.projectId;
        }
        document.getElementById('receivableModalTitle').innerHTML =
            `<i class="bi bi-arrow-down-left-circle me-2 text-info"></i>Record Receivable`;
        receivableModal.show();
    }

    async function openEditReceivable(id) {
        try {
            const res = await apiRequest(`/api/receivables/${id}`);
            const r = res.data;
            document.getElementById('recId').value = r.id;
            document.getElementById('recProjectId').value = r.project_id;
            document.getElementById('recDate').value = r.transaction_date;
            document.getElementById('recPayerName').value = r.payer_name;
            document.getElementById('recUnitRef').value = r.unit_reference || '';
            document.getElementById('recCategory').value = r.category;
            document.getElementById('recAmount').value = r.amount;
            document.getElementById('recPaymentMode').value = r.payment_mode;
            document.getElementById('recRefNo').value = r.reference_no || '';
            document.getElementById('recNotes').value = r.notes || '';
            document.getElementById('receivableModalTitle').innerHTML =
                `<i class="bi bi-pencil-square me-2 text-info"></i>Edit Receivable #${r.id}`;
            receivableModal.show();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    function openCreateExpense() {
        document.getElementById('expenseForm').reset();
        document.getElementById('expId').value = '';
        document.getElementById('expDate').value = todayISO();
        if (state.projectId !== 'all') {
            document.getElementById('expProjectId').value = state.projectId;
        }
        document.getElementById('expenseModalTitle').innerHTML =
            `<i class="bi bi-arrow-up-right-circle me-2 text-danger"></i>Record Construction Expense`;
        expenseModal.show();
    }

    async function openEditExpense(id) {
        try {
            const res = await apiRequest(`/api/expenses/${id}`);
            const e = res.data;
            document.getElementById('expId').value = e.id;
            document.getElementById('expProjectId').value = e.project_id;
            document.getElementById('expDate').value = e.transaction_date;
            document.getElementById('expVendorName').value = e.vendor_name;
            document.getElementById('expCategory').value = e.category;
            document.getElementById('expAmount').value = e.amount;
            document.getElementById('expPaymentMode').value = e.payment_mode;
            document.getElementById('expVoucherNo').value = e.voucher_no || '';
            document.getElementById('expNotes').value = e.notes || '';
            document.getElementById('expenseModalTitle').innerHTML =
                `<i class="bi bi-pencil-square me-2 text-danger"></i>Edit Expense #${e.id}`;
            expenseModal.show();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    function openCreateProject() {
        document.getElementById('projectForm').reset();
        document.getElementById('projId').value = '';
        document.getElementById('projBudget').value = '0';
        document.getElementById('projStatus').value = 'planning';
        document.getElementById('projectModalTitle').innerHTML =
            `<i class="bi bi-buildings me-2 text-info"></i>New Construction Project`;
        projectModal.show();
    }

    async function openEditProject(id) {
        try {
            const res = await apiRequest(`/api/projects/${id}`);
            const p = res.data;
            document.getElementById('projId').value = p.id;
            document.getElementById('projName').value = p.name;
            document.getElementById('projLocation').value = p.location || '';
            document.getElementById('projBudget').value = p.estimated_budget ?? 0;
            document.getElementById('projStartDate').value = p.start_date || '';
            document.getElementById('projStatus').value = p.status;
            document.getElementById('projectModalTitle').innerHTML =
                `<i class="bi bi-pencil-square me-2 text-info"></i>Edit Project`;
            projectModal.show();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    function promptDelete(type, id) {
        let label = `#${id}`;
        if (type === 'project') {
            label = state.projects.find((p) => p.id === id)?.name || `Project #${id}`;
        } else if (type === 'receivable') {
            const item = state.receivables.find((r) => r.id === id);
            label = item ? `${item.payer_name} (${formatPKR(item.amount)})` : `Receivable #${id}`;
        } else if (type === 'expense') {
            const item = state.expenses.find((e) => e.id === id);
            label = item ? `${item.vendor_name} (${formatPKR(item.amount)})` : `Expense #${id}`;
        }
        state.pendingDelete = { type, id };
        document.getElementById('deleteConfirmMessage').textContent = `Delete "${label}"?`;
        document.getElementById('deleteConfirmWarning').textContent =
            type === 'project'
                ? 'Warning: Deleting this project will permanently cascade-delete all linked receivables and expenses.'
                : 'This ledger entry will be permanently removed and balances will recalculate immediately.';
        deleteModal.show();
    }

    async function executeDelete() {
        if (!state.pendingDelete) return;
        const { type, id } = state.pendingDelete;
        const endpointMap = {
            project: `/api/projects/${id}`,
            receivable: `/api/receivables/${id}`,
            expense: `/api/expenses/${id}`,
        };

        try {
            const res = await apiRequest(endpointMap[type], { method: 'DELETE' });
            deleteModal.hide();
            state.pendingDelete = null;
            showToast(res.message || 'Deleted successfully.', 'success');
            await refreshAll();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    }

    function triggerCsvExport(type) {
        const params = new URLSearchParams({ type });
        if (state.projectId !== 'all') params.set('project_id', state.projectId);

        if (type === 'receivables') {
            const s = document.getElementById('recSearch').value.trim();
            const c = document.getElementById('recCategoryFilter').value;
            const m = document.getElementById('recModeFilter').value;
            const sd = document.getElementById('recStartDate').value || state.startDate;
            const ed = document.getElementById('recEndDate').value || state.endDate;
            if (s) params.set('search', s);
            if (c !== 'all') params.set('category', c);
            if (m !== 'all') params.set('payment_mode', m);
            if (sd) params.set('start_date', sd);
            if (ed) params.set('end_date', ed);
        } else {
            const s = document.getElementById('expSearch').value.trim();
            const c = document.getElementById('expCategoryFilter').value;
            const m = document.getElementById('expModeFilter').value;
            const sd = document.getElementById('expStartDate').value || state.startDate;
            const ed = document.getElementById('expEndDate').value || state.endDate;
            if (s) params.set('search', s);
            if (c !== 'all') params.set('category', c);
            if (m !== 'all') params.set('payment_mode', m);
            if (sd) params.set('start_date', sd);
            if (ed) params.set('end_date', ed);
        }

        window.location.href = `/export/csv?${params.toString()}`;
        showToast(`Downloading ${type} CSV report...`, 'info');
    }

    // ---------------------------------------------------------
    // Event Binding & Init
    // ---------------------------------------------------------
    function bindEvents() {
        // Sidebar nav
        document.querySelectorAll('.erp-nav-link[data-section]').forEach((btn) => {
            btn.addEventListener('click', () => switchSection(btn.dataset.section));
        });

        // Mobile sidebar
        const sidebar = document.getElementById('erpSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        document.getElementById('mobileMenuBtn').addEventListener('click', () => {
            sidebar.classList.toggle('open');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', () => {
            sidebar.classList.remove('open');
            backdrop.classList.remove('show');
        });

        // Quick action triggers
        ['sidebarAddReceivable', 'topbarAddReceivable', 'btnAddReceivable'].forEach((id) => {
            document.getElementById(id).addEventListener('click', openCreateReceivable);
        });
        ['sidebarAddExpense', 'topbarAddExpense', 'btnAddExpense'].forEach((id) => {
            document.getElementById(id).addEventListener('click', openCreateExpense);
        });
        ['sidebarAddProject', 'btnAddProject'].forEach((id) => {
            document.getElementById(id).addEventListener('click', openCreateProject);
        });

        // Global Project & Date filters
        document.getElementById('globalProjectFilter').addEventListener('change', (e) => {
            state.projectId = e.target.value;
            updateScopeText();
            loadDashboardSummary();
            if (state.activeSection === 'receivables') loadReceivables();
            if (state.activeSection === 'expenses') loadExpenses();
        });

        const onGlobalDateChange = () => {
            state.startDate = document.getElementById('globalStartDate').value;
            state.endDate = document.getElementById('globalEndDate').value;
            updateScopeText();
            loadDashboardSummary();
            if (state.activeSection === 'receivables') loadReceivables();
            if (state.activeSection === 'expenses') loadExpenses();
        };
        document.getElementById('globalStartDate').addEventListener('change', onGlobalDateChange);
        document.getElementById('globalEndDate').addEventListener('change', onGlobalDateChange);
        document.getElementById('clearGlobalDates').addEventListener('click', () => {
            document.getElementById('globalStartDate').value = '';
            document.getElementById('globalEndDate').value = '';
            onGlobalDateChange();
        });

        // Receivables filters
        document.getElementById('recSearch').addEventListener('input', debounce(loadReceivables));
        ['recCategoryFilter', 'recModeFilter', 'recStartDate', 'recEndDate'].forEach((id) => {
            document.getElementById(id).addEventListener('change', loadReceivables);
        });
        document.getElementById('recResetFilters').addEventListener('click', () => {
            document.getElementById('recSearch').value = '';
            document.getElementById('recCategoryFilter').value = 'all';
            document.getElementById('recModeFilter').value = 'all';
            document.getElementById('recStartDate').value = '';
            document.getElementById('recEndDate').value = '';
            loadReceivables();
        });

        // Expenses filters
        document.getElementById('expSearch').addEventListener('input', debounce(loadExpenses));
        ['expCategoryFilter', 'expModeFilter', 'expStartDate', 'expEndDate'].forEach((id) => {
            document.getElementById(id).addEventListener('change', loadExpenses);
        });
        document.getElementById('expResetFilters').addEventListener('click', () => {
            document.getElementById('expSearch').value = '';
            document.getElementById('expCategoryFilter').value = 'all';
            document.getElementById('expModeFilter').value = 'all';
            document.getElementById('expStartDate').value = '';
            document.getElementById('expEndDate').value = '';
            loadExpenses();
        });

        // Projects filters
        document.getElementById('projSearch').addEventListener('input', debounce(loadProjects));
        document.getElementById('projStatusFilter').addEventListener('change', loadProjects);

        // Exports
        document.getElementById('exportReceivablesCsv').addEventListener('click', () => triggerCsvExport('receivables'));
        document.getElementById('exportExpensesCsv').addEventListener('click', () => triggerCsvExport('expenses'));

        // Dynamic payment mode hint for Receivable Ref
        document.getElementById('recPaymentMode').addEventListener('change', (e) => {
            const label = document.getElementById('recRefLabel');
            const input = document.getElementById('recRefNo');
            if (e.target.value === 'cash') {
                label.textContent = 'Cash Receipt No.';
                input.placeholder = 'e.g., RCPT-AMH-120';
            } else {
                label.textContent = 'Bank / Cheque Reference';
                input.placeholder = 'e.g., Meezan Bank - CHQ-884210 / Raast';
            }
        });

        // Form Submissions
        document.getElementById('receivableForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('recId').value;
            const body = {
                project_id: Number(document.getElementById('recProjectId').value),
                transaction_date: document.getElementById('recDate').value,
                payer_name: document.getElementById('recPayerName').value.trim(),
                unit_reference: document.getElementById('recUnitRef').value.trim() || null,
                category: document.getElementById('recCategory').value,
                amount: Number(document.getElementById('recAmount').value),
                payment_mode: document.getElementById('recPaymentMode').value,
                reference_no: document.getElementById('recRefNo').value.trim() || null,
                notes: document.getElementById('recNotes').value.trim() || null,
            };

            try {
                const url = id ? `/api/receivables/${id}` : '/api/receivables';
                const method = id ? 'PUT' : 'POST';
                const res = await apiRequest(url, { method, body: JSON.stringify(body) });
                receivableModal.hide();
                showToast(res.message || 'Receivable saved.', 'success');
                await refreshAll();
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });

        document.getElementById('expenseForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('expId').value;
            const body = {
                project_id: Number(document.getElementById('expProjectId').value),
                transaction_date: document.getElementById('expDate').value,
                vendor_name: document.getElementById('expVendorName').value.trim(),
                category: document.getElementById('expCategory').value,
                amount: Number(document.getElementById('expAmount').value),
                payment_mode: document.getElementById('expPaymentMode').value,
                voucher_no: document.getElementById('expVoucherNo').value.trim() || null,
                notes: document.getElementById('expNotes').value.trim() || null,
            };

            try {
                const url = id ? `/api/expenses/${id}` : '/api/expenses';
                const method = id ? 'PUT' : 'POST';
                const res = await apiRequest(url, { method, body: JSON.stringify(body) });
                expenseModal.hide();
                showToast(res.message || 'Expense saved.', 'success');
                await refreshAll();
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });

        document.getElementById('projectForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('projId').value;
            const body = {
                name: document.getElementById('projName').value.trim(),
                location: document.getElementById('projLocation').value.trim() || null,
                estimated_budget: Number(document.getElementById('projBudget').value || 0),
                start_date: document.getElementById('projStartDate').value || null,
                status: document.getElementById('projStatus').value,
            };

            try {
                const url = id ? `/api/projects/${id}` : '/api/projects';
                const method = id ? 'PUT' : 'POST';
                const res = await apiRequest(url, { method, body: JSON.stringify(body) });
                projectModal.hide();
                showToast(res.message || 'Project saved.', 'success');
                await refreshAll();
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });

        document.getElementById('confirmDeleteBtn').addEventListener('click', executeDelete);
    }

    async function init() {
        receivableModal = new bootstrap.Modal(document.getElementById('receivableModal'));
        expenseModal = new bootstrap.Modal(document.getElementById('expenseModal'));
        projectModal = new bootstrap.Modal(document.getElementById('projectModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));

        bindEvents();
        await loadProjectsDropdown();
        await loadDashboardSummary();
    }

    document.addEventListener('DOMContentLoaded', init);

    return {
        switchSection,
        focusProject,
        openCreateProject,
        openEditProject,
        openEditReceivable,
        openEditExpense,
        promptDelete,
    };
})();
