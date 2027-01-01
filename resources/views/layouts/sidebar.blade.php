@php
    $user = auth()->user();
    $can = fn (string $permission) => $user->hasPermission($permission);
    $link = fn (string $label, string $route, string $icon, bool $allowed, bool $active, array $params = []) => $allowed
        ? compact('label', 'route', 'icon', 'active', 'params') : null;
    $reports = $can('reports.view');
    $scrapType = request()->routeIs('scrap.create') ? old('transaction_type', request('type', 'purchase')) : null;
    $onPurchases = request()->routeIs('purchases.*');
    $purchaseSource = request()->route('purchase')?->source ?? request('source');
    $companyPurchase = in_array($purchaseSource, ['company', 'company_receipt', 'legacy_company'], true)
        || (!$purchaseSource && (request()->filled('company_id') || request('billing') === 'unbilled'));
    $groups = [
        ['id' => 'overview', 'label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'links' => array_filter([
            $link('Dashboard', 'dashboard', 'bi-grid-1x2', $can('dashboard.view'), request()->routeIs('dashboard')),
        ])],
        ['id' => 'sales', 'label' => 'Sales', 'icon' => 'bi-receipt', 'links' => array_filter([
            $link('New Sales Invoice', 'sales.create', 'bi-plus-square', $can('sales.create'), request()->routeIs('sales.create')),
            $link('Sales Invoices', 'sales.index', 'bi-receipt', $can('sales.view'), request()->routeIs('sales.*') && !request()->routeIs('sales.create')),
        ])],
        ['id' => 'customers', 'label' => 'Customer Management', 'icon' => 'bi-people', 'links' => array_filter([
            $link('Customers', 'customers.index', 'bi-people', $can('customers.view'), request()->routeIs('customers.*')),
            $link('Customer Payments', 'customer-receipts.index', 'bi-wallet2', $can('payments.view') && $can('customers.view'), request()->routeIs('customer-receipts.*')),
            $link('Customer Refunds', 'customer-credit-settlements.create', 'bi-arrow-up-right', $can('payments.settle') && $can('customers.view'), request()->routeIs('customer-credit-settlements.*')),
        ])],
        ['id' => 'suppliers', 'label' => 'Supplier Management', 'icon' => 'bi-truck', 'links' => array_filter([
            $link('Suppliers', 'suppliers.index', 'bi-truck', $can('suppliers.view'), request()->routeIs('suppliers.*')),
            $link('Battery Purchases', 'purchases.index', 'bi-bag-check', $can('purchases.view'), $onPurchases && !$companyPurchase, ['source' => 'supplier']),
            $link('General Purchases', 'general-purchases.index', 'bi-journal-plus', $can('purchases.view'), request()->routeIs('general-purchases.*')),
            $link('Supplier Payments', 'supplier-payments.index', 'bi-cash-stack', $can('payments.view') && $can('suppliers.view'), request()->routeIs('supplier-payments.*')),
            $link('Supplier Receipts', 'supplier-receivable-settlements.create', 'bi-arrow-down-left', $can('payments.settle') && $can('suppliers.view'), request()->routeIs('supplier-receivable-settlements.*')),
        ])],
        ['id' => 'companies', 'label' => 'Company Management', 'icon' => 'bi-buildings', 'links' => array_filter([
            $link('Companies', 'companies.index', 'bi-buildings', $can('companies.view'), request()->routeIs('companies.*')),
            $link('Battery Purchases', 'purchases.index', 'bi-bag-check', $can('purchases.view'), $onPurchases && $companyPurchase, ['source' => 'company']),
            $link('Company Invoices', 'company-invoices.index', 'bi-receipt-cutoff', $can('purchases.view'), request()->routeIs('company-invoices.*')),
            $link('Company Payments', 'company-payments.index', 'bi-building-check', $can('payments.view') && $can('companies.view'), request()->routeIs('company-payments.*')),
            $link('Company Incentives', 'incentives.index', 'bi-percent', $can('incentives.view'), request()->routeIs('incentives.*')),
        ])],
        ['id' => 'inventory', 'label' => 'Battery Inventory', 'icon' => 'bi-battery-charging', 'links' => array_filter([
            $link('Battery Stock', 'stock.index', 'bi-box-seam', $can('stock.view'), request()->routeIs('stock.*') && !request()->routeIs('stock.ledger')),
            $link('Stock Ledger', 'stock.ledger', 'bi-journal-text', $can('stock.view'), request()->routeIs('stock.ledger')),
            $link('Battery Models', 'products.index', 'bi-battery-charging', $can('products.view'), request()->routeIs('products.*')),
            $link('Price Lists', 'price-lists.index', 'bi-table', $can('price_lists.view'), request()->routeIs('price-lists.*')),
        ])],
        ['id' => 'scrap', 'label' => 'Scrap Management', 'icon' => 'bi-recycle', 'links' => array_filter([
            $link('Scrap Stock', 'scrap.index', 'bi-box-seam', $can('scrap.view'), request()->routeIs('scrap.index')),
            $link('Scrap Purchase', 'scrap.create', 'bi-arrow-down-left', $can('scrap.view') && $can('scrap.purchase'), $scrapType === 'purchase', ['type' => 'purchase']),
            $link('Scrap Sale', 'scrap.create', 'bi-arrow-up-right', $can('scrap.view') && $can('scrap.sell'), $scrapType === 'sale', ['type' => 'sale']),
            $link('Scrap Adjustment', 'scrap.create', 'bi-sliders', $can('scrap.view') && $can('scrap.adjust'), in_array($scrapType, ['adjustment_in', 'adjustment_out'], true), ['type' => 'adjustment_in']),
            $link('Scrappers', 'scrappers.index', 'bi-recycle', $can('scrappers.view'), request()->routeIs('scrappers.*')),
            $link('Scrapper Payments', 'scrapper-payments.index', 'bi-arrow-left-right', $can('payments.view') && $can('scrappers.view'), request()->routeIs('scrapper-payments.*')),
        ])],
        ['id' => 'warranty', 'label' => 'Warranty Claims', 'icon' => 'bi-shield-check', 'links' => array_filter([
            $link('Register Claim', 'claims.create', 'bi-plus-square', $can('claims.create'), request()->routeIs('claims.create')),
            $link('Claims Register', 'claims.index', 'bi-journal-check', $can('claims.view'), request()->routeIs('claims.index', 'claims.show', 'claims.edit')),
            $link('Defective Stock', 'claims.stock', 'bi-box2', $can('claims.view'), request()->routeIs('claims.stock')),
            $link('Company Dispatches', 'claim-dispatches.index', 'bi-truck', $can('claims.dispatch'), request()->routeIs('claim-dispatches.*')),
        ])],
        ['id' => 'accounts', 'label' => 'Accounts & Expenses', 'icon' => 'bi-wallet2', 'links' => array_filter([
            $link('Daily Expenses', 'expenses.index', 'bi-receipt', $can('expenses.view'), request()->routeIs('expenses.*')),
            $link('Add Expense', 'expenses.create', 'bi-receipt', !$can('expenses.view') && $can('expenses.create'), request()->routeIs('expenses.create')),
            $link('Account Adjustments', 'account-adjustments.index', 'bi-sliders', $can('account_adjustments.view'), request()->routeIs('account-adjustments.*')),
        ])],
        ['id' => 'closing', 'label' => 'Daily Closing', 'icon' => 'bi-calendar-check', 'links' => array_filter([
            $link('Daily Closing', 'reports.daily', 'bi-calendar-check', $can('reports.daily'), request()->routeIs('reports.daily')),
        ])],
        ['id' => 'reports', 'label' => 'Business Reports', 'icon' => 'bi-bar-chart-line', 'links' => array_filter([
            $link('Business Reports', 'reports.index', 'bi-bar-chart-line', $reports, request()->routeIs('reports.*') && !request()->routeIs('reports.daily')),
        ])],
        ['id' => 'admin', 'label' => 'Administration', 'icon' => 'bi-gear', 'links' => array_filter([
            $link('Users', 'admin.users.index', 'bi-person-badge', $can('users.view'), request()->routeIs('admin.users.*')),
            $link('Roles & Permissions', 'admin.roles.index', 'bi-shield-lock', $can('roles.view'), request()->routeIs('admin.roles.*')),
            $link('Activity Log', 'admin.audit.index', 'bi-clock-history', $can('audit.view'), request()->routeIs('admin.audit.*')),
            $link('Business Settings', 'admin.settings.edit', 'bi-gear', $can('settings.manage'), request()->routeIs('admin.settings.*')),
        ])],
    ];
