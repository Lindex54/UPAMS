@extends('layouts.app')

@section('title', 'Create Lending Record | Property Management')
@section('page-heading', 'Create Lending Record')
@section('portal-label', 'Campus Operations')

@section('content')
    @php($field = 'mt-2 w-full rounded-lg border border-border bg-transparent px-3 py-3 text-sm focus:border-busitema-blue focus:ring-busitema-blue')

    <form
        method="POST"
        action="{{ route('operations.lendings.store') }}"
        enctype="multipart/form-data"
        class="mx-auto max-w-5xl space-y-6"
        x-data="{
            campusId: @js((string) old('campus_id')),
            beneficiaryId: @js((string) old('beneficiary_id')),
            assetId: @js((string) old('asset_id')),
            beneficiaryOptions: @js($beneficiaryOptions),
            assetOptions: @js($assetOptions),
            imagePreview: null,
            get filteredBeneficiaries() { return this.campusId ? this.beneficiaryOptions.filter((option) => option.campusId === this.campusId) : [] },
            get filteredAssets() { return this.campusId ? this.assetOptions.filter((option) => option.campusId === this.campusId) : [] },
            get selectedAsset() { return this.assetOptions.find((option) => option.id === this.assetId) ?? null },
            get isLand() { return this.selectedAsset?.totalAcres !== null && this.selectedAsset?.totalAcres !== undefined },
            campusChanged() {
                this.beneficiaryId = '';
                this.assetId = '';
            },
            previewImage(event) {
                const file = event.target.files[0];
                if (! file) { this.imagePreview = null; return; }
                const reader = new FileReader();
                reader.onload = (loadEvent) => this.imagePreview = loadEvent.target.result;
                reader.readAsDataURL(file);
            }
        }"
    >
        @csrf

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-bold">Please correct the highlighted information.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="rounded-2xl border border-border bg-white p-6 shadow-sm dark:bg-slate-900">
            <div class="border-b border-border pb-5">
                <p class="text-xs font-semibold tracking-[0.14em] text-busitema-blue uppercase">Beneficiary and record</p>
                <h2 class="mt-2 text-xl font-bold text-heading">Choose what is being lent</h2>
                <p class="mt-2 text-sm text-body-text">Every active property or asset in the selected campus can be allocated, including land, buildings, vehicles, equipment, and ICT items.</p>
            </div>

            <div class="mt-6 grid gap-5 md:grid-cols-2">
                <label class="text-sm font-semibold text-heading">Campus *
                    <select name="campus_id" class="{{ $field }}" x-model="campusId" @change="campusChanged" required>
                        <option value="">Select campus</option>
                        @foreach ($campuses as $campus)<option value="{{ $campus->id }}">{{ $campus->name }}</option>@endforeach
                    </select>
                </label>

                <label class="text-sm font-semibold text-heading">Beneficiary *
                    <select name="beneficiary_id" class="{{ $field }}" x-model="beneficiaryId" :disabled="! campusId" required>
                        <option value="" x-text="campusId ? 'Select beneficiary' : 'Select a campus first'"></option>
                        <template x-for="option in filteredBeneficiaries" :key="option.id">
                            <option :value="option.id" x-text="option.label"></option>
                        </template>
                        <template x-if="campusId && filteredBeneficiaries.length === 0">
                            <option value="" disabled>No active beneficiaries found for this campus</option>
                        </template>
                    </select>
                </label>

                <label class="text-sm font-semibold text-heading md:col-span-2">Property or asset *
                    <select name="asset_id" class="{{ $field }}" x-model="assetId" :disabled="! campusId" required>
                        <option value="" x-text="campusId ? 'Select an available property or asset' : 'Select a campus first'"></option>
                        <template x-for="option in filteredAssets" :key="option.id">
                            <option :value="option.id" x-text="option.label"></option>
                        </template>
                        <template x-if="campusId && filteredAssets.length === 0">
                            <option value="" disabled>No available properties or assets found for this campus</option>
                        </template>
                    </select>
                </label>

                <div x-cloak x-show="isLand" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 md:col-span-2 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100">
                    <p class="font-bold">Land acreage available</p>
                    <p class="mt-1"><span x-text="Number(selectedAsset?.availableAcres ?? 0).toLocaleString(undefined, { maximumFractionDigits: 4 })"></span> acres remain from <span x-text="Number(selectedAsset?.totalAcres ?? 0).toLocaleString(undefined, { maximumFractionDigits: 4 })"></span> total acres.</p>
                </div>

                <label x-cloak x-show="isLand" class="text-sm font-semibold text-heading">Acres to allocate *
                    <input type="number" name="allocated_acres" value="{{ old('allocated_acres') }}" min="0.0001" step="0.0001" :max="selectedAsset?.availableAcres" class="{{ $field }}" :required="isLand">
                </label>

                <label class="text-sm font-semibold text-heading">Allocation date *<input type="date" name="allocated_at" value="{{ old('allocated_at', today()->toDateString()) }}" class="{{ $field }}" required></label>
                <label class="text-sm font-semibold text-heading">Expected return / end date<input type="date" name="due_at" value="{{ old('due_at') }}" class="{{ $field }}"></label>
                <label class="text-sm font-semibold text-heading md:col-span-2">Purpose *<textarea name="purpose" rows="3" class="{{ $field }}" placeholder="Explain why this property or asset is being allocated" required>{{ old('purpose') }}</textarea></label>
                <label class="text-sm font-semibold text-heading md:col-span-2">Terms and conditions<textarea name="terms" rows="4" class="{{ $field }}" placeholder="Usage conditions, restrictions, maintenance responsibility, or return requirements">{{ old('terms') }}</textarea></label>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-white p-6 shadow-sm dark:bg-slate-900">
            <p class="text-xs font-semibold tracking-[0.14em] text-busitema-blue uppercase">Allocation evidence</p>
            <h2 class="mt-2 text-xl font-bold text-heading">Capture or upload an image</h2>
            <p class="mt-2 text-sm text-body-text">On a phone, use the camera to capture the allocated area or item. You can also choose an existing JPG, PNG, or WebP image up to 5 MB.</p>
            <div class="mt-5 grid gap-5 md:grid-cols-[1fr_16rem] md:items-start">
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" capture="environment" class="w-full rounded-xl border border-dashed border-border bg-light-background p-4 text-sm dark:bg-slate-800" @change="previewImage($event)">
                <div class="flex aspect-video items-center justify-center overflow-hidden rounded-xl border border-border bg-light-background dark:bg-slate-800">
                    <img x-cloak x-show="imagePreview" :src="imagePreview" class="h-full w-full object-cover" alt="Selected allocation preview">
                    <p x-show="! imagePreview" class="px-4 text-center text-sm text-body-text">Image preview</p>
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('operations.lendings.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-border px-5 text-sm font-semibold text-heading">Cancel</a>
            <button class="inline-flex min-h-11 items-center rounded-lg bg-busitema-gold px-5 text-sm font-bold text-slate-950">Save lending record</button>
        </div>
    </form>
@endsection
