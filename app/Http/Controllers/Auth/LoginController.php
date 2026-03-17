<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdSyncService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    protected $adSyncService;

    public function __construct(AdSyncService $adSyncService)
    {
        $this->adSyncService = $adSyncService;
    }

    public function showLoginForm()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $login = strtolower(trim($credentials['login']));
        $databaseUnavailableMessage = 'Nao foi possivel conectar ao banco de dados. Tente novamente em instantes ou acione o suporte.';

        // 1. Try Active Directory authentication first.
        if ($this->adSyncService->isLdapAvailable()) {
            $authenticated = $this->adSyncService->authenticate($login, $credentials['password']);

            if ($authenticated) {
                try {
                    $adUser = $this->adSyncService->findUserInAd($login, $credentials['password']);

                    if ($adUser) {
                        $user = $this->adSyncService->syncUser($adUser);

                        if ($user) {
                            Auth::login($user, $request->boolean('remember'));
                            $request->session()->regenerate();

                            Log::info("Login AD bem-sucedido: {$login}");
                            return redirect()->route('home');
                        }

                        Log::warning("Falha ao sincronizar usuario AD: {$login}");
                    } else {
                        Log::warning("Usuario AD autenticado mas dados nao encontrados: {$login}");
                    }
                } catch (QueryException $exception) {
                    Log::error('Falha de conexao com banco durante login via AD', [
                        'login' => $login,
                        'sql_state' => $exception->getCode(),
                        'message' => $exception->getMessage(),
                    ]);

                    return back()->withErrors([
                        'login' => $databaseUnavailableMessage,
                    ])->onlyInput('login');
                }
            }
        }

        // 2. Fallback: local authentication for users without AD.
        try {
            if (Auth::attempt(['login' => $login, 'password' => $credentials['password']], $request->boolean('remember'))) {
                $request->session()->regenerate();
                return redirect()->route('home');
            }
        } catch (QueryException $exception) {
            Log::error('Falha de conexao com banco durante login local', [
                'login' => $login,
                'sql_state' => $exception->getCode(),
                'message' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'login' => $databaseUnavailableMessage,
            ])->onlyInput('login');
        }

        // 3. If no authentication method succeeded.
        return back()->withErrors([
            'login' => 'Credenciais invalidas.',
        ])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        Auth::guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
