<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Setting;
use App\Models\User;
use App\Core\Session;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        $this->view('auth/login');
    }

    public function login(): void
    {
        [$validated, $errors] = Validator::make($this->request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'min:6'],
        ]);

        Session::put('_old_input', $validated);

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirect('/login');
        }

        if (!Auth::attempt($validated['email'], $validated['password'])) {
            Session::flash('error', 'Invalid credentials or inactive account.');
            $this->redirect('/login');
        }

        (new User())->touchLogin((int) Auth::id());
        Session::forget('_old_input');
        $this->redirect('/dashboard', 'success', 'Welcome back.');
    }

    public function registerForm(): void
    {
        if (!$this->registrationAllowed()) {
            $this->redirect('/login', 'error', 'Public registration is currently disabled.');
        }

        $this->view('auth/register');
    }

    public function register(): void
    {
        if (!$this->registrationAllowed()) {
            $this->redirect('/login', 'error', 'Public registration is currently disabled.');
        }

        [$validated, $errors] = Validator::make($this->request->all(), [
            'name' => ['required', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'min:8', 'max:190'],
            'company_name' => ['max:190'],
        ]);

        Session::put('_old_input', $validated);

        if (($this->request->input('password') ?? '') !== ($this->request->input('password_confirmation') ?? '')) {
            $errors['password_confirmation'][] = 'Passwords do not match.';
        }

        $userModel = new User();

        if ($userModel->findByEmail((string) $validated['email'])) {
            $errors['email'][] = 'That email is already registered.';
        }

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirect('/register');
        }

        $role = $userModel->countAll() === 0 ? 'admin' : 'user';
        $userId = $userModel->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => password_hash((string) $validated['password'], PASSWORD_BCRYPT),
            'role' => $role,
            'company_name' => $validated['company_name'] ?? '',
            'timezone' => config('app.timezone'),
            'is_active' => 1,
        ]);

        $user = $userModel->findById($userId);

        if ($user) {
            Auth::login($user);
        }

        Session::forget('_old_input');
        $this->redirect('/dashboard', 'success', 'Your account has been created.');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::destroy();
        redirect_to('/login');
    }

    private function registrationAllowed(): bool
    {
        $userCount = (new User())->countAll();

        if ($userCount === 0) {
            return true;
        }

        return (new Setting())->get('allow_public_registration', '0') === '1';
    }
}
