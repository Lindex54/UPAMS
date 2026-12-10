<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetAllocationRequest;
use App\Models\AssetAllocation;
use App\Models\Beneficiary;
use App\Models\Campus;
use App\Services\AssetAllocationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetAllocationController extends Controller
{
    public function __construct(private readonly AssetAllocationService $allocationService) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AssetAllocation::class);

        $query = AssetAllocation::query()
            ->with(['beneficiary:id,full_name_organization,reference', 'asset:id,reference,name,asset_category_id', 'asset.category:id,name', 'campus:id,name', 'creator:id,name'])
            ->when($request->string('search')->toString(), function (Builder $query, string $search): void {
                $query->where(fn (Builder $nested): Builder => $nested
                    ->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('beneficiary', fn (Builder $beneficiary): Builder => $beneficiary->where('full_name_organization', 'like', "%{$search}%"))
                    ->orWhereHas('asset', fn (Builder $asset): Builder => $asset->where('name', 'like', "%{$search}%")->orWhere('reference', 'like', "%{$search}%")));
            })
            ->when($request->string('status')->toString(), fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($request->integer('campus_id'), fn (Builder $query, int $campusId): Builder => $query->where('campus_id', $campusId));

        return view('operations.lendings.index', [
            'allocations' => $query->latest('allocated_at')->latest('id')->paginate(15)->withQueryString(),
            'campuses' => Campus::query()->orderBy('name')->get(),
            'summary' => [
                'total' => AssetAllocation::query()->count(),
                'active' => AssetAllocation::query()->where('status', AssetAllocation::STATUS_ACTIVE)->count(),
                'land_acres' => AssetAllocation::query()->where('status', AssetAllocation::STATUS_ACTIVE)->sum('allocated_acres'),
                'due' => AssetAllocation::query()->where('status', AssetAllocation::STATUS_ACTIVE)->whereNotNull('due_at')->whereDate('due_at', '<=', today()->addDays(30))->count(),
            ],
            'canCreate' => Gate::allows('create', AssetAllocation::class),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', AssetAllocation::class);

        $assets = $this->allocationService->availableAssets();

        return view('operations.lendings.create', [
            'campuses' => Campus::query()->orderBy('name')->get(),
            'beneficiaries' => Beneficiary::query()
                ->whereNotIn('record_status', ['Exited', 'Archived'])
                ->orderBy('full_name_organization')
                ->get(['id', 'reference', 'full_name_organization', 'campus_id']),
            'assets' => $assets,
            'assetDetails' => $assets->mapWithKeys(fn ($asset): array => [(string) $asset->id => [
                'campusId' => (string) $asset->campus_id,
                'category' => $asset->category?->name ?? 'Uncategorized',
                'totalAcres' => $asset->total_acres,
                'availableAcres' => $asset->available_acres,
            ]]),
        ]);
    }

    public function store(StoreAssetAllocationRequest $request): RedirectResponse
    {
        $allocation = $this->allocationService->create(
            $request->safe()->except('image'),
            $request->file('image'),
            $request->user(),
        );

        return redirect()->route('operations.lendings.show', $allocation)
            ->with('success', 'The property or asset was allocated successfully.');
    }

    public function show(AssetAllocation $assetAllocation): View
    {
        Gate::authorize('view', $assetAllocation);

        return view('operations.lendings.show', [
            'allocation' => $assetAllocation->load(['beneficiary.campus', 'asset.category', 'asset.type', 'campus', 'creator', 'updater']),
            'canReturn' => Gate::allows('update', $assetAllocation),
        ]);
    }

    public function image(AssetAllocation $assetAllocation): StreamedResponse
    {
        Gate::authorize('view', $assetAllocation);
        abort_unless($assetAllocation->image_path && Storage::disk('local')->exists($assetAllocation->image_path), 404);

        return Storage::disk('local')->response($assetAllocation->image_path);
    }
}
