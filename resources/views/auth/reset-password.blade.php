@extends('layouts.guest')

@section('title', 'Choose a new password | Property Management')

@section('content')
    <main class="flex min-h-dvh items-center justify-center bg-light-background px-5 py-10 sm:px-8">
        <section class="w-full max-w-md rounded-2xl border border-border bg-white p-6 shadow-[0_18px_55px_rgba(0,31,63,0.08)] sm:p-9">
            <img class="h-auto w-full max-w-56" src="{{ asset('images/busitema-logo.png') }}" alt="Busitema University">

            <div class="mt-8">
                <p class="text-sm font-semibold tracking-[0.14em] text-busitema-blue uppercase">Account recovery</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-heading">Choose a new password</h1>
                <p class="mt-3 text-sm leading-6 text-body-text">Set a strong password for your UPAMS account. The reset link can only be used once.</p>
            </div>

            @if ($errors->any())
                <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    Please check the highlighted details and try again.
                </div>
            @endif

            <form class="mt-7 flex flex-col gap-6" method="POST" action="{{ route('password.update') }}">
                @csrf
                <input name="token" type="hidden" value="{{ $token }}">

                <div>
                    <label class="mb-2 block text-sm font-semibold text-heading" for="email">Account email address</label>
                    <input
                        class="block w-full rounded-lg border bg-white px-4 py-3 text-base text-heading outline-none transition focus:border-busitema-blue focus:ring-3 focus:ring-busitema-blue/15 @error('email') border-red-400 @else border-border @enderror"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $email) }}"
                        autocomplete="email"
                        inputmode="email"
                        required
                        autofocus
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p class="mt-2 text-sm text-red-600" id="email-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-heading" for="password">New password</label>
                    <input
                        class="block w-full rounded-lg border bg-white px-4 py-3 text-base text-heading outline-none transition focus:border-busitema-blue focus:ring-3 focus:ring-busitema-blue/15 @error('password') border-red-400 @else border-border @enderror"
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p class="mt-2 text-sm text-red-600" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-heading" for="password_confirmation">Confirm new password</label>
                    <input class="block w-full rounded-lg border border-border bg-white px-4 py-3 text-base text-heading outline-none transition focus:border-busitema-blue focus:ring-3 focus:ring-busitema-blue/15" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>

                <p class="text-xs leading-5 text-body-text">Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.</p>

                <button class="inline-flex min-h-12 items-center justify-center rounded-lg bg-busitema-gold px-5 py-3 text-base font-semibold text-busitema-navy shadow-sm transition hover:bg-busitema-yellow focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-busitema-blue" type="submit">
                    Reset password
                </button>
            </form>

            <a class="mt-6 inline-flex text-sm font-semibold text-busitema-blue underline-offset-4 hover:underline" href="{{ route('login') }}">Back to sign in</a>
        </section>
    </main>
@endsection
