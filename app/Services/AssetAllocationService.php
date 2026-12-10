<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAllocation;
use App\Models\Beneficiary;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AssetAllocationService
{
    /** @return Collection<int, Asset> */
    public function availableAssets(): Collection
    {
        return Asset::query()
            ->with(['campus:id,name', 'category:id,name', 'type:id,name'])
            ->withCount('activeAllocations')
            ->withSum('activeAllocations as active_allocated_acres', 'allocated_acres')
            ->where('status', 'Active')
            ->where('operational_status', 'Operational')
            ->orderBy('name')
            ->get()
            ->each(function (Asset $asset): void {
                $totalAcres = $asset->totalLandAcres();
                $asset->setAttribute('total_acres', $totalAcres);
                $asset->setAttribute('available_acres', $totalAcres === null
                    ? null
                    : max(0, $totalAcres - (float) ($asset->active_allocated_acres ?? 0)));
            })
            ->filter(fn (Asset $asset): bool => $asset->total_acres === null
                ? $asset->active_allocations_count === 0
                : $asset->available_acres > 0)
            ->values();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, ?UploadedFile $image, User $user): AssetAllocation
    {
        $imagePath = $image?->store('asset-allocation-images', 'local');

        try {
            return DB::transaction(function () use ($data, $imagePath, $user): AssetAllocation {
                $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);
                $beneficiary = Beneficiary::query()->findOrFail($data['beneficiary_id']);

                $this->ensureAvailable($asset, $beneficiary, $data['allocated_acres'] ?? null);

                return AssetAllocation::query()->create([
                    'reference' => 'LEND-'.today()->format('Y').'-'.Str::upper(Str::random(8)),
                    'beneficiary_id' => $beneficiary->id,
                    'asset_id' => $asset->id,
                    'campus_id' => $asset->campus_id,
                    'allocated_acres' => $asset->totalLandAcres() === null ? null : $data['allocated_acres'],
                    'allocated_at' => $data['allocated_at'],
                    'due_at' => $data['due_at'] ?? null,
                    'status' => AssetAllocation::STATUS_ACTIVE,
                    'purpose' => $data['purpose'],
                    'terms' => $data['terms'] ?? null,
                    'image_path' => $imagePath,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
            });
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('local')->delete($imagePath);
            }

            throw $exception;
        }
    }

    public function markReturned(AssetAllocation $allocation, string $returnedAt, User $user): AssetAllocation
    {
        return DB::transaction(function () use ($allocation, $returnedAt, $user): AssetAllocation {
            $lockedAllocation = AssetAllocation::query()->lockForUpdate()->findOrFail($allocation->id);

            if (! $lockedAllocation->isActive()) {
                throw ValidationException::withMessages(['status' => 'Only an active lending record can be marked as returned.']);
            }

            $lockedAllocation->update([
                'status' => AssetAllocation::STATUS_RETURNED,
                'returned_at' => $returnedAt,
                'updated_by' => $user->id,
            ]);

            return $lockedAllocation;
        });
    }

    private function ensureAvailable(Asset $asset, Beneficiary $beneficiary, mixed $requestedAcres): void
    {
        if ($asset->campus_id === null || $beneficiary->campus_id !== $asset->campus_id) {
            throw ValidationException::withMessages(['beneficiary_id' => 'The beneficiary and selected record must belong to the same campus.']);
        }

        if ($asset->status !== 'Active' || $asset->operational_status !== 'Operational') {
            throw ValidationException::withMessages(['asset_id' => 'The selected record is not currently available for lending.']);
        }

        $activeAllocations = AssetAllocation::query()
            ->where('asset_id', $asset->id)
            ->where('status', AssetAllocation::STATUS_ACTIVE);
        $totalAcres = $asset->totalLandAcres();

        if ($totalAcres === null) {
            if ((clone $activeAllocations)->exists()) {
                throw ValidationException::withMessages(['asset_id' => 'This asset or property is already allocated.']);
            }

            return;
        }

        $acres = (float) $requestedAcres;
        $availableAcres = max(0, $totalAcres - (float) (clone $activeAllocations)->sum('allocated_acres'));

        if ($acres <= 0 || $acres > $availableAcres) {
            throw ValidationException::withMessages([
                'allocated_acres' => 'Enter an acreage not greater than '.number_format($availableAcres, 4).' available acres.',
            ]);
        }
    }
}
