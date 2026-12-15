<?php

namespace App\Http\Requests;

use App\Models\Agreement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAgreementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_active ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $requiredForAgreement = Rule::requiredIf(! $this->isDraft());

        return [
            'intent' => ['required', Rule::in(['draft', 'save'])],
            'agreement_title' => [$requiredForAgreement, 'nullable', 'string', 'max:255'],
            'agreement_type' => [$requiredForAgreement, 'nullable', Rule::in(['Lease', 'Tenancy', 'Asset Allocation', 'Memorandum of Understanding', 'Licence'])],
            'beneficiary_party' => [$requiredForAgreement, 'nullable', 'string', 'max:255'],
            'asset_property' => [$requiredForAgreement, 'nullable', 'string', 'max:255'],
            'commencement_date' => [$requiredForAgreement, 'nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:commencement_date'],
            'consideration_fee' => ['nullable', 'string', 'max:255'],
            'approval_route' => ['nullable', Rule::in(['Head of Unit', 'Management Committee', 'University Secretary', 'University Council'])],
            'renewal_notice_period' => ['nullable', 'string', 'max:100'],
            'agreement_terms' => ['nullable', 'string', 'max:10000'],
            'campus_id' => [$requiredForAgreement, 'nullable', 'integer', Rule::exists('campuses', 'id')],
            'record_status' => [$requiredForAgreement, 'nullable', Rule::in(Agreement::STATUSES)],
            'responsible_unit' => ['nullable', 'string', 'max:255'],
            'record_owner' => ['nullable', 'string', 'max:255'],
            'administrative_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'agreement_title' => 'agreement title',
            'campus_id' => 'campus',
            'record_status' => 'record status',
        ];
    }

    public function isDraft(): bool
    {
        return $this->string('intent')->toString() === 'draft';
    }
}
