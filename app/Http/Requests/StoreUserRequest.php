<?php

namespace App\Http\Requests;

use App\Models\Campus;
use App\Models\OrgUnit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->is_active === true
            && $this->user()?->role?->name === 'System Administrator';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9][a-z0-9._-]*$/',
                Rule::unique(User::class),
            ],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'telephone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{7,30}$/'],
            'position' => ['nullable', 'string', 'max:255'],
            'campus_id' => ['required', 'integer', Rule::exists(Campus::class, 'id')],
            'org_unit_id' => ['required', 'integer', Rule::exists(OrgUnit::class, 'id')],
            'role_id' => ['required', 'integer', Rule::exists(Role::class, 'id')],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->letters()->mixedCase()->numbers()->symbols(),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => Str::lower(trim($this->string('username')->toString())),
            'email' => Str::lower(trim($this->string('email')->toString())),
            'telephone' => trim($this->string('telephone')->toString()),
        ]);
    }
}
