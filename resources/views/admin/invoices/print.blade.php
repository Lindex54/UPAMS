<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $invoice->reference }} | Invoice</title>
        @vite(['resources/css/app.css'])
        <style>
            @page { margin: 12mm; size: A5 portrait; }
            @media print {
                body { background: #fff !important; }
                .receipt { border: 0 !important; box-shadow: none !important; }
            }
        </style>
    </head>
    <body class="min-h-screen bg-slate-100 p-4 text-slate-900 sm:p-8">
        <div class="mx-auto mb-4 flex max-w-xl justify-end print:hidden">
            <button type="button" onclick="window.print()" class="cursor-pointer rounded-lg bg-busitema-blue px-5 py-2.5 font-semibold text-white">Print invoice</button>
        </div>

        <main class="receipt mx-auto max-w-xl rounded-xl border border-slate-300 bg-white p-6 shadow-sm sm:p-8">
            <header class="flex items-start justify-between gap-6 border-b border-slate-300 pb-5">
                <div>
                    <p class="text-xs font-bold tracking-[0.16em] text-busitema-blue uppercase">Property Management System</p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-950">Invoice</h1>
                </div>
                <div class="text-right">
                    <p class="font-mono text-sm font-bold text-slate-950">{{ $invoice->reference }}</p>
                    <p class="mt-1 text-xs font-semibold uppercase">{{ $invoice->paymentStatus() }}</p>
                </div>
            </header>

            <section class="grid gap-4 border-b border-slate-300 py-5 text-sm sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Bill to</p>
                    <p class="mt-1 text-lg font-bold text-slate-950">{{ $invoice->beneficiary->full_name_organization }}</p>
                    <p>{{ $invoice->campus->name }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-1 sm:text-right">
                    <dt class="text-slate-500">Issue date</dt>
                    <dd class="font-semibold">{{ $invoice->issue_date->format('d M Y') }}</dd>
                    <dt class="text-slate-500">Due date</dt>
                    <dd class="font-semibold">{{ $invoice->due_date->format('d M Y') }}</dd>
                </dl>
            </section>

            <section class="py-5">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">For</p>
                <p class="mt-1 text-slate-950">{{ $invoice->description }}</p>
            </section>

            <section class="ml-auto max-w-sm border-t border-slate-300 pt-4">
                <div class="flex justify-between gap-6 text-sm"><span>Subtotal</span><strong>UGX {{ number_format($invoice->subtotal, 2) }}</strong></div>
                @if((float) $invoice->tax_amount > 0)
                    <div class="mt-2 flex justify-between gap-6 text-sm"><span>Tax</span><strong>UGX {{ number_format($invoice->tax_amount, 2) }}</strong></div>
                @endif
                <div class="mt-3 flex justify-between gap-6 border-t-2 border-slate-950 pt-3 text-xl text-slate-950"><span class="font-bold">Total</span><strong>UGX {{ number_format($invoice->total_amount, 2) }}</strong></div>
            </section>

            @if($invoice->isDraft())
                <p class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-3 text-center text-sm font-bold text-amber-900">DRAFT - Not yet issued</p>
            @endif
        </main>
    </body>
</html>
