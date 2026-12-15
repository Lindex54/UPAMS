@extends('layouts.guest')

@section('title', 'Forgot password | Property Management')

@section('content')
    <main class="flex min-h-dvh items-center justify-center bg-light-background px-5 py-10 sm:px-8">
        <section class="w-full max-w-md rounded-2xl border border-border bg-white p-6 shadow-[0_18px_55px_rgba(0,31,63,0.08)] sm:p-9">
            <img class="h-auto w-full max-w-56" src="{{ asset('images/busitema-logo.png') }}" alt="Busitema University">

            <div class="mt-8">
                <p class="text-sm font-semibold tracking-[0.14em] text-busitema-blue uppercase">Account recovery</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-heading">Reset your password</h1>
                <p class="mt-3 text-sm leading-6 text-body-text">Enter the email address attached to your UPAMS account. We will send you a secure, time-limited reset link.</p>
            </div>

            @if (session('status'))
                <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    Please check the highlighted details and try again.
                </div>
            @endif

            <form class="mt-7 flex flex-col gap-6" method="POST" action="{{ route('password.email') }}">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-semibold text-heading" for="email">Account email address</label>
                    <input
                        class="block w-full rounded-lg border bg-white px-4 py-3 text-base text-heading outline-none transition placeholder:text-body-text/60 focus:border-busitema-blue focus:ring-3 focus:ring-busitema-blue/15 @error('email') border-red-400 @else border-border @enderror"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        placeholder="name@busitema.ac.ug"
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

                <button class="inline-flex min-h-12 items-center justify-center rounded-lg bg-busitema-gold px-5 py-3 text-base font-semibold text-busitema-navy shadow-sm transition hover:bg-busitema-yellow focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-busitema-blue" type="submit">
                    Email password reset link
                </button>
            </form>

            <a class="mt-6 inline-flex text-sm font-semibold text-busitema-blue underline-offset-4 hover:underline" href="{{ route('login') }}">Back to sign in</a>
        </section>
    </main>
@endsection
