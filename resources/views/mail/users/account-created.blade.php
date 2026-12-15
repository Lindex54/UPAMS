<x-mail::message>
# Welcome to UPAMS

Hello {{ $user->first_name ?: $user->name }},

Your University Property and Asset Management System account has been created. Use the details below to sign in.

<x-mail::panel>
Username: **{{ $user->username }}**

Email: **{{ $user->email }}**

Initial password: **{{ $initialPassword }}**

Role: **{{ $user->role?->name ?? 'Assigned staff member' }}**

Campus: **{{ $user->campus?->name ?? 'University-wide' }}**
</x-mail::panel>

After signing in, UPAMS will take you to the dashboard assigned to your role.

<x-mail::button :url="$loginUrl">
Sign in to UPAMS
</x-mail::button>

Keep these credentials private. If you were not expecting this account, contact the UPAMS System Administrator.

Regards,<br>
{{ config('app.name') }}
</x-mail::message>
