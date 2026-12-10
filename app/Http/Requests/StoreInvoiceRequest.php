<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Models\Invoice;
use App\Services\PropertyModuleRegistry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInvoiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof Invoice
            ? (bool) $this->user()?->can('update', $invoice)
            : (bool) $this->user()?->can('create', Invoice::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'beneficiary_id' => ['required', 'integer', 'exists:beneficiaries,id'],
            'campus_id' => ['required', 'integer', 'exists:campuses,id'],
            'property_reference' => ['nullable', 'string', 'max:255'],
            'asset_reference' => ['nullable', 'string', 'max:255'],
            'agreement_reference' => ['nullable', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'description' => ['required', 'string', 'max:3000'],
            'subtotal' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'tax_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'status' => ['required', 'in:Draft,Issued'],
        ];

        $invoice = $this->route('invoice');

        if (! $invoice instanceof Invoice || ! $invoice->hasLockedFinancialTerms()) {
            return $rules;
        }

        // Once issued, the financial terms are frozen; only descriptive fields may be corrected.
        foreach (array_keys($rules) as $field) {
            if (! in_array($field, Invoice::EDITABLE_AFTER_ISSUE, true)) {
                $rules[$field] = ['prohibited'];
            }
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.prohibited' => 'This field is locked because the invoice has already been issued.',
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateRegistryReference($validator, 'property_reference', true);
                $this->validateRegistryReference($validator, 'asset_reference', false);
            },
        ];
    }

    private function validateRegistryReference(Validator $validator, string $field, bool $isProperty): void
    {
        $invoice = $this->route('invoice');
        $isLockedInvoice = $invoice instanceof Invoice && $invoice->hasLockedFinancialTerms();

        if ($validator->errors()->has($field) || (! $isLockedInvoice && $validator->errors()->has('campus_id'))) {
            return;
        }

        $reference = $this->string($field)->toString();

        if ($reference === '') {
            return;
        }

        if ($isLockedInvoice && $invoice->{$field} === $reference) {
            return;
        }

        $campusId = $isLockedInvoice ? $invoice->campus_id : $this->integer('campus_id');
        $propertyCategoryNames = app(PropertyModuleRegistry::class)->propertyCategoryNames();
        $recordExists = Asset::query()
            ->where('reference', $reference)
            ->where('campus_id', $campusId)
            ->where('status', 'Active')
            ->where('operational_status', 'Operational')
            ->when(
                $isProperty,
                fn (Builder $query): Builder => $query->whereHas('category', fn (Builder $category): Builder => $category->whereIn('name', $propertyCategoryNames)),
                fn (Builder $query): Builder => $query->whereDoesntHave('category', fn (Builder $category): Builder => $category->whereIn('name', $propertyCategoryNames)),
            )
            ->exists();

        if (! $recordExists) {
            $validator->errors()->add($field, $isProperty
                ? 'Select an available property from the chosen campus.'
                : 'Select an available asset from the chosen campus.');
        }
    }
}
