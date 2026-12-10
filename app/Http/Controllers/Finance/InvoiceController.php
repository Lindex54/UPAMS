<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Asset;
use App\Models\Beneficiary;
use App\Models\Campus;
use App\Models\Invoice;
use App\Services\BillingService;
use App\Services\PropertyModuleRegistry;
use App\Support\CsvExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly PropertyModuleRegistry $propertyRegistry,
    ) {}

    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request);
        $openInvoices = Invoice::query()->withSum('validPayments as payments_sum_amount', 'amount')->whereNotIn('status', ['Paid', 'Cancelled', 'Archived', 'Draft'])->get();

        return view('admin.invoices.index', [
            'invoices' => $query->paginate(15)->withQueryString(),
            'campuses' => Campus::query()->orderBy('name')->get(),
            'summary' => ['count' => Invoice::query()->count(), 'outstanding' => $openInvoices->sum(fn (Invoice $invoice): float => $invoice->balance()), 'overdue' => $openInvoices->filter(fn (Invoice $invoice): bool => $invoice->due_date->lt(today()) && $invoice->balance() > 0)->count()],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Invoice::class);

        return $this->formView(new Invoice);
    }

    public function edit(Invoice $invoice): View
    {
        Gate::authorize('update', $invoice);

        return $this->formView($invoice);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $invoice = $this->billing->saveInvoice($request->validated(), $request->user());

        $message = $invoice->isDraft()
            ? "Draft {$invoice->reference} saved for later."
            : "Invoice {$invoice->reference} created successfully.";

        return redirect()->route('billing.show', $invoice)->with('success', $message);
    }

    public function update(StoreInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $wasDraft = $invoice->isDraft();
        $invoice = $this->billing->saveInvoice($request->validated(), $request->user(), $invoice);

        $message = match (true) {
            $invoice->isDraft() => "Draft {$invoice->reference} saved for later.",
            $wasDraft => "Invoice {$invoice->reference} issued successfully.",
            default => "Invoice {$invoice->reference} details updated successfully.",
        };

        return redirect()->route('billing.show', $invoice)->with('success', $message);
    }

    public function show(Invoice $invoice): View
    {
        $invoiceOptions = Invoice::query()
            ->select(['id', 'reference', 'beneficiary_id', 'status', 'issue_date'])
            ->with('beneficiary:id,full_name_organization')
            ->whereKeyNot($invoice->getKey())
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->limit(99)
            ->get();

        return view('admin.invoices.show', [
            'invoice' => $invoice->load(['beneficiary', 'campus', 'payments.creator', 'creator', 'updater']),
            'invoiceOptions' => $invoiceOptions,
        ]);
    }

    public function printable(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        return view('admin.invoices.print', [
            'invoice' => $invoice->load(['beneficiary', 'campus']),
        ]);
    }

    public function archive(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('close', $invoice);

        $data = $request->validate(['status' => ['required', 'in:Archived,Cancelled'], 'reason' => ['required', 'string', 'min:10', 'max:2000']]);
        $this->billing->closeInvoice($invoice, $data['status'], $data['reason'], $request->user());

        return back()->with('success', "Invoice {$data['status']} successfully.");
    }

    public function export(Request $request): mixed
    {
        $rows = $this->filteredQuery($request)->cursor()->map(fn (Invoice $invoice): array => [$invoice->reference, $invoice->beneficiary->full_name_organization, $invoice->campus->name, $invoice->issue_date->toDateString(), $invoice->due_date->toDateString(), $invoice->total_amount, $invoice->paidAmount(), $invoice->balance(), $invoice->paymentStatus()]);

        return CsvExporter::download('upams-invoices-'.today()->format('Y-m-d').'.csv', ['Reference', 'Beneficiary', 'Campus', 'Issue Date', 'Due Date', 'Total', 'Paid', 'Balance', 'Status'], $rows);
    }

    private function formView(Invoice $invoice): View
    {
        $propertyCategoryNames = $this->propertyRegistry->propertyCategoryNames();
        $availableRecords = Asset::query()
            ->select(['id', 'reference', 'name', 'campus_id', 'asset_category_id'])
            ->with(['campus:id,name', 'category:id,name'])
            ->where('status', 'Active')
            ->where('operational_status', 'Operational')
            ->orderBy('name')
            ->get();

        return view('admin.invoices.form', [
            'invoice' => $invoice,
            'beneficiaries' => Beneficiary::query()->orderBy('full_name_organization')->get(),
            'campuses' => Campus::query()->orderBy('name')->get(),
            'properties' => $availableRecords->filter(
                fn (Asset $asset): bool => in_array($asset->category?->name, $propertyCategoryNames, true),
            ),
            'assets' => $availableRecords->reject(
                fn (Asset $asset): bool => in_array($asset->category?->name, $propertyCategoryNames, true),
            ),
        ]);
    }

    private function filteredQuery(Request $request): Builder
    {
        return Invoice::query()->with(['beneficiary', 'campus', 'creator', 'updater'])->withSum('validPayments as payments_sum_amount', 'amount')
            ->when($request->string('q')->toString(), fn (Builder $query, string $q): Builder => $query->where(fn (Builder $nested): Builder => $nested->where('reference', 'like', "%{$q}%")->orWhereHas('beneficiary', fn (Builder $beneficiary): Builder => $beneficiary->where('full_name_organization', 'like', "%{$q}%"))))
            ->when($request->integer('campus_id'), fn (Builder $query, int $id): Builder => $query->where('campus_id', $id))
            ->when($request->string('status')->toString(), fn (Builder $query, string $status): Builder => $query->where('status', $status))->latest();
    }
}
