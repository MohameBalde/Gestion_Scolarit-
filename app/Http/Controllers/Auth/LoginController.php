<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends \Illuminate\Routing\Controller
{
    use AuthenticatesUsers;

    /**
     * Où rediriger les utilisateurs après la connexion.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Créer une nouvelle instance de contrôleur.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * Affiche le formulaire de connexion.
     *
     * @return \Illuminate\View\View
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Gère une tentative de connexion.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);

        // Si la classe utilise le trait ThrottlesLogins, nous pouvons automatiquement
        // limiter les tentatives de connexion pour cette application. Nous allons saisir cela par le nom d'utilisateur et
        // l'adresse IP du client effectuant ces requêtes dans l'application.
        if (method_exists($this, 'hasTooManyLoginAttempts') &&
            $this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        if ($this->attemptLogin($request)) {
            return $this->sendLoginResponse($request);
        }

        // Si la tentative de connexion a échoué, nous allons incrémenter le nombre de tentatives
        // de connexion et rediriger l'utilisateur vers le formulaire de connexion. Bien sûr, quand cela
        // dépasse le nombre maximum de tentatives, l'utilisateur sera verrouillé.
        $this->incrementLoginAttempts($request);

        return $this->sendFailedLoginResponse($request);
    }

    /**
     * Redirige l'utilisateur après une connexion réussie.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function authenticated(Request $request, $user)
    {
        // Vérifier si l'email est vérifié si nécessaire
        if (config('auth.must_verify_email') && !$user->hasVerifiedEmail()) {
            Auth::logout();
            return redirect()->route('verification.notice');
        }

        // Vérifier si l'utilisateur a des rôles Spatie
        if ($user->roles->isNotEmpty()) {
            // Récupérer le premier rôle (ou utiliser une logique plus complexe selon vos besoins)
            $role = $user->roles->first()->name;
            
            // Rediriger en fonction du rôle Spatie
            switch ($role) {
                case 'admin':
                    return redirect()->route('admin.dashboard');
                case 'enseignant':
                    return redirect()->route('enseignant.dashboard');
                case 'etudiant':
                    return redirect()->route('etudiant.dashboard');
                case 'employe':
                case 'editeur':
                    return redirect()->route('employe.dashboard');
            }
        }

        // Redirection par défaut si aucun rôle n'est défini
        return redirect($this->redirectTo);
    }

    /**
     * Déconnecte l'utilisateur de l'application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        $this->guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->loggedOut($request) ?: redirect('/');
    }
}
