<?php

namespace App\Http\Site\Auth;

use App\Http\Controllers\Controller;
use App\Domain\User\_UserAuth\Actions\WebLogin\WebLoginAction;
use App\Domain\User\_UserAuth\Actions\WebLogin\WebLoginInput;
use App\Domain\User\_UserAuth\Actions\Register\RegisterAction;
use App\Domain\User\_UserAuth\Actions\Register\RegisterInput;
use App\Domain\User\_UserProfil\Models\Enums\Nationality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Connexion commune à tous les membres (/login) et inscription des visiteurs (/inscription).
 * Pas de redirection vers le back office : l'administrateur y accède depuis la navigation.
 */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth::login');
    }

    public function login(Request $request, WebLoginAction $action): RedirectResponse
    {
        $action->execute(WebLoginInput::fromArray($request->all()));
        $request->session()->regenerate();

        return redirect()->intended(route('site.home'));
    }

    public function showRegister(): View
    {
        return view('auth::register', [
            'nationalites' => array_map(
                fn (Nationality $n) => ['value' => $n->value, 'label' => __('profile.nationalities.'.$n->value)],
                Nationality::cases(),
            ),
        ]);
    }

    /** Crée un compte de grade G (RegisterAction), connecte le nouveau membre et l'amène à l'écran membre. */
    public function register(Request $request, RegisterAction $action): RedirectResponse
    {
        $user = $action->execute(RegisterInput::fromArray($request->only(
            'identifiant', 'email', 'password', 'password_confirmation',
            'nom', 'telephone', 'adresse', 'pays', 'nationalite', 'parrain_identifiant',
        )));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('site.home')->with('registered', __('register.welcome', ['identifiant' => $user->identifiant]));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('site.home');
    }
}
