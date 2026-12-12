<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;

/**
 * Login e logout da area administrativa.
 */
class AuthController extends Controller
{
    public function form(): void
    {
        $this->view('auth/login', ['titulo' => 'Entrar no painel'], 'auth');
    }

    public function login(): void
    {
        $email = trim((string) Request::input('email', ''));
        $senha = (string) Request::input('senha', '');

        $errors = Validator::make(
            ['email' => $email, 'senha' => $senha],
            ['email' => 'required|email', 'senha' => 'required|min:6']
        );

        if ($errors !== []) {
            flash('danger', implode(' ', array_values($errors)));
            set_old(['email' => $email]);
            $this->redirect('admin/login');
        }

        $result = Auth::attempt($email, $senha);
        if ($result !== true) {
            flash('danger', (string) $result);
            set_old(['email' => $email]);
            $this->redirect('admin/login');
        }

        flash('success', 'Bem-vindo(a), ' . (auth_user()['nome'] ?? ''));
        $this->redirect('admin');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('info', 'Sessao encerrada com seguranca.');
        $this->redirect('admin/login');
    }
}
