<?php

namespace App\Http\Controllers;

use App\Mail\UserAccountCreated;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UserPasswordSetupController extends Controller
{
    /**
     * Send a fresh password setup link to a pending user.
     */
    public function store(User $user): RedirectResponse
    {
        if ($user->password_set_at !== null) {
            return back()->withErrors([
                'account_setup' => "{$user->name} has already completed password setup.",
            ]);
        }

        try {
            DB::transaction(function () use ($user): void {
                $user->loadMissing(['campus:id,name', 'role:id,name']);
                $setupToken = Password::createToken($user);
                $setupUrl = route('password.reset', [
                    'token' => $setupToken,
                    'email' => $user->email,
                ]);

                Mail::to($user)->send(new UserAccountCreated($user, $setupUrl));

                $user->forceFill(['setup_email_sent_at' => now()])->save();
            });
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return back()->withErrors([
                'account_setup' => "The setup link could not be sent to {$user->email}. Check the SMTP settings and try again.",
            ]);
        }

        return back()->with('status', "A fresh password setup link was sent to {$user->email}.");
    }
}
