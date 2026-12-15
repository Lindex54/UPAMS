<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAgreementRequest;
use App\Models\Agreement;
use App\Models\Campus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgreementController extends Controller
{
    public function index(Request $request): View
    {
        $summaryQuery = Agreement::query();
        $query = Agreement::query()->with(['campus:id,name', 'creator:id,name', 'updater:id,name']);

        $query->when($request->string('search')->toString(), function (Builder $query, string $search): void {
            $query->where(fn (Builder $nested): Builder => $nested
                ->where('reference', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('beneficiary_party', 'like', "%{$search}%")
                ->orWhere('asset_property', 'like', "%{$search}%"));
        });
        $query->when($request->integer('campus_id'), fn (Builder $query, int $campusId): Builder => $query->where('campus_id', $campusId));
        $query->when($request->string('category')->toString(), fn (Builder $query, string $type): Builder => $query->where('agreement_type', $type));
        $query->when($request->string('status')->toString(), fn (Builder $query, string $status): Builder => $query->where('status', $status));

        $records = $query->latest()->paginate(15)->withQueryString();
        $records->through(fn (Agreement $agreement): array => $this->present($agreement));

        return view('operations.page', [
            'module' => 'agreements',
            'page' => 'index',
            'liveRecords' => $records,
            'liveSummary' => [
                ['Total Agreements', (string) (clone $summaryQuery)->count(), 'University-wide register'],
                ['Active', (string) (clone $summaryQuery)->where('status', 'Active')->count(), 'Currently in force'],
                ['Awaiting Approval', (string) (clone $summaryQuery)->where('status', 'Awaiting Approval')->count(), 'Require administrator action'],
                ['Renewal Due', (string) (clone $summaryQuery)->where('status', 'Renewal Due')->count(), 'Require renewal follow-up'],
            ],
            'liveFilterOptions' => ['Lease', 'Tenancy', 'Asset Allocation', 'Memorandum of Understanding', 'Licence'],
            'liveStatusOptions' => Agreement::STATUSES,
            'campuses' => $this->campuses($request),
        ]);
    }

    public function create(Request $request): View
    {
        return view('operations.page', [
            'module' => 'agreements',
            'page' => 'create',
            'agreement' => null,
            'campuses' => $this->campuses($request),
        ]);
    }

    public function store(SaveAgreementRequest $request): RedirectResponse
    {
        $agreement = Agreement::query()->create($this->attributes($request) + [
            'reference' => 'AGR-'.today()->format('Y').'-'.str()->upper(str()->random(8)),
            'created_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('operations.agreements.edit', $agreement)
            ->with('status', $agreement->status === Agreement::STATUS_DRAFT
                ? "Draft {$agreement->reference} saved for later."
                : "Agreement {$agreement->reference} created successfully.");
    }

    public function show(Agreement $record): View
    {
        $agreement = $record;
        $agreement->load(['campus:id,name', 'creator:id,name', 'updater:id,name']);

        return view('operations.page', [
            'module' => 'agreements',
            'page' => 'show',
            'agreement' => $agreement,
            'liveRecord' => $this->present($agreement),
            'liveDetailSections' => $this->detailSections($agreement),
        ]);
    }

    public function edit(Request $request, Agreement $record): View
    {
        $agreement = $record;
        $agreement->load(['campus:id,name', 'creator:id,name', 'updater:id,name']);

        return view('operations.page', [
            'module' => 'agreements',
            'page' => 'edit',
            'agreement' => $agreement,
            'liveRecord' => $this->present($agreement),
            'campuses' => $this->campuses($request),
        ]);
    }

    public function update(SaveAgreementRequest $request, Agreement $record): RedirectResponse
    {
        $agreement = $record;
        $agreement->update($this->attributes($request));

        return redirect()
            ->route('operations.agreements.edit', $agreement)
            ->with('status', $agreement->status === Agreement::STATUS_DRAFT
                ? "Draft {$agreement->reference} saved for later."
                : "Agreement {$agreement->reference} updated successfully.");
    }

    /** @return array<string, mixed> */
    private function attributes(SaveAgreementRequest $request): array
    {
        $data = $request->validated();
        $user = $request->user();

        return [
            'title' => filled($data['agreement_title'] ?? null) ? $data['agreement_title'] : 'Untitled draft',
            'agreement_type' => $data['agreement_type'] ?? null,
            'beneficiary_party' => $data['beneficiary_party'] ?? null,
            'asset_property' => $data['asset_property'] ?? null,
            'starts_at' => $data['commencement_date'] ?? null,
            'expires_at' => $data['expiry_date'] ?? null,
            'consideration_fee' => $data['consideration_fee'] ?? null,
            'approval_route' => $data['approval_route'] ?? null,
            'renewal_notice_period' => $data['renewal_notice_period'] ?? null,
            'agreement_terms' => $data['agreement_terms'] ?? null,
            'campus_id' => $user?->isCampusScoped() ? $user->campus_id : ($data['campus_id'] ?? null),
            'org_unit_id' => $user?->isCampusScoped() ? $user->org_unit_id : null,
            'status' => $request->isDraft() ? Agreement::STATUS_DRAFT : $data['record_status'],
            'responsible_unit' => $data['responsible_unit'] ?? null,
            'record_owner' => $data['record_owner'] ?? null,
            'administrative_notes' => $data['administrative_notes'] ?? null,
            'updated_by' => $user?->id,
        ];
    }

    /** @return array<int, array{string, array<int, array{string, string}>}> */
    private function detailSections(Agreement $agreement): array
    {
        return [
            ['Agreement & allocation', [
                ['Agreement Type', $agreement->agreement_type ?: 'Not recorded'],
                ['Beneficiary / Party', $agreement->beneficiary_party ?: 'Not recorded'],
                ['Asset / Property', $agreement->asset_property ?: 'Not recorded'],
                ['Agreement Term', ($agreement->starts_at?->format('d M Y') ?? 'Not set').' – '.($agreement->expires_at?->format('d M Y') ?? 'Open-ended')],
                ['Consideration', $agreement->consideration_fee ?: 'Not recorded'],
                ['Approval Route', $agreement->approval_route ?: 'Not recorded'],
            ]],
            ['Renewal & termination', [
                ['Status', $agreement->status],
                ['Responsible Unit', $agreement->responsible_unit ?: 'Not recorded'],
                ['Record Owner', $agreement->record_owner ?: 'Not recorded'],
                ['Renewal Notice Period', $agreement->renewal_notice_period ?: 'Not recorded'],
                ['Administrative Notes', $agreement->administrative_notes ?: 'None'],
            ]],
        ];
    }

    /** @return array<string, string> */
    private function present(Agreement $agreement): array
    {
        $term = ($agreement->starts_at?->format('d M Y') ?? 'Start not set').' – '.($agreement->expires_at?->format('d M Y') ?? 'Open-ended');

        return [
            'reference' => $agreement->reference,
            'name' => $agreement->title,
            'campus' => $agreement->campus?->name ?? 'Not assigned',
            'primary' => ($agreement->agreement_type ?: 'Type not set').' · '.($agreement->beneficiary_party ?: 'Party not set'),
            'secondary' => ($agreement->asset_property ?: 'Property not set').' · '.$term,
            'status' => $agreement->status,
            'statusClass' => $this->statusClass($agreement->status),
            'createdBy' => $agreement->creator?->name ?? 'System',
            'createdAt' => $agreement->created_at?->format('d M Y, H:i') ?? 'Not recorded',
            'updatedBy' => $agreement->updater?->name ?? 'System',
            'updatedAt' => $agreement->updated_at?->format('d M Y, H:i') ?? 'Not recorded',
        ];
    }

    private function statusClass(string $status): string
    {
        return match ($status) {
            'Active' => 'bg-emerald-50 text-emerald-700',
            'Awaiting Approval' => 'bg-amber-50 text-amber-700',
            'Renewal Due' => 'bg-orange-50 text-orange-700',
            'Terminated' => 'bg-red-50 text-red-700',
            default => 'bg-slate-100 text-slate-700',
        };
    }

    private function campuses(Request $request): Collection
    {
        $user = $request->user();

        return Campus::query()
            ->when($user?->isCampusScoped(), fn (Builder $query): Builder => $query->whereKey($user?->campus_id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
