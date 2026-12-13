@extends('layouts.app')

@section('title', 'Finance Dashboard | Property Management')
@section('page-heading', 'Financial Operations')
@section('portal-label', 'Property Management · Finance')
@section('user-role', 'Finance Officer')
@section('user-initial', 'F')

@section('sidebar')
    <x-finance-sidebar />
@endsection

@section('content')
    <div class="flex flex-col gap-6">
        <section class="overflow-hidden rounded-2xl bg-busitema-blue shadow-sm">
            <div class="relative px-6 py-7 sm:px-8">
                <div class="absolute inset-y-0 right-0 w-1/2 bg-linear-to-l from-white/10 to-transparent" aria-hidden="true"></div>
                <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold tracking-[0.14em] text-busitema-gold uppercase">Property finance operations</p>
                        <h2 class="mt-2 text-2xl font-semibold text-white sm:text-3xl">Revenue, receivables, and collections</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-white/70">Live invoice, payment, arrears, and utility information for the records you are permitted to access.</p>
                    </div>
                    <form method="GET" action="{{ route('finance.dashboard') }}" class="min-w-56">
                        <label class="flex flex-col gap-1.5 text-xs font-medium text-white/70">
                            Reporting period
                            <select name="period" class="rounded-lg border border-white/20 bg-white/10 px-3 py-2.5 text-sm font-semibold text-white outline-none focus:border-busitema-gold focus:ring-2 focus:ring-busitema-gold/25" onchange="this.form.submit()">
                                @foreach ($periodOptions as $value => $label)
                                    <option value="{{ $value }}" class="text-heading" @selected($selectedPeriod === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    </form>
                </div>
            </div>
        </section>

        <section>
            <div class="flex items-center justify-between gap-4">
                <div><h2 class="text-lg font-semibold text-heading">Quick actions</h2><p class="mt-1 text-sm text-body-text">Start a common finance task.</p></div>
                <span class="hidden text-xs text-body-text sm:block">{{ $periodLabel }} · {{ $periodStart->format('d M Y') }}–{{ $periodEnd->format('d M Y') }}</span>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['Create Invoice', 'M7 3h8l4 4v14H7V3Zm8 0v5h4M10 13h6M10 17h6', 'bg-blue-50 text-busitema-blue', route('billing.create')],
                    ['Record Payment', 'M4 6h16v12H4V6Zm4 3h.01M16 15h.01M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z', 'bg-emerald-50 text-emerald-700', route('payments.create')],
                    ['View Arrears', 'M12 3v18M16 7.5c0-1.4-1.8-2.5-4-2.5S8 6.1 8 7.5 9.8 10 12 10s4 1.1 4 2.5S14.2 15 12 15s-4-1.1-4-2.5', 'bg-orange-50 text-orange-700', route('arrears.index')],
                    ['Generate Report', 'M5 3h14v18H5V3Zm4 5h6M9 12h6M9 16h4', 'bg-violet-50 text-violet-700', route('reports.index')],
                ] as [$action, $path, $classes, $href])
                    <a href="{{ $href }}" class="group flex min-h-20 items-center gap-4 rounded-xl border border-border bg-white p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-busitema-blue hover:shadow-md">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $classes }}"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" /></svg></span>
                        <span class="text-sm font-semibold text-heading group-hover:text-busitema-blue">{{ $action }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Financial operations key performance indicators">
            <x-stat-card label="Expected Revenue" :value="'UGX '.number_format($metrics['expectedRevenue'], 2)" :detail="$periodLabel.' issued invoices'" tone="blue"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V9m5 10V5m5 14v-7m5 7V3" /></svg></x-stat-card>
            <x-stat-card label="Revenue Collected" :value="'UGX '.number_format($metrics['collectedRevenue'], 2)" :detail="number_format($metrics['collectionRate'], 1).'% of billed revenue'" tone="green"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v12H4V6Zm4 3h.01M16 15h.01M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z" /></svg></x-stat-card>
            <x-stat-card label="Outstanding Balance" :value="'UGX '.number_format($metrics['outstandingBalance'], 2)" detail="Open balance on this period's invoices" tone="orange"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M16 7.5c0-1.4-1.8-2.5-4-2.5S8 6.1 8 7.5 9.8 10 12 10s4 1.1 4 2.5S14.2 15 12 15s-4-1.1-4-2.5" /></svg></x-stat-card>
            <x-stat-card label="Overdue Invoices" :value="number_format($metrics['overdueInvoices'])" :detail="'UGX '.number_format($metrics['totalArrears'], 2).' overdue'" tone="red"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 3v3M18 3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1-1-1Zm7 7v4l2 1" /></svg></x-stat-card>
            <x-stat-card label="Total Arrears" :value="'UGX '.number_format($metrics['totalArrears'], 2)" :detail="number_format($metrics['overdueInvoices']).' overdue invoices'" tone="red"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2.5 20h19L12 3Zm0 6v5M12 17.5h.01" /></svg></x-stat-card>
            <x-stat-card label="Utility Charges" :value="'UGX '.number_format($metrics['utilityCharges'], 2)" :detail="$periodLabel.' billed charges'" tone="gold"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 2 5 14h7l-1 8 8-12h-7l1-8Z" /></svg></x-stat-card>
            <x-stat-card label="Recent Payments" :value="number_format($metrics['recentPaymentCount'])" :detail="'Latest receipts total UGX '.number_format($metrics['recentPaymentTotal'], 2)" tone="green"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /></svg></x-stat-card>
        </section>

        <section class="grid gap-6 xl:grid-cols-5">
            <article class="rounded-xl border border-border bg-white p-6 shadow-sm xl:col-span-3">
                <div class="flex items-start justify-between gap-4"><div><h2 class="text-lg font-semibold text-heading">Revenue vs Expected</h2><p class="mt-1 text-sm text-body-text">Calculated from issued invoices and recorded payments</p></div><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">{{ number_format($metrics['collectionRate'], 1) }}% collected</span></div>
                <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    @foreach ([['Expected', $metrics['expectedRevenue'], 'text-heading'], ['Collected', $metrics['collectedRevenue'], 'text-emerald-700'], ['Balance', $metrics['outstandingBalance'], 'text-orange-700']] as [$label, $amount, $classes])
                        <div class="rounded-xl border border-border bg-light-background p-4 text-center"><p class="text-lg font-semibold {{ $classes }}">UGX {{ number_format($amount, 2) }}</p><p class="mt-1 text-xs text-body-text">{{ $label }}</p></div>
                    @endforeach
                </div>
                <div class="mt-6 h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-busitema-blue" style="width: {{ min(100, $metrics['collectionRate']) }}%"></div></div>
            </article>

            <article class="rounded-xl border border-border bg-white p-6 shadow-sm xl:col-span-2">
                @php
                    $agingTotal = array_sum($agingBuckets);
                    $agingColors = ['bg-busitema-gold', 'bg-orange-400', 'bg-orange-600', 'bg-red-600'];
                @endphp
                <h2 class="text-lg font-semibold text-heading">Arrears Aging</h2><p class="mt-1 text-sm text-body-text">UGX {{ number_format($metrics['totalArrears'], 2) }} outstanding arrears</p>
                <div class="mt-6 flex h-4 overflow-hidden rounded-full bg-slate-100" aria-label="Arrears aging distribution">
                    @foreach ($agingBuckets as $amount)<span class="{{ $agingColors[$loop->index] }}" style="width: {{ $agingTotal > 0 ? ($amount / $agingTotal) * 100 : 0 }}%"></span>@endforeach
                </div>
                <div class="mt-6 flex flex-col gap-4">
                    @foreach ($agingBuckets as $age => $amount)
                        @php($share = $agingTotal > 0 ? ($amount / $agingTotal) * 100 : 0)
                        <div class="flex items-center justify-between gap-3 text-sm"><span class="flex items-center gap-2 text-body-text"><span class="size-2.5 rounded-full {{ $agingColors[$loop->index] }}"></span>{{ $age }}</span><span class="font-semibold text-heading">UGX {{ number_format($amount, 2) }} <small class="font-normal text-body-text">({{ number_format($share, 1) }}%)</small></span></div>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-border px-6 py-5 sm:flex-row sm:items-center sm:justify-between"><div><h2 class="text-lg font-semibold text-heading">Recent Payments</h2><p class="mt-1 text-sm text-body-text">Latest recorded payments within the selected period</p></div><a href="{{ route('payments.index') }}" class="self-start text-sm font-semibold text-busitema-blue underline-offset-4 hover:underline">View all payments</a></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-4xl text-left text-sm">
                    <thead class="bg-light-background text-xs font-semibold tracking-wide text-body-text uppercase"><tr><th class="px-6 py-3">Receipt</th><th class="px-6 py-3">Payer</th><th class="px-6 py-3">Payment for</th><th class="px-6 py-3">Method</th><th class="px-6 py-3">Date</th><th class="px-6 py-3 text-right">Amount</th></tr></thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($recentPayments as $payment)
                            <tr class="transition hover:bg-light-background/70"><td class="whitespace-nowrap px-6 py-4"><a href="{{ route('payments.show', $payment) }}" class="font-semibold text-busitema-blue">{{ $payment->receipt_number }}</a></td><td class="whitespace-nowrap px-6 py-4 font-medium text-heading">{{ $payment->beneficiary->full_name_organization }}</td><td class="max-w-80 truncate px-6 py-4 text-body-text">{{ $payment->invoice->description }}</td><td class="whitespace-nowrap px-6 py-4 text-body-text">{{ $payment->payment_method }}</td><td class="whitespace-nowrap px-6 py-4 text-body-text">{{ $payment->paid_at->format('d M Y, H:i') }}</td><td class="whitespace-nowrap px-6 py-4 text-right font-semibold text-heading">UGX {{ number_format($payment->amount, 2) }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-body-text">No recorded payments in this reporting period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <article class="overflow-hidden rounded-xl border border-border bg-white shadow-sm">
                <div class="border-b border-border px-6 py-5"><h2 class="text-lg font-semibold text-heading">Overdue Invoices</h2><p class="mt-1 text-sm text-body-text">Highest-value invoices requiring follow-up</p></div>
                <div class="divide-y divide-border">
                    @forelse ($overdueInvoiceList as $invoice)
                        <a href="{{ route('billing.show', $invoice) }}" class="flex items-center gap-4 px-6 py-4 transition hover:bg-light-background"><div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-heading">{{ $invoice->reference }} · {{ $invoice->beneficiary->full_name_organization }}</p><p class="mt-1 text-xs text-body-text">UGX {{ number_format($invoice->balance(), 2) }} outstanding</p></div><span class="shrink-0 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">{{ $invoice->daysOverdue() }} days</span></a>
                    @empty
                        <p class="px-6 py-10 text-center text-sm text-body-text">No overdue invoices in this reporting period.</p>
                    @endforelse
                </div>
            </article>

            <article class="rounded-xl border border-border bg-white p-6 shadow-sm">
                <div><h2 class="text-lg font-semibold text-heading">Collection Trends</h2><p class="mt-1 text-sm text-body-text">Recorded payments over the latest months in this period</p></div>
                <div class="mt-7 grid items-end gap-3 border-b border-border pb-1" style="grid-template-columns: repeat({{ max(1, $collectionTrends->count()) }}, minmax(0, 1fr));">
                    @foreach ($collectionTrends as $month)
                        <div class="flex min-w-0 flex-col items-center gap-2"><span class="text-[0.65rem] font-semibold text-heading">{{ number_format($month['amount']) }}</span><div class="flex h-28 items-end"><span class="w-5 rounded-t bg-busitema-blue" style="height: {{ $month['height'] }}%"></span></div><span class="text-xs text-body-text">{{ $month['label'] }}</span></div>
                    @endforeach
                </div>
                <p class="mt-4 text-xs text-body-text">Amounts shown in UGX. Bar heights are relative to the highest month displayed.</p>
            </article>
        </section>

        @php($alertCount = ($alerts['overNinetyDaysCount'] > 0 ? 1 : 0) + ($alerts['overdueCount'] > 0 ? 1 : 0) + ($alerts['abnormalUtilities'] > 0 ? 1 : 0))
        <section class="rounded-xl border border-border bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4"><div><h2 class="text-lg font-semibold text-heading">Financial Alerts</h2><p class="mt-1 text-sm text-body-text">Live items requiring finance follow-up</p></div><span class="flex size-8 items-center justify-center rounded-full bg-red-50 text-sm font-semibold text-red-700">{{ $alertCount }}</span></div>
            @if ($alertCount > 0)
                <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @if ($alerts['overNinetyDaysCount'] > 0)<a href="{{ route('arrears.index') }}" class="rounded-lg border-l-4 border-red-500 bg-red-50 p-4"><p class="text-[0.68rem] font-bold tracking-wide text-red-700 uppercase">Critical</p><p class="mt-1.5 text-sm font-semibold text-heading">{{ $alerts['overNinetyDaysCount'] }} invoices over 90 days</p><p class="mt-1 text-xs leading-5 text-body-text">UGX {{ number_format($alerts['overNinetyDaysTotal'], 2) }} requires escalation</p></a>@endif
                    @if ($alerts['overdueCount'] > 0)<a href="{{ route('arrears.index') }}" class="rounded-lg border-l-4 border-orange-500 bg-orange-50 p-4"><p class="text-[0.68rem] font-bold tracking-wide text-orange-700 uppercase">High</p><p class="mt-1.5 text-sm font-semibold text-heading">{{ $alerts['overdueCount'] }} overdue invoices</p><p class="mt-1 text-xs leading-5 text-body-text">UGX {{ number_format($alerts['overdueTotal'], 2) }} awaiting collection</p></a>@endif
                    @if ($alerts['abnormalUtilities'] > 0)<a href="{{ route('utilities.index') }}" class="rounded-lg border-l-4 border-busitema-gold bg-amber-50 p-4"><p class="text-[0.68rem] font-bold tracking-wide text-amber-700 uppercase">Review</p><p class="mt-1.5 text-sm font-semibold text-heading">{{ $alerts['abnormalUtilities'] }} abnormal utility readings</p><p class="mt-1 text-xs leading-5 text-body-text">Review consumption and billing records</p></a>@endif
                </div>
            @else
                <p class="mt-5 rounded-lg bg-emerald-50 px-4 py-5 text-sm text-emerald-800">No finance alerts for the selected reporting period.</p>
            @endif
        </section>
    </div>
@endsection
