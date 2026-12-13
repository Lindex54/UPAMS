@extends('layouts.app')

@section('title', 'Record Payment | Property Management')
@section('portal-label', 'Finance & Utilities')
@section('page-heading', 'Record payment')

@section('content')
    @include('admin.partials.flash')

    <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" class="mx-auto max-w-3xl rounded-2xl border border-border bg-white p-6 shadow-sm dark:bg-slate-900">
        @csrf

        @if ($selectedInvoiceRecord)
            <div class="mb-5 rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-400/30">
                <p class="text-xs font-semibold tracking-wide text-body-text uppercase">Recording payment for invoice</p>
                <div class="mt-1 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="font-mono text-lg font-bold text-heading">{{ $selectedInvoiceRecord->reference }}</p>
                        <p class="text-sm">{{ $selectedInvoiceRecord->beneficiary->full_name_organization }}</p>
                    </div>
                    <p class="text-sm">Open balance <strong class="text-heading">UGX {{ number_format($selectedInvoiceRecord->balance(), 2) }}</strong></p>
                </div>
            </div>
        @endif

        <p class="mb-5 text-sm text-body-text">The invoice balance is checked again while saving to prevent duplicate or excess payments.</p>

        <div class="grid gap-5 md:grid-cols-2">
            <label class="text-sm font-semibold md:col-span-2">
                Invoice *
                <select name="invoice_id" class="mt-2 w-full rounded-lg border border-border bg-transparent p-3">
                    <option value="">Select open invoice</option>
                    @foreach ($invoices as $invoice)
                        <option value="{{ $invoice->id }}" @selected(old('invoice_id', $selectedInvoice) == $invoice->id)>{{ $invoice->reference }} — {{ $invoice->beneficiary->full_name_organization }} — UGX {{ number_format($invoice->balance(), 2) }}</option>
                    @endforeach
                </select>
            </label>

            <label class="text-sm font-semibold">
                Paid at *
                <input type="datetime-local" name="paid_at" value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" class="mt-2 w-full rounded-lg border border-border bg-transparent p-3">
            </label>

            <label class="text-sm font-semibold">
                Amount (UGX) *
                <input type="number" min="0.01" step="0.01" name="amount" value="{{ old('amount') }}" class="mt-2 w-full rounded-lg border border-border bg-transparent p-3">
            </label>

            <label class="text-sm font-semibold">
                Payment method *
                <select name="payment_method" class="mt-2 w-full rounded-lg border border-border bg-transparent p-3">
                    @foreach (['Cash', 'Bank Transfer', 'Mobile Money', 'Cheque', 'Card', 'Other'] as $method)
                        <option @selected(old('payment_method') === $method)>{{ $method }}</option>
                    @endforeach
                </select>
            </label>

            <label class="text-sm font-semibold">
                External payment reference
                <input name="payment_reference" value="{{ old('payment_reference') }}" class="mt-2 w-full rounded-lg border border-border bg-transparent p-3">
            </label>

            <label class="text-sm font-semibold md:col-span-2">
                Payment evidence image <span class="font-normal text-body-text">(optional)</span>
                <input type="file" name="evidence_image" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full cursor-pointer rounded-lg border border-border bg-transparent p-3 text-sm file:mr-4 file:cursor-pointer file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-busitema-blue dark:file:bg-slate-800">
                <span class="mt-1 block text-xs font-normal text-body-text">Upload a clear JPG, PNG, or WebP image up to 5 MB.</span>
                @error('evidence_image')
                    <span class="mt-1 block text-xs font-semibold text-red-700">{{ $message }}</span>
                @enderror
            </label>

            <label class="text-sm font-semibold md:col-span-2">
                Notes
                <textarea name="notes" class="mt-2 w-full rounded-lg border border-border bg-transparent p-3">{{ old('notes') }}</textarea>
            </label>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('payments.index') }}" class="rounded-lg border border-border px-5 py-3">Cancel</a>
            <button class="cursor-pointer rounded-lg bg-busitema-gold px-5 py-3 font-bold text-slate-950">Record and generate receipt</button>
        </div>
    </form>
@endsection
