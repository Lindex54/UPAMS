<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordResetLinkRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(SendPasswordResetLinkRequest $request): RedirectResponse
    {
        try {
            Password::sendResetLink($request->safe()->only(['email']));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return back()
                ->withInput($request->safe()->only(['email']))
                ->withErrors([
                    'email' => 'The reset email could not be sent. Please try again later or contact the UPAMS System Administrator.',
                ]);
        }

        return back()->with('status', 'If an account matches that email address, a password reset link has been sent.');
    }
}
