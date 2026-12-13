@php
    $financeNavigationGroups = [
        ['label' => 'Overview', 'items' => [
            ['label' => 'Dashboard', 'href' => route('finance.dashboard'), 'pattern' => 'finance.dashboard', 'route' => true],
            ['label' => 'Notifications', 'href' => route('notifications.index'), 'pattern' => 'notifications.*', 'route' => true],
        ]],
        ['label' => 'Revenue Operations', 'items' => [
            ['label' => 'Billing & Invoices', 'href' => route('billing.index'), 'pattern' => 'billing.*', 'route' => true],
            ['label' => 'Payments', 'href' => route('payments.index'), 'pattern' => 'payments.*', 'route' => true],
            ['label' => 'Arrears', 'href' => route('arrears.index'), 'pattern' => 'arrears.*', 'route' => true],
            ['label' => 'Utilities & Charges', 'href' => route('utilities.index'), 'pattern' => 'utilities.*', 'route' => true],
        ]],
        ['label' => 'Accounts & Reporting', 'items' => [
            ['label' => 'Tenants/Beneficiaries', 'href' => route('operations.beneficiaries.index'), 'pattern' => 'operations.beneficiaries.*', 'route' => true],
            ['label' => 'Agreements', 'href' => route('operations.agreements.index'), 'pattern' => 'operations.agreements.*', 'route' => true],
            ['label' => 'Financial Reports', 'href' => route('reports.index'), 'pattern' => 'reports.*', 'route' => true],
        ]],
    ];
@endphp

<x-sidebar
    :navigation-groups="$financeNavigationGroups"
    aria-label="Finance Officer navigation"
    sidebar-id="finance-officer-sidebar"
/>
