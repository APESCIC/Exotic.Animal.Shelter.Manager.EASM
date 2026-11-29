<?php

namespace App\Http\Controllers\Auth;

use App\Auth\Oidc\OidcDiscovery;
use App\Auth\Oidc\OidcUserProvisioner;
use App\Auth\Socialite\CloudronOidcProvider;
use App\Http\Controllers\Controller;
use App\Install\InstallWizard;
use App\Models\LoginEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User;
use Throwable;

class CloudronOidcController extends Controller
{
    public function redirect(OidcDiscovery $discovery): RedirectResponse
    {
        if (! $discovery->enabled() && ! $this->pendingFirstAdmin()) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Cloudron sign-in is not enabled.']);
        }

        try {
            return $this->driver()->redirect();
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Cloudron sign-in is unavailable right now. Use a local account, or try again later.']);
        }
    }

    public function callback(Request $request, OidcUserProvisioner $provisioner): RedirectResponse
    {
        $pendingFirstAdmin = $this->pendingFirstAdmin();

        if (! app(OidcDiscovery::class)->enabled() && ! $pendingFirstAdmin) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Cloudron sign-in is not enabled.']);
        }

        try {
            /** @var User $socialiteUser */
            $socialiteUser = $this->driver()->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Cloudron sign-in failed or the provider is unreachable. Use a local account if you have one.']);
        }

        $raw = method_exists($socialiteUser, 'getRaw') ? (array) $socialiteUser->getRaw() : [];

        try {
            if ($pendingFirstAdmin) {
                $details = session(InstallWizard::SESSION_DETAILS, []);
                $user = $provisioner->resolveFirstAdmin($socialiteUser, $raw, [
                    'email' => $details['oidc_admin_email'] ?? '',
                    'sub' => $details['oidc_admin_sub'] ?? '',
                    'group' => $details['oidc_admin_group'] ?? '',
                ]);

                $details['oidc_pending_first_admin'] = false;
                $details['admin_email'] = $user->email;
                $details['admin_name'] = $user->name;
                Session::put(InstallWizard::SESSION_DETAILS, $details);

                Auth::login($user, true);
                $request->session()->regenerate();

                return redirect('/')->with('status', 'First admin signed in with Cloudron.');
            }

            $user = $provisioner->resolve($socialiteUser, $raw, allowProvision: true);
        } catch (Throwable $e) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => $e->getMessage()]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        LoginEvent::query()->create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 2000),
            'created_at' => now(),
        ]);

        return redirect()->intended('/');
    }

    private function pendingFirstAdmin(): bool
    {
        return (bool) session('install.details.oidc_pending_first_admin');
    }

    private function driver(): Provider
    {
        $config = [
            'client_id' => (string) (config('easm.oidc.client_id') ?: session('install.details.oidc_client_id')),
            'client_secret' => (string) (config('easm.oidc.client_secret') ?: session('install.details.oidc_client_secret')),
            'redirect' => app(OidcDiscovery::class)->callbackUrl(),
        ];

        if (blank(config('easm.oidc.discovery_url')) && filled(session('install.details.oidc_discovery_url'))) {
            config(['easm.oidc.discovery_url' => session('install.details.oidc_discovery_url')]);
        }

        $driver = Socialite::buildProvider(CloudronOidcProvider::class, $config);

        if (method_exists($driver, 'scopes')) {
            $driver = $driver->scopes(config('easm.oidc.scopes', ['openid', 'profile', 'email', 'groups']));
        }

        return $driver;
    }
}
