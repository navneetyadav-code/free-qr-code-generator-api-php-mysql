<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

final class AdminController extends Controller
{
    public function users(): void
    {
        $userModel = new User();
        $search = trim((string) $this->request->query('search', ''));
        $total = $userModel->countFiltered($search);
        $pager = Paginator::fromRequest($total, 10);

        $this->view('admin/users/index', [
            'pageTitle' => 'Users',
            'users' => $userModel->paginate($search, $pager),
            'pager' => $pager,
            'search' => $search,
        ]);
    }

    public function createUser(): void
    {
        $this->view('admin/users/form', [
            'pageTitle' => 'Create User',
            'user' => null,
        ]);
    }

    public function storeUser(): void
    {
        [$validated, $errors] = Validator::make($this->request->all(), [
            'name' => ['required', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'min:8'],
            'role' => ['required', 'in:admin,user'],
        ]);

        $userModel = new User();

        if ($userModel->findByEmail((string) $validated['email'])) {
            $errors['email'][] = 'That email is already in use.';
        }

        if ($errors) {
            Session::flash('errors', $errors);
            Session::put('_old_input', $this->request->all());
            $this->redirect('/admin/users/create');
        }

        $userModel->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => password_hash((string) $validated['password'], PASSWORD_BCRYPT),
            'role' => $validated['role'],
            'company_name' => (string) $this->request->input('company_name', ''),
            'timezone' => (string) $this->request->input('timezone', config('app.timezone')),
            'is_active' => $this->request->input('is_active') ? 1 : 0,
        ]);

        Session::forget('_old_input');
        $this->redirect('/admin/users', 'success', 'User created successfully.');
    }

    public function editUser(string $id): void
    {
        $user = (new User())->findById((int) $id);

        if (!$user) {
            http_response_code(404);
            require base_path('views/errors/404.php');
            exit;
        }

        $this->view('admin/users/form', [
            'pageTitle' => 'Edit User',
            'user' => $user,
        ]);
    }

    public function updateUser(string $id): void
    {
        $userModel = new User();
        $user = $userModel->findById((int) $id);

        if (!$user) {
            http_response_code(404);
            require base_path('views/errors/404.php');
            exit;
        }

        [$validated, $errors] = Validator::make($this->request->all(), [
            'name' => ['required', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', 'in:admin,user'],
        ]);

        $existing = $userModel->findByEmail((string) $validated['email']);

        if ($existing && (int) $existing['id'] !== (int) $id) {
            $errors['email'][] = 'That email is already in use.';
        }

        if ($errors) {
            Session::flash('errors', $errors);
            Session::put('_old_input', $this->request->all());
            $this->redirect('/admin/users/' . $id . '/edit');
        }

        $password = trim((string) $this->request->input('password', '')) !== ''
            ? password_hash((string) $this->request->input('password'), PASSWORD_BCRYPT)
            : $user['password'];

        $userModel->updateUser((int) $id, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $password,
            'role' => $validated['role'],
            'company_name' => (string) $this->request->input('company_name', ''),
            'timezone' => (string) $this->request->input('timezone', config('app.timezone')),
            'is_active' => $this->request->input('is_active') ? 1 : 0,
        ]);

        if ((int) $id === (int) Auth::id()) {
            Auth::boot();
        }

        Session::forget('_old_input');
        $this->redirect('/admin/users', 'success', 'User updated successfully.');
    }

    public function deleteUser(string $id): void
    {
        if ((int) $id === (int) Auth::id()) {
            $this->redirect('/admin/users', 'error', 'You cannot delete your own account.');
        }

        (new User())->deleteUser((int) $id);
        $this->redirect('/admin/users', 'success', 'User removed.');
    }
}
