@extends('layouts.app')
@section('title', $invoice->reference.' | Property Management')
@section('portal-label', 'Finance & Utilities')
@section('page-heading', 'Invoice '.$invoice->reference)
@section('content')
@include('admin.partials.flash')
@php
    $closeOptions = array_keys(array_filter([
        'Cancelled' => $invoice->canBeCancelled(),
        'Archived' => $invoice->canBeArchived(),
    ]));
@endphp

<div class="mx-auto max-w-6xl space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <a href="{{ route('billing.index') }}" class="text-sm font-semibold text-busitema-blue dark:text-sky-300">&larr; All invoices</a>
        <label class="w-full text-xs font-semibold text-body-text sm:w-96">
            Switch invoice
            <select class="mt-1 w-full rounded-lg border border-border bg-white px-3 py-2 text-sm dark:bg-slate-900" x-on:change="window.location.href = $event.target.value">
                <option value="{{ route('billing.show', $invoice) }}" selected>{{ $invoice->reference }} - {{ $invoice->beneficiary->full_name_organization }}</option>
                @foreach($invoiceOptions as $invoiceOption)
                    <option value="{{ route('billing.show', $invoiceOption) }}">{{ $invoiceOption->reference }} - {{ $invoiceOption->beneficiary->full_name_organization }} - {{ $invoiceOption->status }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <section class="rounded-xl border border-border bg-white p-4 shadow-sm dark:bg-slate-900 sm:p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wide text-body-text uppercase">Invoice reference</p>
                <p class="mt-1 font-mono text-xl font-bold text-heading sm:text-2xl">{{ $invoice->reference }}</p>
                <p class="mt-1 text-sm"><strong class="text-heading">{{ $invoice->beneficiary->full_name_organization }}</strong> <span class="text-body-text">&middot; {{ $invoice->campus->name }}</span></p>
            </div>
            <div class="text-right">
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold dark:bg-slate-700">{{ $invoice->paymentStatus() }}</span>
                <p class="mt-2 text-xs text-body-text">Issued {{ $invoice->issue_date->format('d M Y') }} &middot; Due {{ $invoice->due_date->format('d M Y') }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-3 border-t border-border pt-4 sm:grid-cols-2 lg:grid-cols-4">
            <div><p class="text-xs text-body-text">Total</p><p class="font-bold text-heading">UGX {{ number_format($invoice->total_amount, 2) }}</p></div>
            <div><p class="text-xs text-body-text">Paid</p><p class="font-bold text-emerald-600">UGX {{ number_format($invoice->paidAmount(), 2) }}</p></div>
            <div><p class="text-xs text-body-text">Balance</p><p class="font-bold text-heading">UGX {{ number_format($invoice->balance(), 2) }}</p></div>
            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                @can('create', App\Models\Payment::class)
                    @unless($invoice->isClosed() || $invoice->isDraft() || $invoice->balance() <= 0)
                        <a href="{{ route('payments.create', ['invoice_id' => $invoice->id]) }}" class="rounded-lg bg-busitema-blue px-4 py-2 text-sm font-semibold text-white">Record payment</a>
                    @endunless
                @endcan
                <a href="{{ route('billing.print', $invoice) }}" target="_blank" rel="noopener" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold">Print</a>
                @can('update', $invoice)
                    <a href="{{ route('billing.edit', $invoice) }}" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold">{{ $invoice->isDraft() ? 'Edit draft' : 'Edit' }}</a>
                @endcan
            </div>
        </div>

        <details class="mt-4 border-t border-border pt-3">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold text-heading">
                <span>Invoice details</span>
                <span class="text-xs font-normal text-body-text">Description, amounts and audit information</span>
            </summary>
            <div class="mt-4 grid gap-5 border-t border-border pt-4 lg:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-body-text uppercase">Description</p>
                    <p class="mt-1 text-sm text-heading">{{ $invoice->description }}</p>
                    @if($invoice->hasLockedFinancialTerms() && ! $invoice->isClosed())
                        <p class="mt-3 text-xs text-body-text">Financial terms are locked after issue.</p>
                    @endif
                </div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt>Subtotal</dt><dd class="font-semibold">UGX {{ number_format($invoice->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>Tax</dt><dd class="font-semibold">UGX {{ number_format($invoice->tax_amount, 2) }}</dd></div>
                    <div class="flex justify-between gap-4 border-t border-border pt-2 text-base"><dt>Total</dt><dd class="font-bold">UGX {{ number_format($invoice->total_amount, 2) }}</dd></div>
                </dl>
                @if($invoice->isClosed())
                    <div class="rounded-lg border border-border bg-slate-50 p-3 text-sm dark:bg-slate-800/60 lg:col-span-2">
                        <p class="font-semibold">{{ $invoice->status }} {{ $invoice->cancelled_at?->format('d M Y H:i') }}</p>
                        <p class="mt-1 text-body-text">{{ $invoice->cancellation_reason }}</p>
                    </div>
                @endif
                <div class="grid gap-2 border-t border-border pt-3 text-xs text-body-text sm:grid-cols-2 lg:col-span-2">
                    <p>Created by {{ $invoice->creator?->name ?? 'System' }} on {{ $invoice->created_at->format('d M Y H:i') }}</p>
                    <p>Updated by {{ $invoice->updater?->name ?? 'System' }} on {{ $invoice->updated_at->format('d M Y H:i') }}</p>
                </div>
            </div>
        </details>
    </section>

    @can('close', $invoice)
        <details class="rounded-xl border border-border bg-white p-4 text-sm dark:bg-slate-900">
            <summary class="cursor-pointer list-none font-semibold text-heading">Invoice controls</summary>
            @if($closeOptions !== [])
                <form method="POST" action="{{ route('billing.archive', $invoice) }}" class="mt-4 border-t border-border pt-4">
                    @csrf
                    @method('PATCH')
                    <p class="text-body-text">{{ in_array('Cancelled', $closeOptions, true) ? 'Cancel this invoice while no payment has been recorded.' : 'Archive this fully paid invoice.' }}</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <select name="status" class="rounded-lg border border-border bg-transparent p-2">@foreach($closeOptions as $option)<option>{{ $option }}</option>@endforeach</select>
                        <input name="reason" minlength="10" required class="min-w-64 flex-1 rounded-lg border border-border bg-transparent p-2" placeholder="Mandatory reason">
                        <button class="rounded-lg bg-red-700 px-4 py-2 font-semibold text-white">Confirm</button>
                    </div>
                </form>
            @else
                <div class="mt-4 border-t border-border pt-4">
                    <p class="font-semibold">Cancellation unavailable</p>
                    <p class="mt-1 text-body-text">Payments have been recorded against this invoice. Reverse them first if the invoice was raised in error, or archive it after full payment.</p>
                </div>
            @endif
        </details>
    @endcan
</div>
@endsection
