<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\SessionAuthenticationResult;
use App\Services\Auth\SessionAuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(SessionAuthenticationService $authentication): View|RedirectResponse
    {
        if ($authentication->isMasterAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function store(LoginRequest $request, SessionAuthenticationService $authentication): RedirectResponse
    {
        $result = $authentication->authenticate(
            $request->validated('email'),
            $request->validated('password'),
            $request->boolean('remember'),
        );

        if ($result === SessionAuthenticationResult::InvalidCredentials) {
            return back()
                ->withErrors(['email' => 'The provided credentials are incorrect.'])
                ->onlyInput('email');
        }

        if ($result === SessionAuthenticationResult::NotMasterAdmin) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'This account does not have master admin access.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, SessionAuthenticationService $authentication): RedirectResponse
    {
        $authentication->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
