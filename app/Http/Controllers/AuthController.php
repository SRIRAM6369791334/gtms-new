<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    // Sidebar order, followed by standalone forms for create-only accounts.
    private const LANDINGS = [
        'dashboard', 'branch.index', 'roles.index', 'user.index', 'customers.index',
        'application.index', 'miningplan.index', 'eviron.index', 'ec-certificate.index',
        'ec-compliance.index', 'ppt-department.index', 'nabet.directory', 'nabet.invoices.index',
        'dgps-survey.index', 'drone-survey.index', 'accounts.quotations.index',
        'accounts.payments.create', 'accounts.receipts.proforma', 'notifications.index',
        'step1', 'newapplication', 'ec-certificate.step', 'ec-compliance.step',
        'ppt-department.step', 'dgps-survey.step', 'drone-survey.step', 'nabet.index',
        'nabet.invoices.create', 'accounts.temp-proforma.create',
    ];

    public static function landingUrl(Request $request): string
    {
        $user = $request->user();
        $routes = app('router')->getRoutes();
        foreach (self::LANDINGS as $name) {
            $route = $routes->getByName($name);
            // Match the same permission groups as the route, including OR grants.
            $checks = collect($route->middleware())->filter(fn ($m) => str_starts_with($m, 'permission:'));
            if ($checks->isNotEmpty() && $checks->every(fn ($m) => $user->canAny(explode('|', substr($m, 11))))) {
                return route($name, str_ends_with($name, '.step') ? ['step' => 1] : []);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('no_module_access', true);

        return route('login');
    }

    public function showLogin()
    {
        return view('pages.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        // Check if user exists by email or user_code
        $user = User::where('email', $credentials['email'])
            ->orWhere('user_code', $credentials['email'])
            ->first();

        // Same message for unknown user and wrong password: do not reveal which accounts exist.
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'email' => 'Invalid email / User ID or password.',
            ])->onlyInput('email');
        }

        // Inactive notice only after the password is proven.
        if ($user->status != 1) {
            return back()->withErrors([
                'email' => 'Your account is inactive. Please contact administrator.',
            ])->onlyInput('email');
        }

        if (Auth::attempt(['email' => $user->email, 'password' => $credentials['password']], $remember)) {
            $request->session()->regenerate();
            if ($request->user()->can('dashboard.view')) {
                return redirect()->intended(route('dashboard'));
            }

            $request->session()->forget('url.intended');
            return redirect(self::landingUrl($request));
        }

        return back()->withErrors([
            'email' => 'Invalid email / User ID or password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Logged out successfully.');
    }
}
