<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\GoogleAccountLinker;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as ProviderRedirect;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): ProviderRedirect
    {
        abort_unless(filled(config('services.google.client_id')), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, GoogleAccountLinker $linker): RedirectResponse
    {
        abort_unless(filled(config('services.google.client_id')), 404);

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            // The user declined, or the state or code is no longer valid.
            report($exception);

            return $this->failed();
        }

        $user = $linker->resolve($google);

        if ($user === null) {
            return $this->failed();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function failed(): RedirectResponse
    {
        return to_route('login')->withErrors(['email' => __('Google sign-in did not work. Please try again.')]);
    }
}
