<x-mail::message>
# Welcome to UPAMS

Hello {{ $user->first_name ?: $user->name }},

Your University Property and Asset Management System account has been created. Use the secure link below to choose your password.

<x-mail::panel>
Username: **{{ $user->username }}**

Email: **{{ $user->email }}**

Role: **{{ $user->role?->name ?? 'Assigned staff member' }}**

Campus: **{{ $user->campus?->name ?? 'University-wide' }}**
</x-mail::panel>

After setting your password, you can sign in with your username or email address. UPAMS will take you to the dashboard assigned to your role.

<x-mail::button :url="$setupUrl">
Set up your password
</x-mail::button>

This link expires in {{ config('auth.passwords.users.expire') }} minutes and can only be used to set a password once. If you were not expecting this account, contact the UPAMS System Administrator.

Regards,<br>
{{ config('app.name') }}
</x-mail::message>
