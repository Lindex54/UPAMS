@extends('layouts.app')

@section('title', 'Property & Asset Lending | Property Management')
@section('page-heading', 'Property & Asset Lending')
@section('portal-label', 'Campus Operations')

@section('content')
    @include('admin.partials.flash')

    <div class="flex flex-col gap-6">
        <section class="flex flex-col justify-between gap-4 rounded-2xl border border-border bg-white p-6 shadow-sm dark:bg-slate-900 lg:flex-row lg:items-center">
            <div>
                <p class="text-xs font-semibold tracking-[0.14em] text-busitema-blue uppercase">Allocation register</p>
                <h2 class="mt-2 text-2xl font-bold text-heading">Lend property and assets to beneficiaries</h2>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-body-text">Track land acreage, buildings, vehicles, equipment, ICT items, and every other registered record issued to a beneficiary.</p>
            </div>
            @if ($canCreate)
                <a href="{{ route('operations.lendings.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-busitema-gold px-5 text-sm font-bold text-slate-950">Create lending record</a>
            @endif
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['Total lending records', number_format($summary['total']), 'All recorded allocations', 'bg-blue-50 text-busitema-blue dark:bg-sky-950 dark:text-sky-300'],
                ['Active allocations', number_format($summary['active']), 'Currently with beneficiaries', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'],
                ['Land allocated', number_format((float) $summary['land_acres'], 2).' acres', 'Active partial land allocations', 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300'],
                ['Due within 30 days', number_format($summary['due']), 'Returns or expiries approaching', 'bg-violet-50 text-violet-700 dark:bg-violet-950 dark:text-violet-300'],
            ] as [$label, $value, $detail, $tone])
                <article class="rounded-2xl border border-border bg-white p-5 shadow-sm dark:bg-slate-900">
                    <p class="text-sm font-semibold text-body-text">{{ $label }}</p>
                    <p class="mt-3 text-2xl font-bold text-heading">{{ $value }}</p>
                    <p class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone }}">{{ $detail }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-border bg-white shadow-sm dark:bg-slate-900">
            <form method="GET" class="grid gap-3 border-b border-border p-5 md:grid-cols-4">
                <input name="search" value="{{ request('search') }}" class="rounded-lg border border-border bg-transparent px-3 py-2.5 text-sm" placeholder="Reference, beneficiary, or item">
                <select name="campus_id" class="rounded-lg border border-border bg-transparent px-3 py-2.5 text-sm">
                    <option value="">All campuses</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected(request('campus_id') == $campus->id)>{{ $campus->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-border bg-transparent px-3 py-2.5 text-sm">
                    <option value="">All statuses</option>
                    @foreach (['Active', 'Returned', 'Cancelled'] as $status)
                        <option @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-busitema-blue px-4 py-2.5 text-sm font-semibold text-white">Apply filters</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-5xl text-left text-sm">
                    <thead class="bg-light-background text-xs tracking-wide text-body-text uppercase dark:bg-slate-800">
                        <tr>
                            <th class="px-5 py-3">Reference</th>
                            <th class="px-5 py-3">Beneficiary</th>
                            <th class="px-5 py-3">Property / Asset</th>
                            <th class="px-5 py-3">Allocation</th>
                            <th class="px-5 py-3">Period</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($allocations as $allocation)
                            <tr class="hover:bg-light-background/60 dark:hover:bg-slate-800/60">
                                <td class="px-5 py-4 font-semibold text-heading">{{ $allocation->reference }}</td>
                                <td class="px-5 py-4"><p class="font-semibold text-heading">{{ $allocation->beneficiary?->full_name_organization }}</p><p class="text-xs text-body-text">{{ $allocation->beneficiary?->reference }}</p></td>
                                <td class="px-5 py-4"><p class="font-semibold text-heading">{{ $allocation->asset?->name }}</p><p class="text-xs text-body-text">{{ $allocation->asset?->reference }} · {{ $allocation->asset?->category?->name }}</p></td>
                                <td class="px-5 py-4">{{ $allocation->allocated_acres !== null ? number_format((float) $allocation->allocated_acres, 4).' acres' : 'Entire item' }}</td>
                                <td class="px-5 py-4"><p>{{ $allocation->allocated_at->format('d M Y') }}</p><p class="text-xs text-body-text">Due: {{ $allocation->due_at?->format('d M Y') ?? 'Open-ended' }}</p></td>
                                <td class="px-5 py-4"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $allocation->status === 'Active', 'bg-slate-100 text-slate-700' => $allocation->status === 'Returned', 'bg-red-50 text-red-700' => $allocation->status === 'Cancelled'])>{{ $allocation->status }}</span></td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('operations.lendings.show', $allocation) }}" class="font-semibold text-busitema-blue">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-12 text-center text-body-text">No lending records match this view.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($allocations->hasPages())
                <div class="border-t border-border p-4">{{ $allocations->links() }}</div>
            @endif
        </section>
    </div>
@endsection
