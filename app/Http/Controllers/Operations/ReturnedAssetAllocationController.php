<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AssetAllocation;
use App\Services\AssetAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReturnedAssetAllocationController extends Controller
{
    public function __construct(private readonly AssetAllocationService $allocationService) {}

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, AssetAllocation $assetAllocation): RedirectResponse
    {
        Gate::authorize('update', $assetAllocation);
        $validated = $request->validate([
            'returned_at' => ['required', 'date', 'after_or_equal:'.$assetAllocation->allocated_at->toDateString(), 'before_or_equal:today'],
        ]);

        $this->allocationService->markReturned($assetAllocation, $validated['returned_at'], $request->user());

        return back()->with('success', 'The lending record was marked as returned.');
    }
}
