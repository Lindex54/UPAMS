<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Models\AssetAllocation;
use App\Models\Beneficiary;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAssetAllocationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', AssetAllocation::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'beneficiary_id' => ['required', 'integer', 'exists:beneficiaries,id'],
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'campus_id' => ['required', 'integer', 'exists:campuses,id'],
            'allocated_acres' => ['nullable', 'numeric', 'gt:0', 'max:99999999.9999'],
            'allocated_at' => ['required', 'date'],
            'due_at' => ['nullable', 'date', 'after_or_equal:allocated_at'],
            'purpose' => ['required', 'string', 'max:1000'],
            'terms' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['beneficiary_id', 'asset_id', 'campus_id', 'allocated_acres'])) {
                    return;
                }

                $asset = Asset::query()->find($this->integer('asset_id'));
                $beneficiary = Beneficiary::query()->find($this->integer('beneficiary_id'));

                if (! $asset) {
                    $validator->errors()->add('asset_id', 'Select an available asset or property.');

                    return;
                }

                if (! $beneficiary) {
                    $validator->errors()->add('beneficiary_id', 'Select an available beneficiary.');

                    return;
                }

                if ($asset->campus_id !== $this->integer('campus_id') || $beneficiary->campus_id !== $asset->campus_id) {
                    $validator->errors()->add('beneficiary_id', 'The beneficiary and selected record must belong to the same campus.');
                }

                if ($asset->status !== 'Active' || $asset->operational_status !== 'Operational') {
                    $validator->errors()->add('asset_id', 'The selected record is not currently available for lending.');
                }

                $totalAcres = $asset->totalLandAcres();

                if ($totalAcres !== null && ! $this->filled('allocated_acres')) {
                    $validator->errors()->add('allocated_acres', 'Enter the number of acres to allocate.');
                }

                if ($totalAcres === null && $this->filled('allocated_acres')) {
                    $validator->errors()->add('allocated_acres', 'Acreage can only be entered for a land record.');
                }
            },
        ];
    }
}
