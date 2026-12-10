<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBeneficiaryRequest;
use App\Http\Requests\UpdateBeneficiaryRequest;
use App\Models\Beneficiary;
use App\Models\Campus;
use App\Models\County;
use App\Models\District;
use App\Models\Parish;
use App\Models\SubCounty;
use App\Models\Village;
use App\Services\BeneficiaryDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class BeneficiaryController extends Controller
{
    /**
     * Form inputs handled by the document service rather than stored on the beneficiary row.
     */
    private const DOCUMENT_INPUTS = ['photo', 'documents', 'other_documents', 'remove_documents'];

    public function __construct(private readonly BeneficiaryDocumentService $documents) {}

    public function index(Request $request): View
    {
        $summaryQuery = Beneficiary::query();
        $query = Beneficiary::query()->with(['campus:id,name', 'creator:id,name', 'updater:id,name']);

        $query->when($request->string('search')->toString(), function (Builder $query, string $search): void {
            $query->where(fn (Builder $nested): Builder => $nested
                ->where('reference', 'like', "%{$search}%")
                ->orWhere('full_name_organization', 'like', "%{$search}%")
                ->orWhere('company_name', 'like', "%{$search}%")
                ->orWhere('contact_person', 'like', "%{$search}%")
                ->orWhere('telephone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('registration_number', 'like', "%{$search}%")
                ->orWhere('tin', 'like', "%{$search}%")
                ->orWhere('current_property_allocation', 'like', "%{$search}%"));
        });
        $query->when($request->integer('campus_id'), fn (Builder $query, int $campusId): Builder => $query->where('campus_id', $campusId));
        $query->when($request->string('category')->toString(), fn (Builder $query, string $category): Builder => $query->where('category', $category));
        $query->when($request->string('status')->toString(), fn (Builder $query, string $status): Builder => $query->where('record_status', $status));

        $records = $query->latest()->orderByDesc('id')->paginate(15)->withQueryString();
        $records->through(fn (Beneficiary $beneficiary): array => $this->present($beneficiary));

        return view('operations.page', [
            'module' => 'beneficiaries',
            'page' => 'index',
            'liveRecords' => $records,
            'liveSummary' => [
                ['Profiles', (string) (clone $summaryQuery)->count(), 'All tenant and beneficiary records'],
                ['Active', (string) (clone $summaryQuery)->where('record_status', 'Active')->count(), 'Current beneficiary profiles'],
                ['In Arrears', (string) (clone $summaryQuery)->where('record_status', 'In Arrears')->count(), 'Require financial follow-up'],
                ['Pending Verification', (string) (clone $summaryQuery)->where('record_status', 'Pending Verification')->count(), 'Identity or document checks'],
            ],
            'liveFilterOptions' => (clone $summaryQuery)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->all(),
            'liveStatusOptions' => (clone $summaryQuery)->whereNotNull('record_status')->distinct()->orderBy('record_status')->pluck('record_status')->all(),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('operations.page', [
            'module' => 'beneficiaries',
            'page' => 'create',
            'beneficiary' => null,
            ...$this->formReferenceData(),
        ]);
    }

    public function store(StoreBeneficiaryRequest $request): RedirectResponse
    {
        $attributes = $request->safe()->except(self::DOCUMENT_INPUTS);

        $storedPhotoPath = $this->storePhoto($request->file('photo'));
        $stagedDocuments = $this->stageDocuments($request);

        if ($storedPhotoPath !== null) {
            $attributes['photo_path'] = $storedPhotoPath;
        }

        $attributes['created_by'] = $request->user()?->id;
        $attributes['updated_by'] = $request->user()?->id;

        try {
            $beneficiary = DB::transaction(function () use ($attributes, $stagedDocuments, $request): Beneficiary {
                $beneficiary = Beneficiary::create($attributes);
                $beneficiary->update([
                    'reference' => 'BEN-'.str_pad((string) $beneficiary->id, 6, '0', STR_PAD_LEFT),
                ]);
                $this->documents->attach($beneficiary, $stagedDocuments, [], $request->user());

                return $beneficiary;
            });
        } catch (Throwable $exception) {
            // Avoid leaving orphaned private files when the database transaction fails.
            if ($storedPhotoPath !== null) {
                Storage::disk('local')->delete($storedPhotoPath);
            }

            $this->documents->discard($stagedDocuments);

            throw $exception;
        }

        return redirect()
            ->route('operations.beneficiaries.edit', $beneficiary->reference)
            ->with('status', 'Beneficiary profile created successfully.');
    }

    public function edit(string $record): View
    {
        $beneficiary = Beneficiary::query()
            ->with(['campus:id,name', 'creator:id,name', 'updater:id,name', 'documents'])
            ->where('reference', $record)
            ->when(ctype_digit($record), fn ($query) => $query->orWhereKey((int) $record))
            ->first();

        return view('operations.page', [
            'module' => 'beneficiaries',
            'page' => 'edit',
            'beneficiary' => $beneficiary,
            'beneficiaryPhotoUrl' => $this->photoUrl($beneficiary),
            ...$this->formReferenceData($beneficiary),
        ]);
    }

    public function show(string $record): View
    {
        $beneficiary = Beneficiary::query()
            ->with(['campus:id,name', 'creator:id,name', 'updater:id,name'])
            ->where('reference', $record)
            ->when(ctype_digit($record), fn (Builder $query): Builder => $query->orWhereKey((int) $record))
            ->firstOrFail();

        return view('operations.page', [
            'module' => 'beneficiaries',
            'page' => 'show',
            'beneficiary' => $beneficiary,
            'liveRecord' => $this->present($beneficiary),
            'liveDetailSections' => [
                ['Profile & contact', [
                    ['Category', $beneficiary->category],
                    ['Contact Person', $beneficiary->contact_person ?: 'Not recorded'],
                    ['Telephone', $beneficiary->telephone],
                    ['Email', $beneficiary->email ?: 'Not recorded'],
                    ['Company', $beneficiary->company_name ?: 'Not applicable'],
                ]],
                ['Allocation & agreement', [
                    ['Current Property / Allocation', $beneficiary->current_property_allocation ?: 'No current allocation'],
                    ['Agreement Reference', $beneficiary->agreement_reference ?: 'Not recorded'],
                    ['Billing Cycle', $beneficiary->billing_cycle ?: 'Not applicable'],
                    ['Opening Balance', 'UGX '.number_format((float) ($beneficiary->opening_balance ?? 0), 2)],
                    ['Responsible Unit', $beneficiary->responsible_unit ?: 'Not recorded'],
                ]],
                ['Administration', [
                    ['Campus', $beneficiary->campus?->name ?? 'Not assigned'],
                    ['Record Status', $beneficiary->record_status],
                    ['Record Owner', $beneficiary->record_owner ?: 'Not recorded'],
                    ['Reference', $beneficiary->reference ?? (string) $beneficiary->id],
                    ['Administrative Notes', $beneficiary->administrative_notes ?: 'None'],
                ]],
            ],
            'liveBeneficiary' => true,
        ]);
    }

    public function update(UpdateBeneficiaryRequest $request, Beneficiary $beneficiary): RedirectResponse
    {
        $attributes = $request->safe()->except(self::DOCUMENT_INPUTS);

        if (blank($attributes['nin'] ?? null)) {
            unset($attributes['nin'], $attributes['nin_hash']);
        }

        $previousPhotoPath = $beneficiary->photo_path;
        $storedPhotoPath = $this->storePhoto($request->file('photo'));
        $stagedDocuments = $this->stageDocuments($request);

        if ($storedPhotoPath !== null) {
            $attributes['photo_path'] = $storedPhotoPath;
        }

        $attributes['updated_by'] = $request->user()?->id;

        try {
            $obsoleteDocumentPaths = DB::transaction(function () use ($beneficiary, $attributes, $stagedDocuments, $request): array {
                $beneficiary->update($attributes);

                return $this->documents->attach($beneficiary, $stagedDocuments, $request->validated('remove_documents', []), $request->user());
            });
        } catch (Throwable $exception) {
            // Preserve the current files and remove only the uncommitted replacements.
            if ($storedPhotoPath !== null) {
                Storage::disk('local')->delete($storedPhotoPath);
            }

            $this->documents->discard($stagedDocuments);

            throw $exception;
        }

        $this->documents->purge($obsoleteDocumentPaths);

        if ($storedPhotoPath !== null && $previousPhotoPath !== null) {
            Storage::disk('local')->delete($previousPhotoPath);
        }

        return redirect()
            ->route('operations.beneficiaries.edit', $beneficiary->reference)
            ->with('status', 'Beneficiary profile updated successfully.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function stageDocuments(StoreBeneficiaryRequest $request): array
    {
        return $this->documents->stage(
            $request->file('documents', []),
            collect($request->input('other_documents', []))
                ->map(fn (array $document, int|string $index): array => [
                    'name' => $document['name'] ?? null,
                    'file' => $request->file("other_documents.{$index}.file"),
                ])
                ->all(),
        );
    }

    /**
     * Store an uploaded beneficiary photo on the private local disk.
     */
    private function storePhoto(?UploadedFile $photo): ?string
    {
        if ($photo === null) {
            return null;
        }

        $storedPhotoPath = $photo->store('beneficiaries/photos', 'local');

        if ($storedPhotoPath === false) {
            throw new RuntimeException('The beneficiary photo could not be stored.');
        }

        return $storedPhotoPath;
    }

    /**
     * Generate a short-lived URL without making the stored personal photo public.
     */
    private function photoUrl(?Beneficiary $beneficiary): ?string
    {
        $photoPath = $beneficiary?->photo_path;

        if ($photoPath === null || ! Storage::disk('local')->exists($photoPath)) {
            return null;
        }

        return Storage::disk('local')->temporaryUrl($photoPath, now()->addMinutes(15));
    }

    /**
     * @return array{
     *     campuses: Collection<int, Campus>,
     *     districts: Collection<int, District>,
     *     counties: Collection<int, County>,
     *     subCounties: Collection<int, SubCounty>,
     *     parishes: Collection<int, Parish>,
     *     villages: Collection<int, Village>
     * }
     */
    private function formReferenceData(?Beneficiary $beneficiary = null): array
    {
        $districtId = old('district_id', $beneficiary?->district_id);
        $countyId = old('county_id', $beneficiary?->county_id);
        $subCountyId = old('sub_county_id', $beneficiary?->sub_county_id);
        $parishId = old('parish_id', $beneficiary?->parish_id);

        return [
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
            'districts' => District::query()->active()->orderBy('name')->get(['id', 'name', 'code']),
            'counties' => County::query()->active()->where('district_id', $districtId)->orderBy('name')->get(['id', 'name', 'code']),
            'subCounties' => SubCounty::query()->active()->where('county_id', $countyId)->orderBy('name')->get(['id', 'name', 'code']),
            'parishes' => Parish::query()->active()->where('sub_county_id', $subCountyId)->orderBy('name')->get(['id', 'name', 'code']),
            'villages' => Village::query()->active()->where('parish_id', $parishId)->orderBy('name')->get(['id', 'name', 'code']),
        ];
    }

    /** @return array<string, mixed> */
    private function present(Beneficiary $beneficiary): array
    {
        $allocation = $beneficiary->current_property_allocation ?: 'No current allocation';
        $balance = 'UGX '.number_format((float) ($beneficiary->opening_balance ?? 0), 2).' opening balance';

        return [
            'reference' => $beneficiary->reference ?? (string) $beneficiary->id,
            'name' => $beneficiary->full_name_organization,
            'campus' => $beneficiary->campus?->name ?? 'Not assigned',
            'primary' => $beneficiary->category.' · '.$beneficiary->telephone,
            'secondary' => $allocation.' · '.$balance,
            'status' => $beneficiary->record_status,
            'statusClass' => $this->statusClass($beneficiary->record_status),
            'createdBy' => $beneficiary->creator?->name ?? 'System',
            'createdAt' => $beneficiary->created_at?->format('d M Y, H:i') ?? 'Not recorded',
            'updatedBy' => $beneficiary->updater?->name ?? 'System',
            'updatedAt' => $beneficiary->updated_at?->format('d M Y, H:i') ?? 'Not recorded',
        ];
    }

    private function statusClass(string $status): string
    {
        return match ($status) {
            'Active' => 'bg-emerald-50 text-emerald-700',
            'In Arrears', 'Suspended' => 'bg-red-50 text-red-700',
            'Pending Verification' => 'bg-amber-50 text-amber-700',
            'Exited', 'Archived' => 'bg-slate-100 text-slate-700',
            default => 'bg-blue-50 text-busitema-blue',
        };
    }
}
