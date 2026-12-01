<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->view('auth/login', ['title' => 'Sign in'], 'auth');
    }

    public function login(): void
    {
        $data = $this->validate(['email' => 'required|email', 'password' => 'required']);
        $error = Auth::attempt($data['email'], (string) ($_POST['password'] ?? ''));
        if ($error) {
            Session::flash('_errors', ['email' => $error]);
            Session::flash('_old', ['email' => $data['email']]);
            redirect('/login');
        }
        $intended = Session::get('intended');
        Session::forget('intended');
        toast('Welcome back, ' . explode(' ', Auth::user()['name'])[0] . '!');
        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            header('Location: ' . $intended, true, 302);
            exit;
        }
        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login');
    }
}
