<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePreferencesRequest;
use Illuminate\Http\RedirectResponse;

class PreferenceController extends Controller
{
    /**
     * Save the language and/or map version to the session and, for signed-in
     * users, to the account.
     */
    public function store(UpdatePreferencesRequest $request): RedirectResponse
    {
        $preferences = $request->validated();

        $request->session()->put($preferences);
        $request->user()?->forceFill($preferences)->save();

        return back();
    }
}
