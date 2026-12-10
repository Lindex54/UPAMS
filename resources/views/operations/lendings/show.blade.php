@extends('layouts.app')

@section('title', $allocation->reference.' | Property & Asset Lending')
@section('page-heading', 'Lending Record Details')
@section('portal-label', 'Campus Operations')

@section('content')
    @include('admin.partials.flash')

    <div class="mx-auto flex max-w-6xl flex-col gap-6">
        <nav class="text-sm text-body-text"><a href="{{ route('operations.lendings.index') }}" class="font-semibold text-busitema-blue">Property & Asset Lending</a><span class="px-2">/</span>{{ $allocation->reference }}</nav>

        <section class="flex flex-col justify-between gap-4 rounded-2xl border border-border bg-white p-6 shadow-sm dark:bg-slate-900 lg:flex-row lg:items-start">
            <div>
                <div class="flex flex-wrap items-center gap-3"><h2 class="text-2xl font-bold text-heading">{{ $allocation->reference }}</h2><span @class(['rounded-full px-3 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $allocation->status === 'Active', 'bg-slate-100 text-slate-700' => $allocation->status === 'Returned', 'bg-red-50 text-red-700' => $allocation->status === 'Cancelled'])>{{ $allocation->status }}</span></div>
                <p class="mt-2 text-sm text-body-text">Created by {{ $allocation->creator?->name ?? 'System' }} on {{ $allocation->created_at->format('d M Y, H:i') }}</p>
            </div>
            @if ($canReturn && $allocation->isActive())
                <form method="POST" action="{{ route('operations.lendings.returned', $allocation) }}" class="flex flex-wrap items-end gap-2">@csrf @method('PATCH')<label class="text-xs font-semibold text-heading">Return date<input type="date" name="returned_at" value="{{ today()->toDateString() }}" class="mt-1 rounded-lg border border-border bg-transparent px-3 py-2 text-sm" max="{{ today()->toDateString() }}" required></label><button class="min-h-10 rounded-lg bg-busitema-blue px-4 text-sm font-semibold text-white">Mark returned</button></form>
            @endif
        </section>

        <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
            <div class="flex flex-col gap-6">
                <section class="rounded-2xl border border-border bg-white p-6 shadow-sm dark:bg-slate-900">
                    <h3 class="text-lg font-bold text-heading">Beneficiary and allocated record</h3>
                    <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                        @foreach ([
                            'Beneficiary' => $allocation->beneficiary?->full_name_organization,
                            'Beneficiary reference' => $allocation->beneficiary?->reference,
                            'Campus' => $allocation->campus?->name,
                            'Property / asset' => $allocation->asset?->name,
                            'Record reference' => $allocation->asset?->reference,
                            'Category / type' => trim(($allocation->asset?->category?->name ?? '').' · '.($allocation->asset?->type?->name ?? ''), ' ·'),
                            'Allocated acreage' => $allocation->allocated_acres !== null ? number_format((float) $allocation->allocated_acres, 4).' acres' : 'Entire item',
                            'Allocation period' => $allocation->allocated_at->format('d M Y').' – '.($allocation->due_at?->format('d M Y') ?? 'Open-ended'),
                        ] as $label => $value)
                            <div><dt class="text-xs font-semibold tracking-wide text-body-text uppercase">{{ $label }}</dt><dd class="mt-1.5 font-semibold text-heading">{{ $value ?: 'Not recorded' }}</dd></div>
                        @endforeach
                    </dl>
                </section>

                <section class="rounded-2xl border border-border bg-white p-6 shadow-sm dark:bg-slate-900">
                    <h3 class="text-lg font-bold text-heading">Purpose and terms</h3>
                    <div class="mt-5 space-y-5"><div><p class="text-xs font-semibold tracking-wide text-body-text uppercase">Purpose</p><p class="mt-2 whitespace-pre-line text-sm leading-6 text-heading">{{ $allocation->purpose }}</p></div><div><p class="text-xs font-semibold tracking-wide text-body-text uppercase">Terms and conditions</p><p class="mt-2 whitespace-pre-line text-sm leading-6 text-heading">{{ $allocation->terms ?: 'No additional terms recorded.' }}</p></div></div>
                </section>
            </div>

            <aside class="rounded-2xl border border-border bg-white p-5 shadow-sm dark:bg-slate-900">
                <h3 class="font-bold text-heading">Allocation image</h3>
                @if ($allocation->image_path)
                    <a href="{{ route('operations.lendings.image', $allocation) }}" target="_blank" class="mt-4 block overflow-hidden rounded-xl border border-border"><img src="{{ route('operations.lendings.image', $allocation) }}" class="aspect-square w-full object-cover" alt="Allocation evidence for {{ $allocation->reference }}"></a>
                    <p class="mt-3 text-xs text-body-text">Select the image to open the original private file.</p>
                @else
                    <div class="mt-4 flex aspect-square items-center justify-center rounded-xl border border-dashed border-border bg-light-background px-5 text-center text-sm text-body-text dark:bg-slate-800">No allocation image was uploaded.</div>
                @endif
            </aside>
        </div>
    </div>
@endsection