@endphp

<aside class="sidebar" id="appSidebar" aria-label="Application sidebar">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="sidebar-brand-link" aria-label="{{ $businessSettings['business_name'] }}">
            <img src="{{ $businessSettings['logo_sidebar_url'] ?? asset('assets/branding/logo-sidebar.png') }}"
                alt="{{ $businessSettings['business_name'] }}" class="sidebar-brand-logo">
            <img src="{{ $businessSettings['logo_favicon_url'] ?? asset('assets/branding/logo-square.png') }}"
                alt="" class="sidebar-brand-mark">
        </a>
        <button type="button" class="sidebar-close d-lg-none" data-sidebar-close aria-label="Close menu">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
        @foreach ($groups as $group)
            @if (empty($group['links']))
                @continue
            @endif
            @if ($group['id'] === 'admin' && !$loop->first)
                <hr class="my-2 mx-2 border-secondary opacity-50">
            @endif
            @if ($group['id'] === 'sales' || count($group['links']) === 1)
                @foreach ($group['links'] as $item)
                    <a href="{{ route($item['route'], $item['params']) }}" class="sidebar-link sidebar-home {{ $group['id'] === 'closing' ? 'sidebar-closing' : '' }} {{ $item['active'] ? 'active' : '' }}"
                        aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}"
                        @if ($item['active']) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
                @continue
            @endif
            @php($active = in_array(true, array_column($group['links'], 'active'), true))
            <details class="sidebar-group {{ $active ? 'has-active' : '' }}" name="sidebar-navigation" @if ($active) open @endif>
                <summary class="sidebar-group-toggle" aria-label="{{ $group['label'] }}" title="{{ $group['label'] }}">
                    <i class="bi {{ $group['icon'] }} sidebar-group-icon" aria-hidden="true"></i>
                    <span class="sidebar-group-label">{{ $group['label'] }}</span>
                    <i class="bi bi-chevron-down sidebar-chevron" aria-hidden="true"></i>
                </summary>
                <div class="sidebar-group-panel">
                    <div class="sidebar-group-links">
                        @foreach ($group['links'] as $item)
                            <a href="{{ route($item['route'], $item['params']) }}" class="sidebar-link {{ $item['active'] ? 'active' : '' }}"
                                @if ($item['active']) aria-current="page" @endif>
                                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </details>
        @endforeach
    </nav>
</aside>
<button type="button" class="sidebar-backdrop" data-sidebar-close tabindex="-1" aria-label="Close menu"></button>
